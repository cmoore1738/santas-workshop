# Development Journal

## Project Information
**Project:** Santa's Christmas Workshop  
**Developer:** Cornelius Moore  
**Course:** CSC 4370 Web Programming  
**Semester:** Fall 2026  
**Track:** Undergraduate  
**Version:** Version 1 — Adaptive Play

## Phase 1 — Planning
- Selected Santa's Workshop as the project version.
- Identified the required gameplay and undergraduate features.
- Planned the application architecture and database structure.
- Organized development into frontend, gameplay, backend, and testing phases.

## Phase 2 — Frontend Development
- Created the main interface using HTML and CSS.
- Added three Christmas-themed image modes.
- Implemented five selectable puzzle board sizes.
- Created responsive layouts and day/night styling.
- Added game controls, timers, and move counters.

## Phase 3 — Gameplay Development
- Implemented legal tile movement and solvable puzzle shuffling.
- Added difficulty-based shuffle intensity.
- Developed hints, previews, and completion detection.
- Implemented adaptive difficulty using the last three completed games.
- Added player analytics, music, and sound effects.

## Phase 4 — Undergraduate Features
- U1: Dynamic festive visual themes.
- U2: Christmas gift and achievement system.
- U3: Earnable magic points and additional hints.
- U4: Christmas story progression.

## Phase 5 — Database and API Development
- Created seven relational database tables.
- Developed PHP registration and authentication.
- Implemented game session management.
- Added persistent player profiles and preferences.
- Implemented database-backed leaderboard retrieval.
- Used prepared statements, password hashing, CSRF protection, validation, and transactions.

## Phase 6 — Deployment and Debugging
**Date:** December 10, 2026

### Issue 1 — JavaScript Filename
A filename inconsistency existed between reward.js and rewards.js. The deployed filename was corrected to match the HTML script reference.

### Issue 2 — MySQL Authentication
Initial database connection attempts returned Error 1045: Access Denied.

The correct course-assigned credentials were identified, and the database connection was established successfully.

### Issue 3 — PHP Database Configuration
PHP initially failed to connect because the private configuration file still contained a password placeholder.

The configuration was corrected, and a PHP command-line connection test succeeded.

Database credentials were stored outside public_html with restricted permissions.

### Issue 4 — Gameplay Persistence
Initial gameplay testing showed that completed games disappeared after refreshing.

The profile API revealed that the player was not authenticated during the original test.

After logging in successfully, game sessions were created and stored in MySQL. Completed gameplay remained available after refreshing the website.

### Issue 5 — GitHub Publication
Initial repository publication returned an HTTP 500 error.

Publication was retried successfully, and the source code, documentation, and screenshots were uploaded to GitHub.

## Phase 7 — Testing Results

| Test | Result |
|---|---|
| Puzzle completion | Passed |
| Achievement unlocking | Passed |
| Christmas story progression | Passed |
| Adaptive difficulty in guest mode | Passed |
| Abandoned game exclusion | Passed |
| MySQL connection | Passed |
| Account registration | Passed |
| Login authentication | Passed |
| Completed game persistence | Passed |
| Abandoned game persistence | Passed |
| Progress after refreshing | Passed |
| Database leaderboard | Passed |
| Saved preferences | Passed |
| Magic point redemption | Passed |
| Invalid API request | HTTP 400 |
| Completed record integrity | Passed |

## Adaptive Difficulty Measurements

| Game | Board | Moves | Time |
|---|---|---|---|
| 1 | 3x3 Easy | 5 | 10 seconds |
| 2 | 3x3 Easy | 5 | 27 seconds |
| 3 | 3x3 Easy | 5 | 34 seconds |

Observed results:
- Average moves: 5
- Average time: 24 seconds
- Skill level: Skilled Elf
- Recommended difficulty: Normal

Abandoning a fourth game did not change the skill level or difficulty recommendation.

These measurements were collected during guest-mode testing.

## Database Verification
A registered test player completed a 3x3 Easy puzzle in five moves and seven seconds.

The completed record was successfully retrieved through the game sessions API, player analytics, and leaderboard.

The player's progress remained available after refreshing the application.

## API Validation Test
An unsupported action named invalid_test was submitted to the game sessions API.

Expected result:
- Reject the unsupported action.
- Preserve the previously completed game record.

Observed result:
- HTTP 400 Bad Request.
- The completed record retained five moves and seven seconds.

## Undergraduate Feature Verification
- Achievement gifts unlocked after reaching completion milestones.
- Christmas story progression unlocked Chapter 2 after the first saved completion.
- Two magic points were successfully exchanged for one additional hint.
- Visual theme controls were implemented.

## Architecture Trade-Off
Legal-move shuffling was selected instead of unrestricted random tile arrangement.

This approach preserves solvability but may produce similar configurations when using shallow shuffle sequences.

## Known Limitations and Refactor Plan
Interrupted gameplay sessions may remain marked as active after refreshing or closing the browser.

Proposed improvements:
1. Introduce session expiration rules.
2. Detect interrupted sessions when loading the player profile.
3. Provide session recovery or safely mark expired sessions as abandoned.
4. Verify that interrupted sessions never affect completed-game analytics.
5. Add regression tests for refresh and logout behavior.

## AI Assistance Disclosure
ChatGPT assisted with project planning, code generation, debugging, documentation, puzzle-solving guidance, and testing procedures.

I configured the development environment, deployed the application, performed gameplay and database testing, verified API responses, and maintained the project files.

## Project Links
Live application: https://codd.cs.gsu.edu/~cmoore134/project3/

GitHub: https://github.com/cmoore1738/santas-workshop

## Final Reflection
This project provided practical experience with frontend development, algorithm design, PHP APIs, relational databases, deployment, debugging, and application testing.

The development process demonstrated the importance of separating temporary browser state from persistent database records and verifying application behavior through actual runtime evidence.