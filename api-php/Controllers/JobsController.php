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
}