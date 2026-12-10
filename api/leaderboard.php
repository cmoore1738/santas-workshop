
<?php

// Santa's Christmas Workshop
// Leaderboard API

require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond($data, $status = 200) {

    http_response_code($status);

    echo json_encode($data);

    exit;

}

// Only allow GET requests

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {

    header('Allow: GET');

    respond([
        'success' => false,
        'message' => 'Method not allowed.'
    ], 405);

}

// Optional leaderboard filters

$size = filter_var(
    $_GET['size'] ?? 4,
    FILTER_VALIDATE_INT
);

$difficulty = $_GET['difficulty'] ?? 'all';

$theme = $_GET['theme'] ?? 'all';

// Validate board size

if (!in_array($size, [3, 4, 6, 8, 10], true)) {

    respond([
        'success' => false,
        'message' => 'Invalid board size.'
    ], 400);

}

// Validate difficulty

if (!in_array(
    $difficulty,
    ['all', 'easy', 'normal', 'hard'],
    true
)) {

    respond([
        'success' => false,
        'message' => 'Invalid difficulty.'
    ], 400);

}

// Validate theme

if (!in_array(
    $theme,
    ['all', 'workshop', 'village', 'christmas'],
    true
)) {

    respond([
        'success' => false,
        'message' => 'Invalid theme.'
    ], 400);

}

try {

    $pdo = getDatabaseConnection();

    // Retrieve completed games only

    $sql = "
        SELECT
            pr.display_name AS player,
            p.board_size,
            p.theme,
            p.difficulty,
            g.moves,
            g.time_seconds,
            g.assists_used,
            g.ended_at

        FROM game_sessions g

        JOIN puzzles p
            ON g.puzzle_id = p.id

        JOIN profiles pr
            ON p.user_id = pr.user_id

        WHERE g.status = 'completed'

        AND p.board_size = ?
    ";

    $parameters = [$size];

    // Filter difficulty

    if ($difficulty !== 'all') {

        $sql .= " AND p.difficulty = ?";

        $parameters[] = $difficulty;

    }

    // Filter theme

    if ($theme !== 'all') {

        $sql .= " AND p.theme = ?";

        $parameters[] = $theme;

    }

    // Rank players by moves and completion time

    $sql .= "
        ORDER BY
            g.moves ASC,
            g.time_seconds ASC,
            g.id ASC

        LIMIT 25
    ";

    $statement = $pdo->prepare($sql);

    $statement->execute($parameters);

    $scores = $statement->fetchAll();

    // Assign ranking positions

    foreach ($scores as $index => &$score) {

        $score['rank'] = $index + 1;

    }

    unset($score);

    respond([
        'success' => true,
        'scores' => $scores,
        'filters' => [
            'size' => $size,
            'difficulty' => $difficulty,
            'theme' => $theme
        ]
    ]);

} catch (Throwable $exception) {

    error_log($exception->getMessage());

    respond([
        'success' => false,
        'message' => 'Leaderboard unavailable.'
    ], 500);

}
