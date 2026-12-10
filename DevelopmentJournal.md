# Development Journal

## Project Information
**Project:** Santa's Christmas Workshop  
**Developer:** Cornelius Moore  
**Course:** CSC 4370 Web Programming  
**Semester:** Fall 2026

## Phase 1 – Project Planning
- Selected a Christmas theme for the sliding puzzle game.
- Planned the user interface and gameplay mechanics.
- Identified the shared requirements and undergraduate features.
- Organized the project into separate HTML, CSS, JavaScript, PHP, and SQL files.

## Phase 2 – Frontend Development
- Created the main game interface using HTML and CSS.
- Added three Christmas-themed puzzle images.
- Implemented five selectable board sizes.
- Developed responsive layouts and Christmas-themed styling.
- Added game controls, a timer, and a move counter.

## Phase 3 – Game Mechanics
- Implemented legal tile movement and solvable puzzle generation.
- Added difficulty-based shuffling.
- Developed hints, image previews, and puzzle completion detection.
- Implemented adaptive difficulty using the three most recent completed games.
- Added player performance analytics.

## Phase 4 – Undergraduate Features
- Implemented dynamic Christmas visuals and nighttime styling.
- Created an achievement system with unlockable Christmas gifts.
- Developed a magic points system for earning and purchasing additional hints.
- Added Christmas story chapters that unlock through gameplay.
- Implemented music, sound effects, and victory animations.

## Phase 5 – Backend Development
- Created the MySQL database schema.
- Developed PHP authentication endpoints.
- Implemented backend logic for game sessions, profiles, preferences, rewards, and leaderboard information.
- Added prepared SQL statements, password hashing, input validation, and transaction handling.

## Phase 6 – Deployment and Testing
**Date:** December 10, 2026

- Uploaded project files to the Codd server using SCP.
- Connected through FileZilla to verify the uploaded files.
- Successfully opened the deployed website.
- Completed three Easy 3x3 puzzles.
- Unlocked Santa's First Gift and the Magical Elf Badge.
- Verified adaptive difficulty changed to Normal.
- Verified the skill level changed to Skilled Elf.
- Abandoned a fourth puzzle and confirmed that it did not affect the recommended difficulty.
- Captured gameplay and analytics screenshots.

## Testing Log

| Test | Result |
|---|---|
| Puzzle completion | Passed |
| Achievement unlocking | Passed |
| Adaptive difficulty | Passed |
| Player analytics | Passed |
| Abandoned game tracking | Passed |
| Codd website deployment | Passed |
| Magic Shop purchases | Pending verification |
| MySQL connectivity | Pending |
| Persistent player profiles | Pending |
| Database-backed leaderboard | Pending |

## Challenges Encountered
- MySQL authentication returned an access denied error.
- Database credentials require verification before database-backed features can be tested.
- A JavaScript filename inconsistency was identified during deployment.
- Guest-mode functionality was tested independently of the database.

## AI Assistance Disclosure
ChatGPT was used to assist with project planning, code generation, debugging, implementation guidance, documentation, and testing procedures. I configured the project environment, deployed the project to Codd, interacted with the application, and performed gameplay testing.

## Remaining Tasks
- Verify MySQL credentials and database connectivity.
- Execute and test the database schema.
- Test registration and login.
- Verify persistent player data.
- Test remaining gameplay features.
- Complete GitHub publication.
- Record the final demonstration video.
- Prepare the final submission.