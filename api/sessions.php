
<?php

// Santa's Christmas Workshop
// Game Session API

session_start();

require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data);
    exit;
}

// Require authenticated user

if (empty($_SESSION['user_id'])) {
    respond([
        'success' => false,
        'message' => 'Please log in first.'
    ], 401);
}

$userId = (int) $_SESSION['user_id'];

// Validate board configuration

function validBoard($board, $size) {

    if (!is_array($board) ||
        count($board) !== $size * $size) {
        return false;
    }

    foreach ($board as $value) {
        if (!is_int($value)) {
            return false;
        }
    }

    sort($board, SORT_NUMERIC);

    return $board === range(0, $size * $size - 1);
}

// Create solved board

function solvedBoard($size) {

    $board = range(1, $size * $size - 1);
    $board[] = 0;

    return $board;
}

// Replay legal tile movements

function replayMoves($board, $history, $size) {

    if (!is_array($history) ||
        count($history) > 100000) {
        return false;
    }

    foreach ($history as $tile) {

        if (!is_int($tile) || $tile <= 0) {
            return false;
        }

        $index = array_search($tile, $board, true);
        $empty = array_search(0, $board, true);

        if ($index === false || $empty === false) {
            return false;
        }

        $distance =
            abs(intdiv($index, $size) -
                intdiv($empty, $size)) +
            abs(($index % $size) -
                ($empty % $size));

        if ($distance !== 1) {
            return false;
        }

        $board[$empty] = $tile;
        $board[$index] = 0;

    }

    return $board;
}

// Calculate Manhattan distance

function boardDistance($board, $size) {

    $distance = 0;

    foreach ($board as $index => $value) {

        if ($value === 0) {
            continue;
        }

        $target = $value - 1;

        $distance +=
            abs(intdiv($index, $size) -
                intdiv($target, $size)) +
            abs(($index % $size) -
                ($target % $size));

    }

    return $distance;
}

// Calculate adaptive difficulty

function calculateNextDifficulty($runs) {

    if (count($runs) < 3) {
        return 'normal';
    }

    $totalScore = 0;

    foreach ($runs as $run) {

        $baseline = max(
            (int) $run['starting_distance'], 1
        );

        $efficiency = $baseline /
            max((int) $run['moves'], 1);

        $speed = (int) $run['time_seconds'] /
            $baseline;

        $score = 0;

        if ($efficiency >= 0.6) {
            $score += 2;
        } elseif ($efficiency >= 0.3) {
            $score += 1;
        }

        if ($speed <= 2) {
            $score += 2;
        } elseif ($speed <= 5) {
            $score += 1;
        }

        if ((int) $run['assists_used'] > 0) {
            $score = max(0, $score - 1);
        }

        $totalScore += $score;

    }

    $average = $totalScore / count($runs);

    if ($average >= 3) {
        return 'hard';
    }

    if ($average >= 1.5) {
        return 'normal';
    }

    return 'easy';
}

// Update player progression

function updateProgress($pdo, $userId) {

    $statement = $pdo->prepare(
        "SELECT COUNT(*)
         FROM game_sessions g
         JOIN puzzles p ON g.puzzle_id = p.id
         WHERE p.user_id = ?
         AND g.status = 'completed'"
    );

    $statement->execute([$userId]);

    $total = (int) $statement->fetchColumn();

    // Retrieve last three completed games only

    $statement = $pdo->prepare(
        "SELECT g.moves, g.time_seconds,
                g.assists_used, p.starting_distance
         FROM game_sessions g
         JOIN puzzles p ON g.puzzle_id = p.id
         WHERE p.user_id = ?
         AND g.status = 'completed'
         ORDER BY g.ended_at DESC, g.id DESC
         LIMIT 3"
    );

    $statement->execute([$userId]);

    $recent = $statement->fetchAll();

    $nextDifficulty =
        calculateNextDifficulty($recent);

    $skill = 'Beginner';

    if ($total >= 3) {

        $skills = [
            'easy' => 'Elf Apprentice',
            'normal' => 'Skilled Elf',
            'hard' => 'Master Elf'
        ];

        $skill = $skills[$nextDifficulty];

    }

    // Determine story chapter

    $chapter = 1;

    if ($total >= 10) {
        $chapter = 5;
    } elseif ($total >= 5) {
        $chapter = 4;
    } elseif ($total >= 3) {
        $chapter = 3;
    } elseif ($total >= 1) {
        $chapter = 2;
    }

    // Update profile and award magic points

    $statement = $pdo->prepare(
        "UPDATE profiles
         SET magic_points = magic_points + 2,
             skill_level = ?,
             story_chapter = ?,
             recommended_difficulty = ?
         WHERE user_id = ?"
    );

    $statement->execute([
        $skill,
        $chapter,
        $nextDifficulty,
        $userId
    ]);

    // Unlock achievement rewards

    $rewards = [
        ['first', "Santa's First Gift", 1],
        ['elf', 'Magical Elf Badge', 3],
        ['snowflake', 'Golden Snowflake', 5],
        ['master', 'Christmas Champion', 10]
    ];

    $statement = $pdo->prepare(
        "INSERT INTO rewards
         (user_id, reward_key, reward_name)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE
         reward_name = VALUES(reward_name)"
    );

    foreach ($rewards as $reward) {

        if ($total >= $reward[2]) {

            $statement->execute([
                $userId,
                $reward[0],
                $reward[1]
            ]);

        }

    }

    return [
        'completed_games' => $total,
        'recommended_difficulty' => $nextDifficulty,
        'skill_level' => $skill,
        'story_chapter' => $chapter
    ];
}

// Database operations

$pdo = null;

try {

    $pdo = getDatabaseConnection();

    // Retrieve game history

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {

        $statement = $pdo->prepare(
            "SELECT g.id, p.board_size,
                    p.theme, p.difficulty,
                    p.starting_distance,
                    g.moves, g.time_seconds,
                    g.assists_used, g.status,
                    g.started_at, g.ended_at
             FROM game_sessions g
             JOIN puzzles p ON g.puzzle_id = p.id
             WHERE p.user_id = ?
             ORDER BY g.id DESC"
        );

        $statement->execute([$userId]);

        respond([
            'success' => true,
            'sessions' => $statement->fetchAll()
        ]);

    }

    // Only allow POST for updates

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

        respond([
            'success' => false,
            'message' => 'Method not allowed.'
        ], 405);

    }

    // Validate CSRF token

    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

    if (
        empty($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {

        respond([
            'success' => false,
            'message' => 'Invalid security token.'
        ], 403);

    }

    // Read JSON request

    $data = json_decode(
        file_get_contents('php://input'),
        true
    );

    if (!is_array($data)) {

        respond([
            'success' => false,
            'message' => 'Invalid JSON request.'
        ], 400);

    }

    $action = $data['action'] ?? '';

    // START A NEW GAME SESSION

    if ($action === 'start') {

        $size = $data['size'] ?? 0;
        $theme = $data['theme'] ?? '';
        $difficulty = $data['difficulty'] ?? '';
        $board = $data['board'] ?? [];
        $shuffleHistory = $data['shuffle_history'] ?? [];

        if (
            !in_array($size, [3, 4, 6, 8, 10], true) ||
            !in_array($theme, [
                'workshop', 'village', 'christmas'
            ], true) ||
            !in_array($difficulty, [
                'easy', 'normal', 'hard'
            ], true) ||
            !validBoard($board, $size)
        ) {

            respond([
                'success' => false,
                'message' => 'Invalid puzzle configuration.'
            ], 400);

        }

        // Verify the shuffle used legal moves

        $generated = replayMoves(
            solvedBoard($size),
            $shuffleHistory,
            $size
        );

        if (
            $generated !== $board ||
            $board === solvedBoard($size)
        ) {

            respond([
                'success' => false,
                'message' => 'Invalid shuffled board.'
            ], 400);

        }

        $startingDistance =
            boardDistance($board, $size);

        $solution = array_reverse($shuffleHistory);

        $pdo->beginTransaction();

        // Store puzzle configuration

        $statement = $pdo->prepare(
            "INSERT INTO puzzles
             (user_id, board_size, theme,
              difficulty, starting_board,
              solution_path, starting_distance)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );

        $statement->execute([
            $userId,
            $size,
            $theme,
            $difficulty,
            json_encode($board),
            json_encode($solution),
            $startingDistance
        ]);

        $puzzleId = (int) $pdo->lastInsertId();

        // Create active session

        $statement = $pdo->prepare(
            "INSERT INTO game_sessions
             (puzzle_id, status)
             VALUES (?, 'active')"
        );

        $statement->execute([$puzzleId]);

        $sessionId = (int) $pdo->lastInsertId();

        // Record analytics event

        $statement = $pdo->prepare(
            "INSERT INTO analytics
             (user_id, session_id, event_type, event_data)
             VALUES (?, ?, 'game_started', ?)"
        );

        $statement->execute([
            $userId,
            $sessionId,
            json_encode([
                'size' => $size,
                'theme' => $theme,
                'difficulty' => $difficulty
            ])
        ]);

        $pdo->commit();

        respond([
            'success' => true,
            'session_id' => $sessionId
        ], 201);

    }

    // COMPLETE OR ABANDON A SESSION

    if ($action === 'finish' ||
        $action === 'abandon') {

        $sessionId = $data['session_id'] ?? 0;
        $moves = $data['moves'] ?? 0;
        $seconds = $data['seconds'] ?? 0;
        $assists = $data['assists'] ?? 0;
        $history = $data['move_history'] ?? [];

        if (
            !is_int($sessionId) ||
            $sessionId <= 0 ||
            !is_int($moves) ||
            !is_int($seconds) ||
            !is_int($assists) ||
            $moves < 0 ||
            $moves > 100000 ||
            $seconds < 0 ||
            $seconds > 86400 ||
            $assists < 0 ||
            $assists > 100000 ||
            !is_array($history) ||
            count($history) !== $moves
        ) {

            respond([
                'success' => false,
                'message' => 'Invalid game statistics.'
            ], 400);

        }

        $pdo->beginTransaction();

        // Lock player profile during progression updates

        $statement = $pdo->prepare(
            "SELECT user_id FROM profiles
             WHERE user_id = ?
             FOR UPDATE"
        );

        $statement->execute([$userId]);

        // Verify ownership and active status

        $statement = $pdo->prepare(
            "SELECT g.status, p.starting_board,
                    p.board_size
             FROM game_sessions g
             JOIN puzzles p ON g.puzzle_id = p.id
             WHERE g.id = ? AND p.user_id = ?
             FOR UPDATE"
        );

        $statement->execute([
            $sessionId,
            $userId
        ]);

        $session = $statement->fetch();

        if (!$session ||
            $session['status'] !== 'active') {

            $pdo->rollBack();

            respond([
                'success' => false,
                'message' => 'Session unavailable or already closed.'
            ], 409);

        }

        $size = (int) $session['board_size'];

        $startingBoard = json_decode(
            $session['starting_board'],
            true
        );

        $finalBoard = replayMoves(
            $startingBoard,
            $history,
            $size
        );

        // Reject illegal move histories

        if ($finalBoard === false) {

            $pdo->rollBack();

            respond([
                'success' => false,
                'message' => 'Illegal puzzle movement detected.'
            ], 400);

        }

        // Completed games must actually be solved

        if (
            $action === 'finish' &&
            $finalBoard !== solvedBoard($size)
        ) {

            $pdo->rollBack();

            respond([
                'success' => false,
                'message' => 'Puzzle is not solved.'
            ], 400);

        }

        $status = $action === 'finish'
            ? 'completed'
            : 'abandoned';

        // Save session results

        $statement = $pdo->prepare(
            "UPDATE game_sessions
             SET moves = ?,
                 time_seconds = ?,
                 assists_used = ?,
                 move_history = ?,
                 status = ?,
                 ended_at = NOW()
             WHERE id = ?"
        );

        $statement->execute([
            $moves,
            $seconds,
            $assists,
            json_encode($history),
            $status,
            $sessionId
        ]);

        // Record analytics event

        $statement = $pdo->prepare(
            "INSERT INTO analytics
             (user_id, session_id, event_type, event_data)
             VALUES (?, ?, ?, ?)"
        );

        $statement->execute([
            $userId,
            $sessionId,
            'game_' . $status,
            json_encode([
                'moves' => $moves,
                'seconds' => $seconds,
                'assists' => $assists
            ])
        ]);

        $progress = null;

        // Abandoned games never award points
        // or change adaptive difficulty

        if ($status === 'completed') {

            $progress = updateProgress(
                $pdo,
                $userId
            );

        }

        $pdo->commit();

        respond([
            'success' => true,
            'status' => $status,
            'progress' => $progress
        ]);

    }

    respond([
        'success' => false,
        'message' => 'Unknown action.'
    ], 400);

} catch (Throwable $exception) {

    if ($pdo && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($exception->getMessage());

    respond([
        'success' => false,
        'message' => 'Game service unavailable.'
    ], 500);

}
