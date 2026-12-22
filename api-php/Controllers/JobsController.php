<?php

require_once __DIR__ . '/../db.php';

class JobsController
{
    private static function authenticatedAgent(
        PDO $database
    ): ?array {

        $authorization =
            $_SERVER['HTTP_AUTHORIZATION'] ?? '';

        if (!str_starts_with($authorization, 'Bearer ')) {
            http_response_code(401);

            echo json_encode([
                'error' => 'Missing agent token'
            ]);

            return null;
        }

        $token = substr($authorization, 7);

        $statement = $database->prepare("
            SELECT id, host_id
            FROM agents
            WHERE token = :token
        ");

        $statement->execute([
            'token' => $token
        ]);

        $agent = $statement->fetch(PDO::FETCH_ASSOC);

        if (!$agent) {
            http_response_code(401);

            echo json_encode([
                'error' => 'Invalid agent token'
            ]);

            return null;
        }

        return $agent;
    }

    public static function claim(
        array $params = []
    ): void {

        $database = get_db();

        $agent = self::authenticatedAgent($database);

        if ($agent === null) {
            return;
        }

        try {

            $database->beginTransaction();

            $statement = $database->prepare("
                SELECT
                    id,
                    host_id,
                    server_id,
                    profile_id,
                    installation_type,
                    status,
                    progress,
                    configuration,
                    created_at
                FROM installation_jobs
                WHERE status = 'pending'
                AND host_id = :host_id
                ORDER BY id
                LIMIT 1
                FOR UPDATE SKIP LOCKED
            ");

            $statement->execute([
                'host_id' => $agent['host_id']
            ]);

            $job = $statement->fetch(
                PDO::FETCH_ASSOC
            );

            if ($job === false) {

                $database->commit();

                echo json_encode([
                    'job' => null
                ]);

                return;
            }

            $update = $database->prepare("
                UPDATE installation_jobs
                SET
                    status = 'queued',
                    started_at = NOW(),
                    claimed_at = NOW(),
                    claimed_by_agent_id = :agent_id
                WHERE id = :id
            ");

            $update->execute([
                'agent_id' => $agent['id'],
                'id' => $job['id']
            ]);

            $database->commit();

            $job['status'] = 'queued';

            $job['configuration'] = json_decode(
                $job['configuration'],
                true
            );

            echo json_encode([
                'job' => $job
            ]);

        } catch (Throwable $exception) {

            if ($database->inTransaction()) {
                $database->rollBack();
            }

            http_response_code(500);

            echo json_encode([
                'error' => 'Failed to claim job'
            ]);
        }
    }

    public static function start(
        array $params = []
    ): void {

        $database = get_db();

        $agent = self::authenticatedAgent($database);

        if ($agent === null) {
            return;
        }

        $statement = $database->prepare("
            UPDATE installation_jobs
            SET
                status = 'installing',
                started_at = NOW()
            WHERE id = :id
            AND host_id = :host_id
            AND claimed_by_agent_id = :agent_id
            AND status = 'queued'
            RETURNING id
        ");

        $statement->execute([
            'id' => $params['id'],
            'host_id' => $agent['host_id'],
            'agent_id' => $agent['id']
        ]);

        if (!$statement->fetchColumn()) {
            http_response_code(403);

            echo json_encode([
                'error' => 'Job not owned by this agent'
            ]);

            return;
        }

        echo json_encode([
            'success' => true
        ]);
    }

    public static function complete(
        array $params = []
    ): void {

        $database = get_db();

        $agent = self::authenticatedAgent($database);

        if ($agent === null) {
            return;
        }

        $statement = $database->prepare("
            UPDATE installation_jobs
            SET
                status = 'completed',
                progress = 100,
                completed_at = NOW()
            WHERE id = :id
            AND host_id = :host_id
            AND claimed_by_agent_id = :agent_id
            AND status = 'installing'
            RETURNING id
        ");

        $statement->execute([
            'id' => $params['id'],
            'host_id' => $agent['host_id'],
            'agent_id' => $agent['id']
        ]);

        if (!$statement->fetchColumn()) {
            http_response_code(403);

            echo json_encode([
                'error' => 'Job not owned by this agent'
            ]);

            return;
        }

        echo json_encode([
            'success' => true
        ]);
    }

    public static function fail(
        array $params = []
    ): void {

        $database = get_db();

        $agent = self::authenticatedAgent($database);

        if ($agent === null) {
            return;
        }

        $body = json_decode(
            file_get_contents('php://input'),
            true
        );

        $error = $body['error'] ?? 'Unknown error';

        $statement = $database->prepare("
            UPDATE installation_jobs
            SET
                status = 'failed',
                error_message = :error,
                completed_at = NOW()
            WHERE id = :id
            AND host_id = :host_id
            AND claimed_by_agent_id = :agent_id
            AND status IN ('queued', 'installing', 'downloading')
            RETURNING id
        ");

        $statement->execute([
            'id' => $params['id'],
            'host_id' => $agent['host_id'],
            'agent_id' => $agent['id'],
            'error' => $error
        ]);

        if (!$statement->fetchColumn()) {
            http_response_code(403);

            echo json_encode([
                'error' => 'Job not owned by this agent'
            ]);

            return;
        }

        echo json_encode([
            'success' => true
        ]);
    }

    public static function list(
        array $params = []
    ): void {

        $database = get_db();

        $statement =
            $database->query(
                "
                SELECT
                    id,
                    host_id,
                    profile_id,
                    installation_type,
                    status,
                    progress,
                    created_at
                FROM installation_jobs
                ORDER BY id DESC
                "
            );

        echo json_encode(
            $statement->fetchAll(
                PDO::FETCH_ASSOC
            )
        );
    }

    public static function create(
        array $params = []
    ): void {

        $body =
            json_decode(
                file_get_contents(
                    'php://input'
                ),
                true
            );

        $database = get_db();

        $statement =
            $database->prepare(
                "
                INSERT INTO installation_jobs
                (
                    host_id,
                    profile_id,
                    installation_type,
                    configuration
                )
                VALUES
                (
                    :host_id,
                    :profile_id,
                    :installation_type,
                    CAST(:configuration AS JSONB)
                )
                RETURNING id
                "
            );

        $statement->execute([
            'host_id' =>
                $body['host_id'],

            'profile_id' =>
                $body['profile_id'],

            'installation_type' =>
                $body['installation_type']
                ?? 'automatic',

            'configuration' =>
                json_encode(
                    $body['configuration']
                    ?? []
                )
        ]);

        echo json_encode([
            'id' =>
                (int) $statement
                    ->fetchColumn()
        ]);
    }

    public static function get(
        array $params
    ): void {

        $database = get_db();

        $statement =
            $database->prepare(
                "
                SELECT
                    id,
                    host_id,
                    profile_id,
                    installation_type,
                    status,
                    progress,
                    configuration,
                    error_message,
                    started_at,
                    completed_at,
                    created_at
                FROM installation_jobs
                WHERE id = :id
                "
            );

        $statement->execute([
            'id' => $params['id']
        ]);

        $job =
            $statement->fetch(
                PDO::FETCH_ASSOC
            );

        if (!$job) {

            http_response_code(404);

            echo json_encode([
                'error' => 'Job not found'
            ]);

            return;
        }

        echo json_encode(
            $job
        );
    }
}