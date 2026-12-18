<?php

require_once __DIR__ . '/../config.php';

class FrontendConfigController
{
    public static function get(): void
    {
        $apiUrl = getenv('API_URL');

        $managerUrl = getenv(
            'JAVA_ORCHESTRATOR_URL'
        );

        if (
            !$apiUrl ||
            !$managerUrl
        ) {
            http_response_code(500);

            echo json_encode([
                'error' =>
                    'Frontend configuration unavailable'
            ]);

            return;
        }

        header('Cache-Control: no-store');

        echo json_encode([
            'apiUrl' => rtrim($apiUrl, '/'),
            'managerUrl' => rtrim($managerUrl, '/')
        ]);
    }
}