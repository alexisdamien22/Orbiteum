<?php

require_once __DIR__ . '/../db.php';

class SoftwareOptionsController
{
    public static function get(
        array $params
    ): void {

        $softwareId =
            (int) $params['id'];

        $fieldName =
            $params['field'];

        $db = get_db();

        $stmt = $db->prepare("
            SELECT
                slug,
                metadata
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

        $metadata =
            json_decode(
                $software['metadata'],
                true
            );

        $field = null;

        foreach (
            $metadata['schema']['fields']
            ?? []
            as $candidate
        ) {

            if (
                $candidate['name']
                === $fieldName
            ) {

                $field =
                    $candidate;

                break;
            }
        }

        if (!$field) {

            http_response_code(404);

            echo json_encode([
                'error' => 'Field not found'
            ]);

            return;
        }

        $source =
            $field['source']
            ?? null;

        if (!$source) {

            http_response_code(404);

            echo json_encode([
                'error' =>
                    'Field has no source'
            ]);

            return;
        }

        $managerUrl =
            getenv(
                'JAVA_ORCHESTRATOR_URL'
            );

        $url =
            $managerUrl
            . '/catalog/'
            . $software['slug'];

        $dependsOn =
            $field['dependsOn']
            ?? null;

        if ($dependsOn) {

            $dependencyValue =
                $_GET[$dependsOn]
                ?? null;

            if (!$dependencyValue) {

                http_response_code(400);

                echo json_encode([
                    'error' =>
                        $dependsOn
                        . ' is required'
                ]);

                return;
            }

            $url .= '/'
                . urlencode(
                    $dependencyValue
                );
        }

        $url .= '/'
            . $source;

        $response =
            file_get_contents(
                $url
            );

        if ($response === false) {

            http_response_code(500);

            echo json_encode([
                'error' =>
                    'Failed loading options',
                'url' => $url
            ]);

            return;
        }

        echo $response;
    }
}