<?php

require_once __DIR__ . '/../db.php';

class ServerSoftwareController
{
    public static function list(
        array $params = []
    ): void {

        $database = get_db();

        $statement =
            $database->query(
                "
                SELECT
                    id,
                    game_id,
                    name,
                    slug,
                    provider,
                    description,
                    installer_slug,
                    metadata
                FROM server_software
                ORDER BY name
                "
            );

        echo json_encode(
            $statement->fetchAll(
                PDO::FETCH_ASSOC
            )
        );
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
                    game_id,
                    name,
                    slug,
                    provider,
                    description,
                    installer_slug,
                    metadata
                FROM server_software
                WHERE id = :id
                "
            );

        $statement->execute([
            'id' => $params['id']
        ]);

        $software =
            $statement->fetch(
                PDO::FETCH_ASSOC
            );

        if (!$software) {

            http_response_code(404);

            echo json_encode([
                'error' =>
                    'Software not found'
            ]);

            return;
        }

        $software['metadata'] =
            json_decode(
                $software['metadata'],
                true
            );

        echo json_encode(
            $software
        );
    }
}