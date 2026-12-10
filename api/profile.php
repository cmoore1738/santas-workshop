
<?php

// Santa's Christmas Workshop
// Player Profile API

session_start();

require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond($data, $status = 200) {

    http_response_code($status);

    echo json_encode($data);

    exit;

}

// Check authentication

if (empty($_SESSION['user_id'])) {

    respond([
        'success' => false,
        'authenticated' => false,
        'message' => 'Please log in first.'
    ], 401);

}

$userId = (int) $_SESSION['user_id'];

$pdo = null;

try {

    $pdo = getDatabaseConnection();

    // GET PLAYER PROFILE

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {

        // Retrieve profile information

        $statement = $pdo->prepare(
            "SELECT
                u.username,
                p.display_name,
                p.skill_level,
                p.magic_points,
                p.story_chapter,
                p.recommended_difficulty

             FROM users u

             JOIN profiles p
                ON u.id = p.user_id

             WHERE u.id = ?"
        );

        $statement->execute([$userId]);

        $profile = $statement->fetch();

        if (!$profile) {

            respond([
                'success' => false,
                'message' => 'Profile not found.'
            ], 404);

        }

        // Retrieve preferences

        $statement = $pdo->prepare(
            "SELECT
                theme,
                board_size,
                color_mode,
                music_enabled,
                reduced_motion

             FROM preferences

             WHERE user_id = ?"
        );

        $statement->execute([$userId]);

        $preferences = $statement->fetch();

        // Retrieve unlocked rewards

        $statement = $pdo->prepare(
            "SELECT
                reward_key,
                reward_name,
                unlocked_at

             FROM rewards

             WHERE user_id = ?

             ORDER BY unlocked_at ASC"
        );

        $statement->execute([$userId]);

        $rewards = $statement->fetchAll();

        // Retrieve overall performance statistics

        $statement = $pdo->prepare(
            "SELECT

                COUNT(*) AS completed_games,

                COALESCE(
                    AVG(g.moves), 0
                ) AS average_moves,

                COALESCE(
                    AVG(g.time_seconds), 0
                ) AS average_time

             FROM game_sessions g

             JOIN puzzles p
                ON g.puzzle_id = p.id

             WHERE p.user_id = ?

             AND g.status = 'completed'"
        );

        $statement->execute([$userId]);

        $analytics = $statement->fetch();

        // Count abandoned games

        $statement = $pdo->prepare(
            "SELECT COUNT(*)

             FROM game_sessions g

             JOIN puzzles p
                ON g.puzzle_id = p.id

             WHERE p.user_id = ?

             AND g.status = 'abandoned'"
        );

        $statement->execute([$userId]);

        $analytics['abandoned_games'] =
            (int) $statement->fetchColumn();

        // Retrieve recent completed games

        $statement = $pdo->prepare(
            "SELECT

                p.board_size,
                p.theme,
                p.difficulty,
                p.starting_distance,
                g.moves,
                g.time_seconds,
                g.assists_used,
                g.ended_at

             FROM game_sessions g

             JOIN puzzles p
                ON g.puzzle_id = p.id

             WHERE p.user_id = ?

             AND g.status = 'completed'

             ORDER BY g.ended_at DESC, g.id DESC

             LIMIT 3"
        );

        $statement->execute([$userId]);

        $recentRuns = $statement->fetchAll();

        // Return all profile information

        respond([
            'success' => true,
            'authenticated' => true,
            'csrf_token' => $_SESSION['csrf_token'],
            'profile' => $profile,
            'preferences' => $preferences,
            'rewards' => $rewards,
            'analytics' => $analytics,
            'recent_runs' => $recentRuns
        ]);

    }

    // Only allow POST for changes

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

        header('Allow: GET, POST');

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

    // UPDATE PLAYER PREFERENCES

    if ($action === 'update_preferences') {

        $theme = $data['theme'] ?? 'workshop';

        $size = $data['board_size'] ?? 4;

        $colorMode = $data['color_mode'] ?? 'auto';

        $music = $data['music_enabled'] ?? false;

        $reducedMotion =
            $data['reduced_motion'] ?? false;

        if (

            !in_array(
                $theme,
                ['workshop', 'village', 'christmas'],
                true
            ) ||

            !in_array(
                $size,
                [3, 4, 6, 8, 10],
                true
            ) ||

            !in_array(
                $colorMode,
                ['auto', 'day', 'night'],
                true
            ) ||

            !is_bool($music) ||

            !is_bool($reducedMotion)

        ) {

            respond([
                'success' => false,
                'message' => 'Invalid preferences.'
            ], 400);

        }

        $statement = $pdo->prepare(
            "UPDATE preferences

             SET theme = ?,
                 board_size = ?,
                 color_mode = ?,
                 music_enabled = ?,
                 reduced_motion = ?

             WHERE user_id = ?"
        );

        $statement->execute([
            $theme,
            $size,
            $colorMode,
            (int) $music,
            (int) $reducedMotion,
            $userId
        ]);

        respond([
            'success' => true,
            'message' => 'Preferences saved.'
        ]);

    }

    // UPDATE DISPLAY NAME

    if ($action === 'update_profile') {

        $displayName = $data['display_name'] ?? '';

        if (!is_string($displayName)) {

            respond([
                'success' => false,
                'message' => 'Invalid display name.'
            ], 400);

        }

        $displayName = trim($displayName);

        if (
            strlen($displayName) < 3 ||
            strlen($displayName) > 50
        ) {

            respond([
                'success' => false,
                'message' =>
                    'Display name must contain 3-50 bytes.'
            ], 400);

        }

        $statement = $pdo->prepare(
            "UPDATE profiles

             SET display_name = ?

             WHERE user_id = ?"
        );

        $statement->execute([
            $displayName,
            $userId
        ]);

        respond([
            'success' => true,
            'message' => 'Profile updated.'
        ]);

    }

    // PURCHASE MAGIC HINT

    if ($action === 'buy_magic_hint') {

        $sessionId = $data['session_id'] ?? 0;

        if (!is_int($sessionId) || $sessionId <= 0) {

            respond([
                'success' => false,
                'message' => 'Invalid game session.'
            ], 400);

        }

        $pdo->beginTransaction();

        // Lock profile to prevent simultaneous spending

        $statement = $pdo->prepare(
            "SELECT magic_points

             FROM profiles

             WHERE user_id = ?

             FOR UPDATE"
        );

        $statement->execute([$userId]);

        $profile = $statement->fetch();

        if (!$profile || (int) $profile['magic_points'] < 2) {

            $pdo->rollBack();

            respond([
                'success' => false,
                'message' => 'Not enough magic points.'
            ], 409);

        }

        // Verify active session ownership

        $statement = $pdo->prepare(
            "SELECT g.id

             FROM game_sessions g

             JOIN puzzles p
                ON g.puzzle_id = p.id

             WHERE g.id = ?

             AND p.user_id = ?

             AND g.status = 'active'

             FOR UPDATE"
        );

        $statement->execute([
            $sessionId,
            $userId
        ]);

        if (!$statement->fetch()) {

            $pdo->rollBack();

            respond([
                'success' => false,
                'message' => 'No active game session.'
            ], 409);

        }

        // Deduct two magic points

        $statement = $pdo->prepare(
            "UPDATE profiles

             SET magic_points = magic_points - 2

             WHERE user_id = ?"
        );

        $statement->execute([$userId]);

        // Record power-up usage

        $statement = $pdo->prepare(
            "INSERT INTO analytics

             (
                user_id,
                session_id,
                event_type,
                event_data
             )

             VALUES (?, ?, 'magic_hint_purchased', ?)"
        );

        $statement->execute([
            $userId,
            $sessionId,
            json_encode([
                'cost' => 2,
                'power_up' => 'extra_hint'
            ])
        ]);

        $remainingPoints =
            (int) $profile['magic_points'] - 2;

        $pdo->commit();

        respond([
            'success' => true,
            'magic_points' => $remainingPoints,
            'hints_awarded' => 1,
            'message' => 'Magic hint restored!'
        ]);

    }

    // Reject unknown actions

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
        'message' => 'Profile service unavailable.'
    ], 500);

}
