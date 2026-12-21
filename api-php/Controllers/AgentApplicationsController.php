<?php

require_once __DIR__ . '/../db.php';

class AgentApplicationsController
{
    public static function updateRuntimeConfig(
        array $params
    ): void {

        $authorization =
            $_SERVER['HTTP_AUTHORIZATION']
            ?? '';

        if (!str_starts_with(
            $authorization,
            'Bearer '
        )) {
            http_response_code(401);

            echo json_encode([
                'error' => 'Missing agent token'
            ]);

            return;
        }

        $token = substr(
            $authorization,
            7
        );

        $db = get_db();

        $agentStmt = $db->prepare("
            SELECT id, host_id
            FROM agents
            WHERE token = :token
        ");

        $agentStmt->execute([
            'token' => $token
        ]);

        $agent =
            $agentStmt->fetch(PDO::FETCH_ASSOC);

        if (!$agent) {
            http_response_code(401);

            echo json_encode([
                'error' => 'Invalid agent token'
            ]);

            return;
        }

        $body = json_decode(
            file_get_contents('php://input'),
            true
        );

        if (
            !is_array($body) ||
            !isset($body['startup_args']) ||
            !is_array($body['startup_args']) ||
            !array_is_list($body['startup_args']) ||
            count($body['startup_args']) === 0
        ) {
            http_response_code(400);

            echo json_encode([
                'error' => 'Invalid startup arguments'
            ]);

            return;
        }

        foreach ($body['startup_args'] as $argument) {
            if (
                !is_string($argument) ||
                $argument === ''
            ) {
                http_response_code(400);

                echo json_encode([
                    'error' => 'Invalid startup argument'
                ]);

                return;
            }
        }

        $statement = $db->prepare("
            UPDATE servers
            SET
                startup_args = CAST(:startup_args AS JSONB),
                autostart = :autostart
            WHERE id = :server_id
              AND host_id = :host_id
            RETURNING id
        ");

        $statement->execute([
            'server_id' => $params['id'],
            'host_id' => $agent['host_id'],
            'startup_args' => json_encode(
                $body['startup_args'],
                JSON_THROW_ON_ERROR
            ),
            'autostart' =>
                !empty($body['autostart'])
                    ? 'true'
                    : 'false'
        ]);

        if (!$statement->fetchColumn()) {
            http_response_code(404);

            echo json_encode([
                'error' => 'Server not found for this agent'
            ]);

            return;
        }

        echo json_encode([
            'updated' => true
        ]);
    }
}