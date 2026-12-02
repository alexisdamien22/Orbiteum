<?php

declare(strict_types=1);

function getOrCreatePaperSoftware(
    PDO $pdo,
    int $gameId
): int {

    $statement =
        $pdo->prepare(
            "
            SELECT id
            FROM server_software
            WHERE game_id = :game_id
            AND slug = 'paper'
            "
        );

    $statement->execute([
        'game_id' => $gameId
    ]);

    $existing =
        $statement->fetchColumn();

    if ($existing !== false) {
        return (int) $existing;
    }

    $statement =
        $pdo->prepare(
            "
            INSERT INTO server_software
            (
                game_id,
                name,
                slug,
                provider,
                installer_slug,
                metadata
            )
            VALUES
            (
                :game_id,
                'Paper',
                'paper',
                'PaperMC',
                'paper',
                CAST(:metadata AS JSONB)
            )
            RETURNING id
            "
        );

    $statement->execute([
        'game_id' => $gameId,
        'metadata' => json_encode([
            'runtime' => 'java',
            'supportsPlugins' => true,
            'supportsMods' => false
        ])
    ]);

    return (int)
        $statement->fetchColumn();
}