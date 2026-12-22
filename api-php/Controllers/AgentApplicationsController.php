<?php

require_once __DIR__ . '/../db.php';

class AgentApplicationsController
{
    public static function updateRuntimeConfig(
        array $params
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
                'error' => 'Missing agent token'
            ]);

            return;
        }

        $token = substr(
            $authorization,
            7
        );

        $db = get_db();

        $agentStmt = $db->prepare("
            SELECT id, host_id
            FROM agents
            WHERE token = :token
        ");

        $agentStmt->execute([
            'token' => $token
        ]);

        $agent =
            $agentStmt->fetch(PDO::FETCH_ASSOC);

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

        if (
            !is_array($body) ||
            !isset($body['startup_args']) ||
            !is_array($body['startup_args']) ||
            !array_is_list($body['startup_args']) ||
            count($body['startup_args']) === 0
        ) {
            http_response_code(400);

            echo json_encode([
                'error' => 'Invalid startup arguments'
            ]);

            return;
        }

        foreach ($body['startup_args'] as $argument) {
            if (
                !is_string($argument) ||
                $argument === ''
            ) {
                http_response_code(400);

                echo json_encode([
                    'error' => 'Invalid startup argument'
                ]);

                return;
            }
        }

        $statement = $db->prepare("
            UPDATE servers
            SET
                startup_args = CAST(:startup_args AS JSONB),
                autostart = :autostart
            WHERE id = :server_id
              AND host_id = :host_id
            RETURNING id
        ");

        $statement->execute([
            'server_id' => $params['id'],
            'host_id' => $agent['host_id'],
            'startup_args' => json_encode(
                $body['startup_args'],
                JSON_THROW_ON_ERROR
            ),
            'autostart' =>
                !empty($body['autostart'])
                    ? 'true'
                    : 'false'
        ]);

        if (!$statement->fetchColumn()) {
            http_response_code(404);

            echo json_encode([
                'error' => 'Server not found for this agent'
            ]);

            return;
        }

        echo json_encode([
            'updated' => true
        ]);
    }

    public static function listRestorable(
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

        $token = substr(
            $authorization,
            7
        );

        $db = get_db();

        $agentStmt = $db->prepare("
            SELECT id, host_id
            FROM agents
            WHERE token = :token
        ");

        $agentStmt->execute([
            'token' => $token
        ]);

        $agent = $agentStmt->fetch(
            PDO::FETCH_ASSOC
        );

        if (!$agent) {
            http_response_code(401);

            echo json_encode([
                'error' => 'Invalid agent token'
            ]);

            return;
        }

        $statement = $db->prepare("
            SELECT
                id,
                name,
                server_type,
                install_path,
                startup_args,
                autostart
            FROM servers
            WHERE host_id = :host_id
            AND startup_args IS NOT NULL
            AND jsonb_array_length(startup_args) > 0
            ORDER BY id
        ");

        $statement->execute([
            'host_id' => $agent['host_id']
        ]);

        $servers = $statement->fetchAll(
            PDO::FETCH_ASSOC
        );

        foreach ($servers as &$server) {

            $server['startup_args'] = json_decode(
                $server['startup_args'],
                true
            );

            $server['autostart'] =
                $server['autostart'] === true
                || $server['autostart'] === 't';
        }

        unset($server);

        echo json_encode([
            'servers' => $servers
        ]);
    }

    public static function updateStatus(
        array $params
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

        $agentStmt = $db->prepare("
            SELECT id, host_id
            FROM agents
            WHERE token = :token
        ");

        $agentStmt->execute([
            'token' => $token
        ]);

        $agent = $agentStmt->fetch(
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

        $allowedStatuses = [
            'stopped',
            'starting',
            'running',
            'stopping',
            'restarting',
            'error'
        ];

        if (
            !is_array($body)
            || !isset($body['status'])
            || !in_array(
                $body['status'],
                $allowedStatuses,
                true
            )
        ) {
            http_response_code(400);

            echo json_encode([
                'error' => 'Invalid server status'
            ]);

            return;
        }

        $statement = $db->prepare("
            UPDATE servers
            SET status = :status
            WHERE id = :server_id
            AND host_id = :host_id
            RETURNING id
        ");

        $statement->execute([
            'status' => $body['status'],
            'server_id' => $params['id'],
            'host_id' => $agent['host_id']
        ]);

        if (!$statement->fetchColumn()) {
            http_response_code(404);

            echo json_encode([
                'error' => 'Server not found for this agent'
            ]);

            return;
        }

        echo json_encode([
            'updated' => true
        ]);
    }
}