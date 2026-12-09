<?php

require_once __DIR__ . '/../db.php';

class SoftwareOptionsController
{
    public static function get(
        array $params
    ): void {

        $softwareId =
            (int) $params['id'];

        $field =
            $params['field'];

        $db = get_db();

        $stmt = $db->prepare("
            SELECT slug
            FROM server_software
            WHERE id = :id
        ");

        $stmt->execute([
            'id' => $softwareId
        ]);

        $software =
            $stmt->fetch(
                PDO::FETCH_ASSOC
            );

        if (!$software) {

            http_response_code(404);

            echo json_encode([
                'error' => 'Software not found'
            ]);

            return;
        }

        $managerUrl =
            getenv(
                'JAVA_ORCHESTRATOR_URL'
            );

        if (
            $field === 'minecraftVersion'
        ) {

            $url =
                $managerUrl
                . '/catalog/'
                . $software['slug']
                . '/versions';

            echo file_get_contents(
                $url
            );

            return;
        }

        if (
            $field === 'build'
        ) {

            $version =
                $_GET['minecraftVersion']
                ?? '';

            if ($version === '') {

                http_response_code(400);

                echo json_encode([
                    'error' =>
                        'minecraftVersion is required'
                ]);

                return;
            }

            $url =
                $managerUrl
                . '/catalog/'
                . $software['slug']
                . '/'
                . urlencode($version)
                . '/builds';

            echo file_get_contents(
                $url
            );

            return;
        }

        http_response_code(404);

        echo json_encode([
            'error' =>
                'Unknown field'
        ]);
    }
}