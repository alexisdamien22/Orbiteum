<?php

require_once __DIR__ . '/../db.php';

class AgentsController
{
    public static function register(): void
    {
        $body = json_decode(
            file_get_contents('php://input'),
            true
        );

        if (
            !is_array($body) ||
            empty($body['name']) ||
            empty($body['version']) ||
            !filter_var(
                $body['host_id'] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            )
        ) {
            http_response_code(400);

            echo json_encode([
                'error' => 'Invalid registration data'
            ]);

            return;
        }

        $expectedSecret = getenv('AGENT_ENROLLMENT_TOKEN');

        $providedSecret =
            $_SERVER['HTTP_X_AGENT_ENROLLMENT']
            ?? '';

        if (
            !is_string($expectedSecret) ||
            $expectedSecret === '' ||
            !hash_equals(
                $expectedSecret,
                $providedSecret
            )
        ) {
            http_response_code(401);

            echo json_encode([
                'error' => 'Unauthorized registration'
            ]);

            return;
        }

        $db = get_db();

        $hostId = (int) $body['host_id'];

        $hostStmt = $db->prepare("
            SELECT id
            FROM hosts
            WHERE id = :id
        ");

        $hostStmt->execute([
            'id' => $hostId
        ]);

        if (!$hostStmt->fetchColumn()) {
            http_response_code(404);

            echo json_encode([
                'error' => 'Host not found'
            ]);

            return;
        }

        $token = bin2hex(random_bytes(32));

        $statement = $db->prepare("
            INSERT INTO agents
            (
                name,
                host_id,
                version,
                token,
                last_seen
            )
            VALUES
            (
                :name,
                :host_id,
                :version,
                :token,
                NOW()
            )
            ON CONFLICT (host_id) DO NOTHING
            RETURNING id
        ");

        $statement->execute([
            'name' => $body['name'],
            'host_id' => $hostId,
            'version' => $body['version'],
            'token' => $token
        ]);

        $agentId = $statement->fetchColumn();

        if ($agentId === false) {
            http_response_code(409);

            echo json_encode([
                'error' =>
                    'A manager is already registered for this host'
            ]);

            return;
        }

        http_response_code(200);

        echo json_encode([
            'agentId' => (int) $agentId,
            'token' => $token
        ]);
    }

    public static function heartbeat(
        array $params = []
    ): void {

        $authorization =
            $_SERVER['HTTP_AUTHORIZATION']
            ?? '';

        if (!str_starts_with(
            $authorization,
            'Bearer '
        )) {
            http_response_code(401);

            echo json_encode([
                'error' => 'Missing token'
            ]);

            return;
        }

        $token = substr(
            $authorization,
            7
        );

        $database = get_db();

        $statement = $database->prepare("
            UPDATE agents
            SET last_seen = NOW()
            WHERE token = :token
            RETURNING id
        ");

        $statement->execute([
            'token' => $token
        ]);

        $agentId = $statement->fetchColumn();

        if ($agentId === false) {
            http_response_code(401);

            echo json_encode([
                'error' => 'Invalid token'
            ]);

            return;
        }

        echo json_encode([
            'status' => 'ok'
        ]);
    }

    public static function updateManagerRoot(
        array $params = []
    ): void {

        $authorization =
            $_SERVER['HTTP_AUTHORIZATION'] ?? '';

        if (!str_starts_with(
            $authorization,
            'Bearer '
        )) {

            http_response_code(401);

            echo json_encode([
                'error' => 'Missing agent token'
            ]);

            return;
        }

        $token = substr($authorization, 7);

        $db = get_db();

        $statement = $db->prepare("
            SELECT id, host_id
            FROM agents
            WHERE token = :token
        ");

        $statement->execute([
            'token' => $token
        ]);

        $agent = $statement->fetch(
            PDO::FETCH_ASSOC
        );

        if (!$agent) {

            http_response_code(401);

            echo json_encode([
                'error' => 'Invalid agent token'
            ]);

            return;
        }

        $body = json_decode(
            file_get_contents('php://input'),
            true
        );

        $managerRoot = $body['manager_root'] ?? null;

        if (
            !is_string($managerRoot)
            || trim($managerRoot) === ''
        ) {

            http_response_code(400);

            echo json_encode([
                'error' => 'Invalid manager root'
            ]);

            return;
        }

        $statement = $db->prepare("
            UPDATE hosts
            SET manager_root = :manager_root
            WHERE id = :host_id
            RETURNING id
        ");

        $statement->execute([
            'manager_root' => $managerRoot,
            'host_id' => $agent['host_id']
        ]);

        if (!$statement->fetchColumn()) {

            http_response_code(404);

            echo json_encode([
                'error' => 'Host not found'
            ]);

            return;
        }

        echo json_encode([
            'updated' => true
        ]);
    }
}