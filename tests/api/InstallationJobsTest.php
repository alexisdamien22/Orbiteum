<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../api-php/db.php';

class InstallationJobsTest extends TestCase
{
    private string $baseUrl =
        'http://127.0.0.1:8000/api/installation-jobs';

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

    public function testInstallationJobsEndpoints(): void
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
                'CI Job Host',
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

        $profileId = (int) $db->query("
            INSERT INTO installation_profiles
            (
                name,
                installation_type
            )
            VALUES
            (
                'CI Profile',
                'automatic'
            )
            RETURNING id
        ")->fetchColumn();

        $serverId = (int) $db->query("
            INSERT INTO servers
            (
                host_id,
                game_id,
                profile_id,
                name,
                install_path
            )
            VALUES
            (
                {$hostId},
                {$gameId},
                {$profileId},
                'CI Server',
                '/srv/ci'
            )
            RETURNING id
        ")->fetchColumn();

        $jobId = (int) $db->query("
            INSERT INTO installation_jobs
            (
                server_id,
                host_id,
                profile_id,
                installation_type,
                status
            )
            VALUES
            (
                {$serverId},
                {$hostId},
                {$profileId},
                'automatic',
                'pending'
            )
            RETURNING id
        ")->fetchColumn();

        $list = $this->request(
            'GET',
            $this->baseUrl
        );

        $this->assertSame(
            200,
            $list['status']
        );

        $this->assertIsArray(
            $list['body']
        );

        $job = $this->request(
            'GET',
            $this->baseUrl . '/' . $jobId
        );

        $this->assertSame(
            200,
            $job['status']
        );

        $this->assertSame(
            $jobId,
            (int) $job['body']['id']
        );

        $this->assertSame(
            'pending',
            $job['body']['status']
        );

        $notFound = $this->request(
            'GET',
            $this->baseUrl . '/999999'
        );

        $this->assertSame(
            404,
            $notFound['status']
        );
    }
}