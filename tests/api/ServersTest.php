<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../api-php/db.php';

class ServersTest extends TestCase
{
    private string $baseUrl =
        'http://127.0.0.1:8000/api/servers';

    private function request(
        string $method,
        string $url,
        ?array $data = null
    ): array {
        $options = [
            'http' => [
                'method' => $method,
                'ignore_errors' => true,
                'header' => "Content-Type: application/json\r\n"
            ]
        ];

        if ($data !== null) {
            $options['http']['content'] =
                json_encode($data);
        }

        $response = file_get_contents(
            $url,
            false,
            stream_context_create($options)
        );

        $statusLine =
            $http_response_header[0] ?? '';

        preg_match(
            '/\s(\d{3})\s/',
            $statusLine,
            $matches
        );

        return [
            'status' =>
                (int) ($matches[1] ?? 0),

            'body' =>
                json_decode(
                    $response ?: '',
                    true
                )
        ];
    }

    public function testCreatingServerCreatesInstallationJob(): void
    {
        $db = get_db();

        $hostId = (int) $db->query("
            INSERT INTO hosts
            (
                name,
                type,
                hostname,
                connection_type
            )
            VALUES
            (
                'CI Test Host',
                'local',
                'localhost',
                'local'
            )
            RETURNING id
        ")->fetchColumn();

        $gameId = (int) $db->query("
            SELECT id
            FROM games
            WHERE slug = 'minecraft'
            LIMIT 1
        ")->fetchColumn();

        $softwareStmt = $db->prepare("
            SELECT id
            FROM server_software
            WHERE game_id = :game_id
            AND slug = :slug
        ");

        $softwareStmt->execute([
            'game_id' => $gameId,
            'slug' => 'paper'
        ]);

        $softwareId = (int) $softwareStmt->fetchColumn();

        $this->assertGreaterThan(
            0,
            $softwareId,
            'Paper software must exist in the database'
        );

        $profileStmt = $db->prepare("
            INSERT INTO installation_profiles
            (
                name,
                software_id,
                installation_type,
                configuration
            )
            VALUES
            (
                :name,
                :software_id,
                'automatic',
                CAST(:configuration AS JSONB)
            )
            RETURNING id
        ");

        $profileStmt->execute([
            'name' => 'CI Paper Profile',
            'software_id' => $softwareId,
            'configuration' => json_encode([
                'minecraftVersion' => '1.21.4'
            ])
        ]);

        $profileId =
            (int) $profileStmt->fetchColumn();

        $created = $this->request(
            'POST',
            $this->baseUrl,
            [
                'host_id' => $hostId,
                'game_id' => $gameId,
                'software_id' => $softwareId,
                'profile_id' => $profileId,
                'name' => 'CI Lobby',
                'internal_port' => 25565,
                'public_port' => 25565,
                'install_path' => '/srv/lobby',
                'config_path' => '/srv/lobby'
            ]
        );

        $this->assertSame(
            200,
            $created['status'],
            'Server creation failed: '
            . json_encode($created['body'])
        );

        $this->assertArrayHasKey(
            'server_id',
            $created['body']
        );

        $this->assertArrayHasKey(
            'job_id',
            $created['body']
        );

        $serverId =
            $created['body']['server_id'];

        $jobId =
            $created['body']['job_id'];

        $serverStmt = $db->prepare("
            SELECT *
            FROM servers
            WHERE id = :id
        ");

        $serverStmt->execute([
            'id' => $serverId
        ]);

        $server =
            $serverStmt->fetch(
                PDO::FETCH_ASSOC
            );

        $this->assertNotFalse(
            $server
        );

        $this->assertEquals(
            $profileId,
            $server['profile_id']
        );

        $jobStmt = $db->prepare("
            SELECT *
            FROM installation_jobs
            WHERE id = :id
        ");

        $jobStmt->execute([
            'id' => $jobId
        ]);

        $job =
            $jobStmt->fetch(
                PDO::FETCH_ASSOC
            );

        $this->assertNotFalse(
            $job
        );

        $this->assertEquals(
            $serverId,
            $job['server_id']
        );

        $this->assertEquals(
            $profileId,
            $job['profile_id']
        );

        $this->assertEquals(
            'pending',
            $job['status']
        );
    }
}