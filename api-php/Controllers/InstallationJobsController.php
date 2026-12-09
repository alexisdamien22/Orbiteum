<?php

require_once __DIR__ . '/../db.php';

class InstallationJobsController
{
    public static function list(): void
    {
        $db = get_db();

        $stmt = $db->query("
            SELECT
                j.id,
                j.server_id,
                j.host_id,
                j.profile_id,
                j.installation_type,
                j.status,
                j.progress,
                j.error_message,
                j.started_at,
                j.completed_at,
                j.created_at,
                s.name AS server_name,
                p.name AS profile_name
            FROM installation_jobs j
            LEFT JOIN servers s
                ON s.id = j.server_id
            LEFT JOIN installation_profiles p
                ON p.id = j.profile_id
            ORDER BY j.id DESC
        ");

        echo json_encode(
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    public static function get(
        array $params
    ): void {
        $db = get_db();

        $stmt = $db->prepare("
            SELECT
                j.*,
                s.name AS server_name,
                p.name AS profile_name
            FROM installation_jobs j
            LEFT JOIN servers s
                ON s.id = j.server_id
            LEFT JOIN installation_profiles p
                ON p.id = j.profile_id
            WHERE j.id = :id
        ");

        $stmt->execute([
            'id' => $params['id']
        ]);

        $job = $stmt->fetch(
            PDO::FETCH_ASSOC
        );

        if (!$job) {
            http_response_code(404);

            echo json_encode([
                'error' => 'Installation job not found'
            ]);

            return;
        }

        echo json_encode(
            $job
        );
    }
}