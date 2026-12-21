<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../api-php/db.php';

class AgentApplicationsTest extends TestCase
{
    private string $baseUrl =
        'http://127.0.0.1:8000/api/agents/servers';

    private function request(
        string $method,
        string $url,
        ?array $data = null,
        ?string $token = null
    ): array {

        $headers = "Content-Type: application/json\r\n";

        if ($token !== null) {
            $headers .=
                "Authorization: Bearer {$token}\r\n";
        }

        $options = [
            'http' => [
                'method' => $method,
                'ignore_errors' => true,
                'header' => $headers
            ]
        ];

        if ($data !== null) {
            $options['http']['content'] =
                json_encode($data, JSON_THROW_ON_ERROR);
        }

        $response = file_get_contents(
            $url,
            false,
            stream_context_create($options)
        );

        $statusLine = $http_response_header[0] ?? '';

        preg_match(
            '/\s(\d{3})\s/',
            $statusLine,
            $matches
        );

        return [
            'status' => (int) ($matches[1] ?? 0),
            'body' => json_decode($response ?: '', true)
        ];
    }

    public function testRuntimeConfigurationPersistence(): void
    {
        $db = get_db();

        $hostId = null;
        $agentId = null;
        $serverId = null;

        try {

            // Create test host

            $stmt = $db->query("
                INSERT INTO hosts
                (
                    name,
                    type,
                    hostname,
                    connection_type
                )
                VALUES
                (
                    'CI Runtime Host',
                    'local',
                    'localhost',
                    'local'
                )
                RETURNING id
            ");

            $hostId = (int) $stmt->fetchColumn();

            // Create test agent

            $token = bin2hex(random_bytes(32));

            $stmt = $db->prepare("
                INSERT INTO agents
                (
                    name,
                    host_id,
                    version,
                    token,
                    last_seen
                )
                VALUES
                (
                    'ci-runtime-agent',
                    :host_id,
                    '0.8.0',
                    :token,
                    NOW()
                )
                RETURNING id
            ");

            $stmt->execute([
                'host_id' => $hostId,
                'token' => $token
            ]);

            $agentId = (int) $stmt->fetchColumn();

            // Get existing Minecraft game

            $gameId = (int) $db->query("
                SELECT id
                FROM games
                WHERE slug = 'minecraft'
            ")->fetchColumn();

            $this->assertGreaterThan(0, $gameId);

            // Create test server

            $stmt = $db->prepare("
                INSERT INTO servers
                (
                    host_id,
                    game_id,
                    name,
                    install_path
                )
                VALUES
                (
                    :host_id,
                    :game_id,
                    'CI Runtime Server',
                    'servers/ci/runtime-test'
                )
                RETURNING id
            ");

            $stmt->execute([
                'host_id' => $hostId,
                'game_id' => $gameId
            ]);

            $serverId = (int) $stmt->fetchColumn();

            // Save runtime configuration

            $configuration = [
                'startup_args' => [
                    'java',
                    '-jar',
                    'paper.jar',
                    '--nogui'
                ],
                'autostart' => false
            ];

            $url =
                $this->baseUrl
                . '/'
                . $serverId
                . '/runtime-config';

            $response = $this->request(
                'PUT',
                $url,
                $configuration,
                $token
            );

            $this->assertSame(
                200,
                $response['status']
            );

            $this->assertTrue(
                $response['body']['updated']
            );

            // Verify PostgreSQL persistence

            $stmt = $db->prepare("
                SELECT
                    startup_args,
                    autostart
                FROM servers
                WHERE id = :id
            ");

            $stmt->execute([
                'id' => $serverId
            ]);

            $server = $stmt->fetch(PDO::FETCH_ASSOC);

            $this->assertNotFalse($server);

            $this->assertSame(
                $configuration['startup_args'],
                json_decode(
                    $server['startup_args'],
                    true
                )
            );

            $this->assertSame(
                'false',
                $server['autostart']
            );

            // Invalid token must be rejected

            $unauthorized = $this->request(
                'PUT',
                $url,
                $configuration,
                'invalid-token'
            );

            $this->assertSame(
                401,
                $unauthorized['status']
            );

            // Invalid startup arguments

            $invalid = $this->request(
                'PUT',
                $url,
                [
                    'startup_args' => [],
                    'autostart' => false
                ],
                $token
            );

            $this->assertSame(
                400,
                $invalid['status']
            );

        } finally {

            // Clean up test records

            if ($serverId !== null) {
                $stmt = $db->prepare(
                    "DELETE FROM servers WHERE id = :id"
                );

                $stmt->execute(['id' => $serverId]);
            }

            if ($agentId !== null) {
                $stmt = $db->prepare(
                    "DELETE FROM agents WHERE id = :id"
                );

                $stmt->execute(['id' => $agentId]);
            }

            if ($hostId !== null) {
                $stmt = $db->prepare(
                    "DELETE FROM hosts WHERE id = :id"
                );

                $stmt->execute(['id' => $hostId]);
            }
        }
    }
}
