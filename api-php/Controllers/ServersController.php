<?php

require_once __DIR__ . '/../db.php';

class ServersController
{
    public static function list(): void
    {
        $db = get_db();
        $stmt = $db->query("
            SELECT
                s.id,
                s.name,
                s.status,
                s.internal_port,
                s.public_port,
                h.name AS host_name,
                g.name AS game_name,
                p.id AS profile_id,
                p.name AS profile_name
            FROM servers s
            JOIN hosts h ON s.host_id = h.id
            JOIN games g ON s.game_id = g.id
            LEFT JOIN installation_profiles p
                ON p.id = s.profile_id
            ORDER BY s.id
        ");

        echo json_encode($stmt->fetchAll());
    }

    public static function get(array $params): void
    {
        $db = get_db();
        $stmt = $db->prepare("
            SELECT
                s.*,
                h.name AS host_name,
                g.name AS game_name,
                p.name AS profile_name
            FROM servers s
            JOIN hosts h ON s.host_id = h.id
            JOIN games g ON s.game_id = g.id
            LEFT JOIN installation_profiles p
                ON p.id = s.profile_id
            WHERE s.id = :id
        ");
        $stmt->execute(['id' => $params['id']]);

        $server = $stmt->fetch();

        if (!$server) {
            http_response_code(404);
            echo json_encode(['error' => 'Server not found']);
            return;
        }

        echo json_encode($server);
    }

    public static function create(): void
    {
        $input = json_decode(
            file_get_contents('php://input'),
            true
        );

        $required = [
            'host_id',
            'game_id',
            'name'
        ];

        foreach ($required as $field) {

            if (
                !isset($input[$field])
                || trim((string) $input[$field]) === ''
            ) {

                http_response_code(400);

                echo json_encode([
                    'error' => "Missing field: $field"
                ]);

                return;
            }
        }

        $db = get_db();

        $profile = null;

        if (
            !empty(
                $input['profile_id']
            )
        ) {

            $profileStmt =
                $db->prepare("
                    SELECT
                        id,
                        name,
                        installation_type
                    FROM installation_profiles
                    WHERE id = :id
                ");

            $profileStmt->execute([
                'id' => $input['profile_id']
            ]);

            $profile =
                $profileStmt->fetch(
                    PDO::FETCH_ASSOC
                );

            if (!$profile) {

                http_response_code(400);

                echo json_encode([
                    'error' => 'Profile not found'
                ]);

                return;
            }
        }

        $softwareStmt =
            $db->prepare("
                SELECT
                    id,
                    slug,
                    installer_slug
                FROM server_software
                WHERE id = :id
            ");

        $softwareStmt->execute([
            'id' => $input['software_id']
        ]);

        $software =
            $softwareStmt->fetch(
                PDO::FETCH_ASSOC
            );

        if (!$software) {

            http_response_code(400);

            echo json_encode([
                'error' => 'Software not found'
            ]);

            return;
        }

        $configuration =
            $input['configuration']
            ?? [];

        $configuration['installerSlug'] =
            $software['installer_slug'];

        $internalPort =
            $input['internal_port']
            ?? 25565;

        $publicPort =
            $input['public_port']
            ?? $internalPort;

        $installPath =
            trim(
                $input['install_path']
                ?? ''
            );

        if ($installPath === '') {

            $profileName =
                $profile['name']
                ?? 'custom';

            $profileName =
                strtolower(
                    preg_replace(
                        '/[^a-zA-Z0-9_-]/',
                        '-',
                        $profileName
                    )
                );

            $profileName =
                preg_replace(
                    '/-+/',
                    '-',
                    $profileName
                );

            $profileName =
                trim(
                    $profileName,
                    '-'
                );

            $serverName =
                trim(
                    $input['name']
                );

            $serverName =
                strtolower(
                    preg_replace(
                        '/[^a-zA-Z0-9_-]/',
                        '-',
                        $serverName
                    )
                );

            $serverName =
                preg_replace(
                    '/-+/',
                    '-',
                    $serverName
                );

            $serverName =
                trim(
                    $serverName,
                    '-'
                );

            if ($serverName === '') {

                $serverName =
                    'server';
            }

            $originalPath =
                'servers/'
                . $profileName
                . '/'
                . $serverName;

            $installPath =
                $originalPath;

            $counter = 2;

            $pathCheck =
                $db->prepare("
                    SELECT COUNT(*)
                    FROM servers
                    WHERE install_path = :install_path
                ");

            while (true) {

                $pathCheck->execute([
                    'install_path' =>
                        $installPath
                ]);

                $exists =
                    (int) $pathCheck
                        ->fetchColumn();

                if ($exists === 0) {

                    break;
                }

                $installPath =
                    $originalPath
                    . '-'
                    . $counter;

                $counter++;
            }
        }

        $configuration['installPath'] =
            $installPath;

        $configPath =
            trim(
                $input['config_path']
                ?? ''
            );

        if ($configPath === '') {

            $configPath =
                $installPath;
        }

        $serverStmt =
            $db->prepare("
                INSERT INTO servers
                (
                    host_id,
                    game_id,
                    profile_id,
                    name,
                    status,
                    internal_port,
                    public_port,
                    install_path,
                    config_path
                )
                VALUES
                (
                    :host_id,
                    :game_id,
                    :profile_id,
                    :name,
                    'stopped',
                    :internal_port,
                    :public_port,
                    :install_path,
                    :config_path
                )
                RETURNING id
            ");

        $serverStmt->execute([
            'host_id' => $input['host_id'],
            'game_id' => $input['game_id'],
            'profile_id' =>
                $input['profile_id']
                ?? null,
            'name' => $input['name'],
            'internal_port' => $internalPort,
            'public_port' => $publicPort,
            'install_path' => $installPath,
            'config_path' => $configPath
        ]);

        $serverId =
            (int) $serverStmt
                ->fetchColumn();

        $jobStmt =
            $db->prepare("
                INSERT INTO installation_jobs
                (
                    server_id,
                    host_id,
                    profile_id,
                    installation_type,
                    status,
                    configuration
                )
                VALUES
                (
                    :server_id,
                    :host_id,
                    :profile_id,
                    :installation_type,
                    'pending',
                    CAST(:configuration AS JSONB)
                )
                RETURNING id
            ");

        $jobStmt->execute([
            'server_id' => $serverId,

            'host_id' => $input['host_id'],

            'profile_id' =>
                $input['profile_id']
                ?? null,

            'installation_type' =>
                $profile['installation_type']
                ?? 'automatic',

            'configuration' =>
                json_encode(
                    $configuration
                )
        ]);

        $jobId =
            (int) $jobStmt
                ->fetchColumn();

        echo json_encode([
            'server_id' => $serverId,
            'job_id' => $jobId,
            'install_path' => $installPath,
            'config_path' => $configPath
        ]);
    }

    public static function delete(array $params): void
    {
        $db = get_db();
        $stmt = $db->prepare("DELETE FROM servers WHERE id = :id");
        $stmt->execute(['id' => $params['id']]);

        echo json_encode(['deleted' => true]);
    }

    public static function getConsole(array $params): void
    {
        $db = get_db();
        $stmt = $db->prepare("
            SELECT id, timestamp, message
            FROM console_logs
            WHERE server_id = :id
            ORDER BY id DESC
            LIMIT 200
        ");
        $stmt->execute(['id' => $params['id']]);

        echo json_encode($stmt->fetchAll());
    }

    public static function sendConsoleCommand(array $params): void
    {
        $input = json_decode(file_get_contents('php://input'), true);

        if (!isset($input['command'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Missing command']);
            return;
        }

        $url = getenv('JAVA_ORCHESTRATOR_URL') . "/server/" . $params['id'] . "/console";

        $response = file_get_contents($url, false, stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\n",
                'content' => json_encode(['command' => $input['command']])
            ]
        ]));

        echo $response ?: json_encode(['status' => 'sent']);
    }

    public static function getMetrics(array $params): void
    {
        $db = get_db();
        $stmt = $db->prepare("
            SELECT timestamp, cpu_percent, ram_mb
            FROM metrics
            WHERE server_id = :id
            ORDER BY timestamp DESC
            LIMIT 50
        ");
        $stmt->execute(['id' => $params['id']]);

        echo json_encode($stmt->fetchAll());
    }
}