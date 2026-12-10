# Santa's Christmas Workshop

## Project Overview
Santa's Christmas Workshop is an interactive sliding puzzle game developed for CSC 4370 Web Programming at Georgia State University. The project implements Version 1: Adaptive Play, with Christmas-themed visuals, dynamic difficulty, player analytics, achievements, and story progression.

## Developer
Cornelius Moore — Undergraduate Computer Science Student

## Project Links
- Live Application: https://codd.cs.gsu.edu/~cmoore134/project3/
- GitHub Repository: https://github.com/cmoore1738/santas-workshop

## Technologies Used
- HTML5
- CSS3
- JavaScript
- PHP
- MySQL/MariaDB
- Web Audio API
- Git and GitHub

## Core Features
- Three Christmas-themed image modes
- 3x3, 4x4, 6x6, 8x8, and 10x10 puzzle boards
- Easy, Normal, and Hard difficulty levels
- Solvable puzzle generation through legal movements
- Strategic row and column shuffling
- Move validation and movable tile highlighting
- Timer and move counter
- Difficulty-based hints and previews
- Adaptive difficulty using the last three completed games
- Dynamic Christmas music and sound effects
- Victory animations
- Responsive design and keyboard support
- Player performance analytics

## Undergraduate Features

### U1 — Festive Theme System
Dynamic Christmas visuals, time-based themes, day/night controls, and victory celebrations.

### U2 — Gift and Reward System
Players unlock unique achievements after completing 1, 3, 5, and 10 puzzles.

### U3 — Holiday Magic Power-Ups
Players earn two magic points for completing a puzzle and can exchange two points for an additional hint.

### U4 — Christmas Story Mode
New Christmas story chapters unlock as players complete puzzles and reach progression milestones.

## Application Architecture

| File | Responsibility |
|---|---|
| index.html | Application structure |
| styles.css | Visual styling and responsive layouts |
| puzzle.js | Puzzle generation, movement, and game sessions |
| difficulty.js | Adaptive difficulty and analytics |
| audio.js | Music and sound effects |
| rewards.js | Achievements, magic points, and story progression |
| api.js | Frontend and backend communication |
| register.php | Account registration |
| login.php | Authentication |
| logout.php | Session termination |
| api/sessions.php | Game session management |
| api/profile.php | Player profiles, preferences, and magic purchases |
| api/leaderboard.php | Database-backed rankings |
| config/db.php | Secure database connection |
| database/schema.sql | Relational database schema |

## Database Integration
The application successfully connects to the MariaDB database installed on the GSU Codd server.

The database contains seven tables:

- users
- profiles
- preferences
- puzzles
- game_sessions
- rewards
- analytics

Database credentials are stored outside the public website directory and are not included in the GitHub repository.

The backend uses PDO, prepared SQL statements, password hashing, session authentication, CSRF protection, input validation, and transactions.

## Testing and Verification

| Test | Observed Result |
|---|---|
| Puzzle completion | Passed |
| Achievement unlocking | Passed |
| Story progression | Passed |
| Adaptive difficulty in guest mode | Passed |
| Abandoned game exclusion | Passed |
| MySQL connection | Passed |
| Account registration | Passed |
| Login authentication | Passed |
| Completed game persistence | Passed |
| Abandoned game persistence | Passed |
| Progress after page refresh | Passed |
| Database leaderboard | Passed |
| Saved preferences | Passed |
| Magic point redemption | Passed |
| Invalid API action | HTTP 400 — correctly rejected |
| Completed record after invalid request | Original record preserved |

## Adaptive Difficulty Evidence
During frontend testing, three Easy 3x3 puzzles were completed in 5 moves each, with completion times of 10, 27, and 34 seconds.

The application displayed:
- Completed games: 3
- Average moves: 5
- Average time: 24 seconds
- Skill level: Skilled Elf
- Recommended difficulty: Normal

Abandoning a fourth puzzle did not change the skill level or recommended difficulty.

## Database Testing Evidence
A registered test account successfully completed a 3x3 Easy puzzle in five moves and seven seconds.

The completed session was saved in MySQL, retrieved after refreshing the application, and displayed in the database-backed leaderboard.

An unsupported API action returned HTTP 400 Bad Request. The original completed record retained its move count and completion time.

## Deployment Instructions
1. Obtain the source code from Git