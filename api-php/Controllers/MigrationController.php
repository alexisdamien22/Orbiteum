<?php

declare(strict_types=1);

require_once __DIR__ . '/../db.php';

class MigrationController
{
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
}