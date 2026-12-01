<?php

require_once __DIR__ . '/../db.php';

class ProfilesController
{
    public static function get(
        array $params
    ): void {

        $database = get_db();

        $statement =
            $database->prepare(
                "
                SELECT
                    p.id,
                    p.name,
                    p.configuration,
                    s.slug AS software_slug
                FROM installation_profiles p
                LEFT JOIN server_software s
                    ON s.id = p.software_id
                WHERE p.id = :id
                "
            );

        $statement->execute([
            'id' => $params['id']
        ]);

        $profile =
            $statement->fetch(
                PDO::FETCH_ASSOC
            );

        if (!$profile) {

            http_response_code(404);

            echo json_encode([
                'error' => 'Profile not found'
            ]);

            return;
        }

        echo json_encode(
            $profile
        );
    }
}
