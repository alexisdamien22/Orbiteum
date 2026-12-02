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
                    p.configuration_schema,
                    s.slug AS software_slug,
                    s.installer_slug,
                    s.metadata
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

        $profile['configuration'] =
            json_decode(
                $profile['configuration'],
                true
            );

        $profile['configuration_schema'] =
            json_decode(
                $profile['configuration_schema'],
                true
            );

        $profile['metadata'] =
            json_decode(
                $profile['metadata'],
                true
            );

        echo json_encode(
            $profile
        );
    }

    public static function list(
        array $params = []
    ): void {

        $database = get_db();

        $statement =
            $database->query(
                "
                SELECT
                    p.id,
                    p.name,
                    p.installation_type,
                    p.configuration_schema,
                    s.slug AS software_slug,
                    s.installer_slug
                FROM installation_profiles p
                LEFT JOIN server_software s
                    ON s.id = p.software_id
                ORDER BY p.name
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
                INSERT INTO installation_profiles
                (
                    name,
                    description,
                    game_id,
                    software_id,
                    installation_type,
                    configuration
                )
                VALUES
                (
                    :name,
                    :description,
                    :game_id,
                    :software_id,
                    :installation_type,
                    CAST(:configuration AS JSONB)
                )
                RETURNING id
                "
            );

        $statement->execute([
            'name' =>
                $body['name'],

            'description' =>
                $body['description']
                ?? null,

            'game_id' =>
                $body['game_id']
                ?? null,

            'software_id' =>
                $body['software_id']
                ?? null,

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
}
