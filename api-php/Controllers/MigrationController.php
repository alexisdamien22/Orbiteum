<?php

declare(strict_types=1);

require_once __DIR__ . '/../db.php';

class MigrationController
{
        private static function authenticatedAgent(
        PDO $db
    ): ?array {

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

            return null;
        }

        $token = substr($authorization, 7);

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

            return null;
        }

        return $agent;
    }

    public static function create(
        array $params = []
    ): void {

        $body = json_decode(
            file_get_contents('php://input'),
            true
        );

        if (
            !is_array($body)
            || !filter_var(
                $body['server_id'] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            )
            || !filter_var(
                $body['destination_host_id'] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            )
        ) {

            http_response_code(400);

            echo json_encode([
                'error' => 'Invalid migration data'
            ]);

            return;
        }

        $serverId = (int) $body['server_id'];

        $destinationHostId =
            (int) $body['destination_host_id'];

        $db = get_db();

        try {

            $db->beginTransaction();

            $serverStmt = $db->prepare("
                SELECT
                    id,
                    host_id,
                    status
                FROM servers
                WHERE id = :id
                FOR UPDATE
            ");

            $serverStmt->execute([
                'id' => $serverId
            ]);

            $server = $serverStmt->fetch(
                PDO::FETCH_ASSOC
            );

            if (!$server) {

                $db->rollBack();

                http_response_code(404);

                echo json_encode([
                    'error' => 'Server not found'
                ]);

                return;
            }

            $sourceHostId =
                (int) $server['host_id'];

            if (
                $sourceHostId === $destinationHostId
            ) {

                $db->rollBack();

                http_response_code(400);

                echo json_encode([
                    'error' =>
                        'Source and destination hosts must differ'
                ]);

                return;
            }

            $hostStmt = $db->prepare("
                SELECT id
                FROM hosts
                WHERE id = :id
            ");

            $hostStmt->execute([
                'id' => $destinationHostId
            ]);

            if (!$hostStmt->fetchColumn()) {

                $db->rollBack();

                http_response_code(404);

                echo json_encode([
                    'error' =>
                        'Destination host not found'
                ]);

                return;
            }

            $existingStmt = $db->prepare("
                SELECT id
                FROM server_migrations
                WHERE server_id = :server_id
                  AND status IN (
                      'pending',
                      'stopping',
                      'transferring',
                      'verifying',
                      'switching'
                  )
                LIMIT 1
            ");

            $existingStmt->execute([
                'server_id' => $serverId
            ]);

            if ($existingStmt->fetchColumn()) {

                $db->rollBack();

                http_response_code(409);

                echo json_encode([
                    'error' =>
                        'An active migration already exists for this server'
                ]);

                return;
            }

            $insertStmt = $db->prepare("
                INSERT INTO server_migrations
                (
                    server_id,
                    source_host_id,
                    destination_host_id,
                    status,
                    progress
                )
                VALUES
                (
                    :server_id,
                    :source_host_id,
                    :destination_host_id,
                    'pending',
                    0
                )
                RETURNING id
            ");

            $insertStmt->execute([
                'server_id' => $serverId,
                'source_host_id' => $sourceHostId,
                'destination_host_id' =>
                    $destinationHostId
            ]);

            $migrationId =
                (int) $insertStmt->fetchColumn();

            $db->commit();

            http_response_code(201);

            echo json_encode([
                'migration_id' => $migrationId,
                'server_id' => $serverId,
                'source_host_id' => $sourceHostId,
                'destination_host_id' =>
                    $destinationHostId,
                'status' => 'pending'
            ]);

        } catch (PDOException $exception) {

            if ($db->inTransaction()) {
                $db->rollBack();
            }

            if ($exception->getCode() === '23505') {

                http_response_code(409);

                echo json_encode([
                    'error' =>
                        'An active migration already exists'
                ]);

                return;
            }

            error_log(
                'Migration creation failed: '
                . $exception->getMessage()
            );

            http_response_code(500);

            echo json_encode([
                'error' => 'Failed to create migration'
            ]);
        }
    }

    public static function list(
        array $params = []
    ): void {

        $db = get_db();

        $statement = $db->query("
            SELECT
                m.id,
                m.server_id,
                s.name AS server_name,
                m.source_host_id,
                source.name AS source_host_name,
                m.destination_host_id,
                destination.name AS destination_host_name,
                m.status,
                m.progress,
                m.error_message,
                m.started_at,
                m.completed_at,
                m.created_at,
                m.updated_at
            FROM server_migrations m
            JOIN servers s
                ON s.id = m.server_id
            JOIN hosts source
                ON source.id = m.source_host_id
            JOIN hosts destination
                ON destination.id = m.destination_host_id
            ORDER BY m.id DESC
        ");

        echo json_encode(
            $statement->fetchAll(
                PDO::FETCH_ASSOC
            )
        );
    }

    public static function get(
        array $params
    ): void {

        $migrationId = filter_var(
            $params['id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if (!$migrationId) {

            http_response_code(400);

            echo json_encode([
                'error' => 'Invalid migration ID'
            ]);

            return;
        }

        $db = get_db();

        $statement = $db->prepare("
            SELECT
                m.id,
                m.server_id,
                s.name AS server_name,
                m.source_host_id,
                source.name AS source_host_name,
                m.destination_host_id,
                destination.name AS destination_host_name,
                m.status,
                m.progress,
                m.error_message,
                m.started_at,
                m.completed_at,
                m.created_at,
                m.updated_at
            FROM server_migrations m
            JOIN servers s
                ON s.id = m.server_id
            JOIN hosts source
                ON source.id = m.source_host_id
            JOIN hosts destination
                ON destination.id = m.destination_host_id
            WHERE m.id = :id
        ");

        $statement->execute([
            'id' => $migrationId
        ]);

        $migration = $statement->fetch(
            PDO::FETCH_ASSOC
        );

        if (!$migration) {

            http_response_code(404);

            echo json_encode([
                'error' => 'Migration not found'
            ]);

            return;
        }

        echo json_encode($migration);
    }

    public static function claim(
        array $params = []
    ): void {

        $db = get_db();

        $agent = self::authenticatedAgent($db);

        if ($agent === null) {
            return;
        }

        try {

            $db->beginTransaction();

            $statement = $db->prepare("
                SELECT
                    id,
                    server_id,
                    source_host_id,
                    destination_host_id,
                    status
                FROM server_migrations
                WHERE status = 'pending'
                AND source_host_id = :host_id
                ORDER BY id
                LIMIT 1
                FOR UPDATE SKIP LOCKED
            ");

            $statement->execute([
                'host_id' => $agent['host_id']
            ]);

            $migration = $statement->fetch(
                PDO::FETCH_ASSOC
            );

            if (!$migration) {

                $db->commit();

                echo json_encode([
                    'migration' => null
                ]);

                return;
            }

            $update = $db->prepare("
                UPDATE server_migrations
                SET
                    status = 'stopping',
                    claimed_by_agent_id = :agent_id,
                    claimed_at = NOW(),
                    started_at = NOW()
                WHERE id = :id
            ");

            $update->execute([
                'id' => $migration['id'],
                'agent_id' => $agent['id']
            ]);

            $db->commit();

            $migration['status'] = 'stopping';

            echo json_encode([
                'migration' => $migration
            ]);

        } catch (Throwable $exception) {

            if ($db->inTransaction()) {
                $db->rollBack();
            }

            error_log(
                'Migration claim failed: '
                . $exception->getMessage()
            );

            http_response_code(500);

            echo json_encode([
                'error' => 'Failed to claim migration'
            ]);
        }
    }

    public static function prepared(
        array $params
    ): void {

        $db = get_db();

        $agent = self::authenticatedAgent($db);

        if ($agent === null) {
            return;
        }

        $statement = $db->prepare("
            UPDATE server_migrations
            SET
                status = 'transferring',
                progress = 20
            WHERE id = :id
            AND source_host_id = :host_id
            AND claimed_by_agent_id = :agent_id
            AND status = 'stopping'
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
                'error' => 'Migration not owned by this agent'
            ]);

            return;
        }

        echo json_encode([
            'success' => true,
            'status' => 'transferring'
        ]);
    }

    public static function archiveReady(
        array $params
    ): void {

        $db = get_db();

        $agent = self::authenticatedAgent($db);

        if ($agent === null) {
            return;
        }

        $body = json_decode(
            file_get_contents('php://input'),
            true
        );

        if (
            !is_array($body)
            || !filter_var(
                $body['archive_size'] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            )
            || !is_string(
                $body['archive_sha256'] ?? null
            )
            || !preg_match(
                '/^[a-f0-9]{64}$/',
                $body['archive_sha256']
            )
        ) {

            http_response_code(400);

            echo json_encode([
                'error' => 'Invalid archive metadata'
            ]);

            return;
        }

        $statement = $db->prepare("
            UPDATE server_migrations
            SET
                archive_size = :archive_size,
                archive_sha256 = :archive_sha256,
                progress = 40
            WHERE id = :id
            AND source_host_id = :host_id
            AND claimed_by_agent_id = :agent_id
            AND status = 'transferring'
            RETURNING id
        ");

        $statement->execute([
            'id' => $params['id'],
            'host_id' => $agent['host_id'],
            'agent_id' => $agent['id'],
            'archive_size' => $body['archive_size'],
            'archive_sha256' => $body['archive_sha256']
        ]);

        if (!$statement->fetchColumn()) {

            http_response_code(403);

            echo json_encode([
                'error' =>
                    'Migration not owned by this agent'
            ]);

            return;
        }

        echo json_encode([
            'success' => true,
            'status' => 'transferring',
            'progress' => 40
        ]);
    }

    public static function claimTransfer(
        array $params = []
    ): void {

        $db = get_db();

        $agent = self::authenticatedAgent($db);

        if ($agent === null) {
            return;
        }

        try {

            $db->beginTransaction();

            $statement = $db->prepare("
                SELECT
                    m.id,
                    m.server_id,
                    m.source_host_id,
                    m.destination_host_id,
                    m.archive_size,
                    m.archive_sha256,
                    s.install_path,
                    h.agent_url AS source_agent_url
                FROM server_migrations m
                JOIN hosts h
                    ON h.id = m.source_host_id
                JOIN servers s
                    ON s.id = m.server_id
                WHERE m.destination_host_id = :host_id
                AND m.status = 'transferring'
                AND m.progress = 40
                AND m.archive_size > 0
                AND m.archive_sha256 IS NOT NULL
                ORDER BY m.id
                LIMIT 1
                FOR UPDATE OF m SKIP LOCKED
            ");

            $statement->execute([
                'host_id' => $agent['host_id']
            ]);

            $migration = $statement->fetch(
                PDO::FETCH_ASSOC
            );

            if (!$migration) {

                $db->commit();

                echo json_encode([
                    'migration' => null
                ]);

                return;
            }

            if (
                empty($migration['source_agent_url'])
            ) {

                $db->rollBack();

                http_response_code(409);

                echo json_encode([
                    'error' =>
                        'Source manager URL is not configured'
                ]);

                return;
            }

            $update = $db->prepare("
                UPDATE server_migrations
                SET progress = 50,
                destination_agent_id = :agent_id,
                transfer_claimed_at = NOW()
                WHERE id = :id
                AND status = 'transferring'
                AND progress = 40
            ");

            $update->execute([
                'id' => $migration['id'],
                'agent_id' => $agent['id']
            ]);

            $db->commit();

            $migration['progress'] = 50;

            echo json_encode([
                'migration' => $migration
            ]);

        } catch (Throwable $exception) {

            if ($db->inTransaction()) {
                $db->rollBack();
            }

            error_log(
                'Destination transfer claim failed: '
                . $exception->getMessage()
            );

            http_response_code(500);

            echo json_encode([
                'error' =>
                    'Failed claiming destination transfer'
            ]);
        }
    }

    public static function issueTransferToken(
        array $params
    ): void {

        $db = get_db();

        $agent = self::authenticatedAgent($db);

        if ($agent === null) {
            return;
        }

        $migrationId = (int) ($params['id'] ?? 0);

        if ($migrationId <= 0) {
            http_response_code(400);

            echo json_encode([
                'error' => 'Invalid migration ID'
            ]);

            return;
        }

        $token = bin2hex(random_bytes(32));

        $tokenHash = hash('sha256', $token);

        $statement = $db->prepare("
            UPDATE server_migrations
            SET
                transfer_token_hash = :token_hash,
                transfer_token_expires_at =
                    NOW() + INTERVAL '5 minutes',
                transfer_token_used_at = NULL
            WHERE id = :id
            AND destination_host_id = :host_id
            AND destination_agent_id = :agent_id
            AND status = 'transferring'
            AND progress = 50
            RETURNING id
        ");

        $statement->execute([
            'id' => $migrationId,
            'host_id' => $agent['host_id'],
            'agent_id' => $agent['id'],
            'token_hash' => $tokenHash
        ]);

        if (!$statement->fetchColumn()) {

            http_response_code(403);

            echo json_encode([
                'error' =>
                    'Transfer not owned by this destination agent'
            ]);

            return;
        }

        echo json_encode([
            'transfer_token' => $token,
            'expires_in' => 300
        ]);
    }

    public static function validateTransferToken(
        array $params
    ): void {

        $db = get_db();

        $agent = self::authenticatedAgent($db);

        if ($agent === null) {
            return;
        }

        $body = json_decode(
            file_get_contents('php://input'),
            true
        );

        $token = $body['transfer_token'] ?? null;

        if (
            !is_string($token)
            || !preg_match('/^[a-f0-9]{64}$/', $token)
        ) {

            http_response_code(400);

            echo json_encode([
                'error' => 'Invalid transfer token'
            ]);

            return;
        }

        $tokenHash = hash('sha256', $token);

        $statement = $db->prepare("
            UPDATE server_migrations
            SET transfer_token_used_at = NOW()
            WHERE id = :id
            AND source_host_id = :host_id
            AND claimed_by_agent_id = :agent_id
            AND status = 'transferring'
            AND progress = 50
            AND transfer_token_hash = :token_hash
            AND transfer_token_expires_at > NOW()
            AND transfer_token_used_at IS NULL
            RETURNING id
        ");

        $statement->execute([
            'id' => $params['id'],
            'host_id' => $agent['host_id'],
            'agent_id' => $agent['id'],
            'token_hash' => $tokenHash
        ]);

        if (!$statement->fetchColumn()) {

            http_response_code(403);

            echo json_encode([
                'error' => 'Invalid or expired transfer token'
            ]);

            return;
        }

        echo json_encode([
            'valid' => true
        ]);
    }

    public static function downloaded(
        array $params
    ): void {

        $db = get_db();

        $agent = self::authenticatedAgent($db);

        if ($agent === null) {
            return;
        }

        $migrationId = (int) ($params['id'] ?? 0);

        if ($migrationId <= 0) {
            http_response_code(400);

            echo json_encode([
                'error' => 'Invalid migration ID'
            ]);

            return;
        }

        $body = json_decode(
            file_get_contents('php://input'),
            true
        );

        if (
            !is_array($body)
            || !filter_var(
                $body['archive_size'] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            )
            || !is_string(
                $body['archive_sha256'] ?? null
            )
            || !preg_match(
                '/^[a-f0-9]{64}$/',
                $body['archive_sha256']
            )
        ) {

            http_response_code(400);

            echo json_encode([
                'error' => 'Invalid archive verification data'
            ]);

            return;
        }

        $statement = $db->prepare("
            UPDATE server_migrations
            SET
                progress = 60
            WHERE id = :id
            AND destination_host_id = :host_id
            AND destination_agent_id = :agent_id
            AND status = 'transferring'
            AND progress = 50
            AND archive_size = :archive_size
            AND archive_sha256 = :archive_sha256
            AND transfer_token_used_at IS NOT NULL
            RETURNING id
        ");

        $statement->execute([
            'id' => $migrationId,
            'host_id' => $agent['host_id'],
            'agent_id' => $agent['id'],
            'archive_size' => $body['archive_size'],
            'archive_sha256' => $body['archive_sha256']
        ]);

        if (!$statement->fetchColumn()) {

            http_response_code(403);

            echo json_encode([
                'error' =>
                    'Transfer not owned or archive verification failed'
            ]);

            return;
        }

        echo json_encode([
            'success' => true,
            'status' => 'transferring',
            'progress' => 60
        ]);
    }

    public static function extracted(
        array $params
    ): void {

        $db = get_db();

        $agent = self::authenticatedAgent($db);

        if ($agent === null) {
            return;
        }

        $migrationId = (int) ($params['id'] ?? 0);

        if ($migrationId <= 0) {

            http_response_code(400);

            echo json_encode([
                'error' => 'Invalid migration ID'
            ]);

            return;
        }

        $statement = $db->prepare("
            UPDATE server_migrations
            SET
                status = 'verifying',
                progress = 80
            WHERE id = :id
            AND destination_host_id = :host_id
            AND destination_agent_id = :agent_id
            AND status = 'transferring'
            AND progress = 60
            RETURNING id
        ");

        $statement->execute([
            'id' => $migrationId,
            'host_id' => $agent['host_id'],
            'agent_id' => $agent['id']
        ]);

        if (!$statement->fetchColumn()) {

            http_response_code(403);

            echo json_encode([
                'error' =>
                    'Migration not owned or extraction not ready'
            ]);

            return;
        }

        echo json_encode([
            'success' => true,
            'status' => 'verifying',
            'progress' => 80
        ]);
    }

    public static function promoted(
        array $params
    ): void {

        $db = get_db();

        $agent = self::authenticatedAgent($db);

        if ($agent === null) {
            return;
        }

        $migrationId = (int) ($params['id'] ?? 0);

        if ($migrationId <= 0) {
            http_response_code(400);

            echo json_encode([
                'error' => 'Invalid migration ID'
            ]);

            return;
        }

        $statement = $db->prepare("
            UPDATE server_migrations
            SET
                status = 'verifying',
                progress = 90
            WHERE id = :id
            AND destination_host_id = :host_id
            AND destination_agent_id = :agent_id
            AND status = 'verifying'
            AND progress = 80
            RETURNING id
        ");

        $statement->execute([
            'id' => $migrationId,
            'host_id' => $agent['host_id'],
            'agent_id' => $agent['id']
        ]);

        if (!$statement->fetchColumn()) {

            http_response_code(403);

            echo json_encode([
                'error' =>
                    'Migration not owned or not ready for promotion'
            ]);

            return;
        }

        echo json_encode([
            'success' => true,
            'status' => 'verifying',
            'progress' => 90
        ]);
    }

    public static function switchOwnership(
        array $params
    ): void {

        $db = get_db();

        $agent = self::authenticatedAgent($db);

        if ($agent === null) {
            return;
        }

        $migrationId = filter_var(
            $params['id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if (!$migrationId) {

            http_response_code(400);

            echo json_encode([
                'error' => 'Invalid migration ID'
            ]);

            return;
        }

        try {

            $db->beginTransaction();

            $statement = $db->prepare("
                SELECT
                    id,
                    server_id,
                    source_host_id,
                    destination_host_id,
                    destination_agent_id,
                    status,
                    progress
                FROM server_migrations
                WHERE id = :id
                FOR UPDATE
            ");

            $statement->execute([
                'id' => $migrationId
            ]);

            $migration = $statement->fetch(
                PDO::FETCH_ASSOC
            );

            if (!$migration) {

                $db->rollBack();

                http_response_code(404);

                echo json_encode([
                    'error' => 'Migration not found'
                ]);

                return;
            }

            if (
                (int) $migration['destination_host_id']
                    !== (int) $agent['host_id']
                || (int) $migration['destination_agent_id']
                    !== (int) $agent['id']
            ) {

                $db->rollBack();

                http_response_code(403);

                echo json_encode([
                    'error' =>
                        'Migration not owned by this destination agent'
                ]);

                return;
            }

            if (
                $migration['status'] !== 'verifying'
                || (int) $migration['progress'] !== 90
            ) {

                $db->rollBack();

                http_response_code(409);

                echo json_encode([
                    'error' =>
                        'Migration is not ready for ownership switching'
                ]);

                return;
            }

            $updateServer = $db->prepare("
                UPDATE servers
                SET host_id = :destination_host_id
                WHERE id = :server_id
                AND host_id = :source_host_id
                RETURNING id
            ");

            $updateServer->execute([
                'destination_host_id' =>
                    $migration['destination_host_id'],
                'server_id' => $migration['server_id'],
                'source_host_id' =>
                    $migration['source_host_id']
            ]);

            if (!$updateServer->fetchColumn()) {

                $db->rollBack();

                http_response_code(409);

                echo json_encode([
                    'error' =>
                        'Server ownership changed during migration'
                ]);

                return;
            }

            $updateMigration = $db->prepare("
                UPDATE server_migrations
                SET
                    status = 'switching',
                    progress = 95
                WHERE id = :id
            ");

            $updateMigration->execute([
                'id' => $migrationId
            ]);

            $db->commit();

            echo json_encode([
                'success' => true,
                'migration_id' => (int) $migrationId,
                'server_id' =>
                    (int) $migration['server_id'],
                'source_host_id' =>
                    (int) $migration['source_host_id'],
                'destination_host_id' =>
                    (int) $migration['destination_host_id'],
                'status' => 'switching',
                'progress' => 95
            ]);

        } catch (Throwable $exception) {

            if ($db->inTransaction()) {
                $db->rollBack();
            }

            error_log(
                'Migration ownership switch failed: '
                . $exception->getMessage()
            );

            http_response_code(500);

            echo json_encode([
                'error' => 'Failed switching migration ownership'
            ]);
        }
    }

    public static function destinationReady(
        array $params
    ): void {

        $db = get_db();

        $agent = self::authenticatedAgent($db);

        if ($agent === null) {
            return;
        }

        $migrationId = (int) ($params['id'] ?? 0);

        if ($migrationId <= 0) {
            http_response_code(400);

            echo json_encode([
                'error' => 'Invalid migration ID'
            ]);

            return;
        }

        $statement = $db->prepare("
            SELECT
                m.id,
                m.server_id,
                m.destination_host_id,
                m.destination_agent_id,
                m.status,
                m.progress,
                s.host_id
            FROM server_migrations m
            JOIN servers s
                ON s.id = m.server_id
            WHERE m.id = :id
        ");

        $statement->execute([
            'id' => $migrationId
        ]);

        $migration = $statement->fetch(
            PDO::FETCH_ASSOC
        );

        if (!$migration) {

            http_response_code(404);

            echo json_encode([
                'error' => 'Migration not found'
            ]);

            return;
        }

        if (
            (int) $migration['destination_host_id']
                !== (int) $agent['host_id']
            || (int) $migration['destination_agent_id']
                !== (int) $agent['id']
            || (int) $migration['host_id']
                !== (int) $agent['host_id']
        ) {

            http_response_code(403);

            echo json_encode([
                'error' =>
                    'Migration not owned by destination agent'
            ]);

            return;
        }

        if (
            $migration['status'] !== 'switching'
            || (int) $migration['progress'] !== 95
        ) {

            http_response_code(409);

            echo json_encode([
                'error' =>
                    'Migration is not ready for destination registration'
            ]);

            return;
        }

        echo json_encode([
            'success' => true,
            'server_id' => (int) $migration['server_id'],
            'status' => 'switching',
            'progress' => 95
        ]);
    }

    public static function pendingDestinationRegistration(
        array $params = []
    ): void {

        $db = get_db();

        $agent = self::authenticatedAgent($db);

        if ($agent === null) {
            return;
        }

        $statement = $db->prepare("
            SELECT
                m.id,
                m.server_id,
                m.destination_host_id,
                m.status,
                m.progress
            FROM server_migrations m
            JOIN servers s
                ON s.id = m.server_id
            WHERE m.destination_host_id = :host_id
            AND m.destination_agent_id = :agent_id
            AND s.host_id = :host_id
            AND m.status = 'switching'
            AND m.progress = 95
            ORDER BY m.id
        ");

        $statement->execute([
            'host_id' => $agent['host_id'],
            'agent_id' => $agent['id']
        ]);

        echo json_encode([
            'migrations' => $statement->fetchAll(
                PDO::FETCH_ASSOC
            )
        ]);
    }

    public static function pendingSourceUnregistration(
        array $params = []
    ): void {

        $db = get_db();

        $agent = self::authenticatedAgent($db);

        if ($agent === null) {
            return;
        }

        $statement = $db->prepare("
            SELECT
                m.id,
                m.server_id,
                m.source_host_id,
                m.destination_host_id,
                m.status,
                m.progress
            FROM server_migrations m
            JOIN servers s
                ON s.id = m.server_id
            WHERE m.source_host_id = :host_id
            AND m.claimed_by_agent_id = :agent_id
            AND s.host_id = m.destination_host_id
            AND m.status = 'switching'
            AND m.progress = 95
            ORDER BY m.id
        ");

        $statement->execute([
            'host_id' => $agent['host_id'],
            'agent_id' => $agent['id']
        ]);

        echo json_encode([
            'migrations' => $statement->fetchAll(
                PDO::FETCH_ASSOC
            )
        ]);
    }
}