<?php

require_once __DIR__ . '/../db.php';

class JobsController
{
    public static function claim(
        array $params = []
    ): void {

        $database = get_db();

        try {

            $database->beginTransaction();

            $statement =
                $database->query(
                    "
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
                    ORDER BY id
                    LIMIT 1
                    FOR UPDATE
                    "
                );

            $job =
                $statement->fetch(
                    PDO::FETCH_ASSOC
                );

            if ($job === false) {

                $database->commit();

                echo json_encode([
                    'job' => null
                ]);

                return;
            }

            $update =
                $database->prepare(
                    "
                    UPDATE installation_jobs
                    SET
                        status = 'queued',
                        started_at = NOW()
                    WHERE id = :id
                    "
                );

            $update->execute([
                'id' => $job['id']
            ]);

            $database->commit();

            $job['status'] = 'queued';

            $job['configuration'] =
                json_decode(
                    $job['configuration'],
                    true
                );

            echo json_encode([
                'job' => $job
            ]);

        } catch (Throwable $exception) {

            if (
                $database->inTransaction()
            ) {

                $database->rollBack();
            }

            http_response_code(500);

            echo json_encode([
                'error' =>
                    'Failed to claim job',
                'message' =>
                    $exception->getMessage()
            ]);
        }
    }

    public static function start(
        array $params = []
    ): void {

        $database = get_db();

        $statement =
            $database->prepare(
                '
                UPDATE installation_jobs
                SET
                    status = :status,
                    started_at = NOW()
                WHERE id = :id
                '
            );

        $statement->execute([
            'status' => 'installing',
            'id' => $params['id']
        ]);

        echo json_encode([
            'success' => true
        ]);
    }

    public static function complete(
        array $params = []
    ): void {

        $database = get_db();

        $statement =
            $database->prepare(
                '
                UPDATE installation_jobs
                SET
                    status = :status,
                    progress = 100,
                    completed_at = NOW()
                WHERE id = :id
                '
            );

        $statement->execute([
            'status' => 'completed',
            'id' => $params['id']
        ]);

        echo json_encode([
            'success' => true
        ]);
    }

    public static function fail(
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
                '
                UPDATE installation_jobs
                SET
                    status = :status,
                    error_message = :error,
                    completed_at = NOW()
                WHERE id = :id
                '
            );

        $statement->execute([
            'status' => 'failed',
            'error' =>
                $body['error']
                ?? 'Unknown error',
            'id' => $params['id']
        ]);

        echo json_encode([
            'success' => true
        ]);
    }
}