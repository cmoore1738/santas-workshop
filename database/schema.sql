
-- Santa's Christmas Workshop
-- Project 3 - Winter 2026
-- MySQL Database Schema

-- 1. User accounts

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- 2. Player profiles

CREATE TABLE IF NOT EXISTS profiles (
    user_id INT PRIMARY KEY,
    display_name VARCHAR(50) NOT NULL,
    skill_level VARCHAR(30) DEFAULT 'Beginner',
    magic_points INT UNSIGNED DEFAULT 0,
    story_chapter INT UNSIGNED DEFAULT 1,
    recommended_difficulty ENUM(
        'easy', 'normal', 'hard'
    ) DEFAULT 'normal',

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- 3. Player preferences

CREATE TABLE IF NOT EXISTS preferences (
    user_id INT PRIMARY KEY,

    theme ENUM(
        'workshop', 'village', 'christmas'
    ) DEFAULT 'workshop',

    board_size INT DEFAULT 4,

    color_mode ENUM(
        'auto', 'day', 'night'
    ) DEFAULT 'auto',

    music_enabled BOOLEAN DEFAULT FALSE,
    reduced_motion BOOLEAN DEFAULT FALSE,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- 4. Puzzle configurations

CREATE TABLE IF NOT EXISTS puzzles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    board_size INT NOT NULL,

    theme ENUM(
        'workshop', 'village', 'christmas'
    ) NOT NULL,

    difficulty ENUM(
        'easy', 'normal', 'hard'
    ) NOT NULL,

    starting_board TEXT NOT NULL,
    solution_path TEXT NOT NULL,
    starting_distance INT UNSIGNED NOT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- 5. Game sessions

CREATE TABLE IF NOT EXISTS game_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    puzzle_id INT NOT NULL UNIQUE,

    moves INT UNSIGNED DEFAULT 0,
    time_seconds INT UNSIGNED DEFAULT 0,
    assists_used INT UNSIGNED DEFAULT 0,
    move_history TEXT,

    status ENUM(
        'active', 'completed', 'abandoned'
    ) DEFAULT 'active',

    started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ended_at DATETIME DEFAULT NULL,

    FOREIGN KEY (puzzle_id)
        REFERENCES puzzles(id)
        ON DELETE CASCADE,

    INDEX idx_session_status (status),
    INDEX idx_leaderboard (
        status, moves, time_seconds
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- 6. Christmas rewards

CREATE TABLE IF NOT EXISTS rewards (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,

    reward_key VARCHAR(50) NOT NULL,
    reward_name VARCHAR(100) NOT NULL,

    unlocked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY unique_reward (
        user_id, reward_key
    ),

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- 7. Player analytics

CREATE TABLE IF NOT EXISTS analytics (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    session_id INT DEFAULT NULL,

    event_type VARCHAR(50) NOT NULL,
    event_data TEXT,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE,

    FOREIGN KEY (session_id)
        REFERENCES game_sessions(id)
        ON DELETE SET NULL,

    INDEX idx_user_events (
        user_id, event_type
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
