
// Santa's Christmas Workshop
// Main Game and Server Integration

const puzzleBoard = document.getElementById("puzzleBoard");
const boardSize = document.getElementById("boardSize");
const difficulty = document.getElementById("difficulty");
const themeSelect = document.getElementById("theme");

const timerDisplay = document.getElementById("timer");
const movesDisplay = document.getElementById("moves");
const hintsDisplay = document.getElementById("hints");
const previewsDisplay = document.getElementById("previews");
const message = document.getElementById("message");

const themeImages = {
    workshop: "images/workshop.jpg",
    village: "images/village.jpg",
    christmas: "images/christmas.jpg"
};

const difficultySettings = {
    easy: { slides: 5, hints: 5, previews: 3 },
    normal: { slides: 40, hints: 3, previews: 2 },
    hard: { slides: 100, hints: 1, previews: 1 }
};

// Game state

let size = 4;
let board = [];
let moves = 0;
let seconds = 0;
let hints = 3;
let previews = 2;

let timer = null;
let startedAt = null;

let playing = false;
let previewing = false;
let busy = false;

let previewTimeout = null;
let hintTimeout = null;

let startingDistance = 0;
let assistsUsed = 0;
let activeDifficulty = "normal";
let abandonedGames = 0;

let initialBoard = [];
let shuffleHistory = [];
let moveHistory = [];

let serverSessionId = null;
let colorMode = "auto";

const visitScores = [];

// Prevent overlapping game operations

function setBusy(value) {

    busy = value;

    [
        "shuffleBtn",
        "resetBtn",
        "hintBtn",
        "previewBtn",
        "magicPowerBtn",
        "saveNameBtn",
        "savePreferencesBtn",
        "logoutBtn"
    ].forEach(id => {

        document.getElementById(id).disabled = value;

    });

    boardSize.disabled = value || playing;
    difficulty.disabled = value || playing;
    themeSelect.disabled = value || playing;

}

// Create solved board

function createSolvedBoard() {

    return Array.from(
        { length: size * size },
        (_, i) => (i + 1) % (size * size)
    );

}

// Find legal moves

function getMovableTiles(state = board) {

    const empty = state.indexOf(0);
    const row = Math.floor(empty / size);
    const col = empty % size;

    const neighbors = [];

    if (row > 0) neighbors.push(empty - size);

    if (row < size - 1) neighbors.push(empty + size);

    if (col > 0) neighbors.push(empty - 1);

    if (col < size - 1) neighbors.push(empty + 1);

    return neighbors;

}

// Render puzzle

function renderBoard(state = board) {

    puzzleBoard.innerHTML = "";

    puzzleBoard.style.gridTemplateColumns =
        `repeat(${size}, minmax(0, 1fr))`;

    puzzleBoard.style.gridTemplateRows =
        `repeat(${size}, minmax(0, 1fr))`;

    const movable = getMovableTiles(state);
    const image = themeImages[themeSelect.value];

    state.forEach((value, index) => {

        const tile = document.createElement("button");

        tile.type = "button";
        tile.className = "tile";

        if (value === 0) {

            tile.classList.add("empty");
            tile.disabled = true;
            tile.setAttribute("aria-label", "Empty space");

        } else {

            const row = Math.floor((value - 1) / size);
            const col = (value - 1) % size;

            tile.style.backgroundImage = `url("${image}")`;

            tile.style.backgroundSize =
                `${size * 100}% ${size * 100}%`;

            tile.style.backgroundPosition =
                `${col * 100 / (size - 1)}% ${row * 100 / (size - 1)}%`;

            const number = document.createElement("span");

            number.className = "tile-number";
            number.textContent = value;

            tile.appendChild(number);

            tile.setAttribute("aria-label", `Tile ${value}`);

            if (movable.includes(index) && playing && !previewing) {

                tile.classList.add("movable");

                tile.setAttribute(
                    "aria-label",
                    `Tile ${value}, movable`
                );

            }

            tile.addEventListener("click", () => moveTile(index));

        }

        puzzleBoard.appendChild(tile);

    });

}

// Update statistics

function updateStats() {

    timerDisplay.textContent = seconds;
    movesDisplay.textContent = moves;
    hintsDisplay.textContent = hints;
    previewsDisplay.textContent = previews;

}

// Timer

function startTimer() {

    if (timer !== null) return;

    startedAt = Date.now() - seconds * 1000;

    timer = setInterval(() => {

        seconds = Math.floor(
            (Date.now() - startedAt) / 1000
        );

        updateStats();

    }, 250);

}

function stopTimer() {

    if (timer !== null) {

        seconds = Math.floor(
            (Date.now() - startedAt) / 1000
        );

    }

    clearInterval(timer);

    timer = null;
    startedAt = null;

}

// Solved state

function isSolved(state = board) {

    return state.every((value, index) =>
        value === (index + 1) % (size * size)
    );

}

// Swap tiles

function swapTiles(state, first, second) {

    [state[first], state[second]] =
        [state[second], state[first]];

}

// Move tile

function moveTile(index) {

    if (busy || !playing || previewing) return;

    if (!getMovableTiles().includes(index)) {

        message.textContent =
            "Only adjacent tiles can move.";

        return;

    }

    const empty = board.indexOf(0);
    const movedValue = board[index];

    swapTiles(board, index, empty);

    moves++;

    moveHistory.push(movedValue);

    if (typeof playMoveSound === "function") {
        playMoveSound();
    }

    renderBoard();
    updateStats();

    const movedTile = puzzleBoard.children[empty];

    const x = index % size - empty % size;

    const y =
        Math.floor(index / size) -
        Math.floor(empty / size);

    movedTile.style.setProperty("--slide-x", `${x * 100}%`);
    movedTile.style.setProperty("--slide-y", `${y * 100}%`);

    movedTile.classList.add("slide-in");

    movedTile.focus();

    if (isSolved()) {

        finishGame();

    } else {

        message.textContent = "Keep going!";

    }

}

// Manhattan distance

function manhattanDistance(state) {

    let distance = 0;

    state.forEach((value, index) => {

        if (value === 0) return;

        const row = Math.floor(index / size);
        const col = index % size;

        const targetRow = Math.floor((value - 1) / size);
        const targetCol = (value - 1) % size;

        distance += Math.abs(row - targetRow);
        distance += Math.abs(col - targetCol);

    });

    return distance;

}

// Strategic row and column shuffling

function strategicShuffle(totalSlides) {

    let remaining = totalSlides;
    let previousEmpty = -1;

    shuffleHistory = [];

    while (remaining > 0) {

        const empty = board.indexOf(0);

        const options = getMovableTiles().filter(
            index => index !== previousEmpty
        );

        const next = options[
            Math.floor(Math.random() * options.length)
        ];

        const direction = next - empty;

        const distance = Math.min(
            remaining,
            1 + Math.floor(Math.random() * (size - 1))
        );

        for (let step = 0; step < distance; step++) {

            const currentEmpty = board.indexOf(0);

            const target = currentEmpty + direction;

            if (!getMovableTiles().includes(target)) {
                break;
            }

            shuffleHistory.push(board[target]);

            swapTiles(board, currentEmpty, target);

            previousEmpty = currentEmpty;

            remaining--;

            if (remaining <= 0) break;

        }

    }

}

// Abandon active game

async function abandonCurrentRun() {

    if (!playing) return;

    stopTimer();

    playing = false;

    const sessionId = serverSessionId;

    serverSessionId = null;

    if (sessionId) {

        const result = await closeServerSession(
            sessionId,
            "abandon",
            moves,
            seconds,
            assistsUsed,
            moveHistory
        );

        if (result) {

            abandonedGames++;

        } else {

            showServerStatus(
                "Abandonment could not be confirmed by the server."
            );

        }

    } else if (!authenticated) {

        abandonedGames++;

    }

    document.getElementById("abandonedGames")
        .textContent = abandonedGames;

}

// Shuffle board

async function shuffleBoard() {

    if (busy) return;

    setBusy(true);

    try {

        clearTimeout(previewTimeout);
        clearTimeout(hintTimeout);

        await abandonCurrentRun();

        stopTimer();

        applyAdaptiveDifficulty();

        size = Number(boardSize.value);
        activeDifficulty = difficulty.value;

        board = createSolvedBoard();

        moves = 0;
        seconds = 0;
        assistsUsed = 0;

        moveHistory = [];
        previewing = false;

        const settings =
            difficultySettings[activeDifficulty];

        hints = settings.hints;
        previews = settings.previews;

        strategicShuffle(
            settings.slides * Math.ceil(size / 4)
        );

        if (isSolved()) {

            const target = getMovableTiles()[0];

            shuffleHistory.push(board[target]);

            swapTiles(board, board.indexOf(0), target);

        }

        initialBoard = [...board];

        startingDistance = manhattanDistance(board);

        serverSessionId = await startServerSession(
            size,
            themeSelect.value,
            activeDifficulty,
            initialBoard,
            shuffleHistory
        );

        if (serverSessionId) {

            showServerStatus(
                "Connected to MySQL. Game session created."
            );

        } else {

            showServerStatus(
                "Visit-only game. This run will not be saved to MySQL."
            );

        }

        playing = true;

        renderBoard();
        updateStats();

        message.textContent =
            `Puzzle shuffled! Difficulty: ${activeDifficulty.toUpperCase()}`;

        startTimer();

    } finally {

        setBusy(false);

    }

}

// Reset game state

function clearGame() {

    clearTimeout(previewTimeout);
    clearTimeout(hintTimeout);

    stopTimer();

    size = Number(boardSize.value);
    activeDifficulty = difficulty.value;

    board = createSolvedBoard();

    moves = 0;
    seconds = 0;

    hints = difficultySettings[activeDifficulty].hints;
    previews = difficultySettings[activeDifficulty].previews;

    assistsUsed = 0;
    startingDistance = 0;

    initialBoard = [];
    shuffleHistory = [];
    moveHistory = [];

    playing = false;
    previewing = false;
    serverSessionId = null;

    message.textContent = "Click Shuffle to begin!";

    renderBoard();
    updateStats();

}

// Reset button

async function resetGame() {

    if (busy) return;

    setBusy(true);

    try {

        await abandonCurrentRun();

        clearGame();

    } finally {

        setBusy(false);

    }

}

// Magic hint

function showHint() {

    if (busy || !playing || previewing) return;

    if (hints <= 0) {

        message.textContent = "No magic hints remaining!";

        return;

    }

    clearTimeout(hintTimeout);

    document.querySelectorAll(".hint").forEach(tile => {
        tile.classList.remove("hint");
    });

    const empty = board.indexOf(0);

    let bestTile = -1;
    let bestDistance = Infinity;

    getMovableTiles().forEach(index => {

        const testBoard = [...board];

        swapTiles(testBoard, index, empty);

        const distance = manhattanDistance(testBoard);

        if (distance < bestDistance) {

            bestDistance = distance;
            bestTile = index;

        }

    });

    hints--;
    assistsUsed++;

    puzzleBoard.children[bestTile].classList.add("hint");

    message.textContent =
        "Magic Hint: Try the blue highlighted tile!";

    updateStats();

    hintTimeout = setTimeout(() => {

        document.querySelectorAll(".hint").forEach(tile => {
            tile.classList.remove("hint");
        });

    }, 3000);

}

// Preview puzzle

function previewPuzzle() {

    if (busy || !playing || previewing) return;

    if (previews <= 0) {

        message.textContent = "No previews remaining!";

        return;

    }

    previews--;
    assistsUsed++;

    previewing = true;

    renderBoard(createSolvedBoard());
    updateStats();

    message.textContent =
        "Previewing solved puzzle for 3 seconds...";

    previewTimeout = setTimeout(() => {

        previewing = false;

        renderBoard();

        message.textContent =
            `Preview ended. ${previews} previews remaining.`;

    }, 3000);

}

// Render recent games

function renderRecentRuns() {

    const tableBody =
        document.getElementById("recentRunsBody");

    tableBody.innerHTML = "";

    const recent = getRecentRuns().reverse();

    if (recent.length === 0) {

        const cell = tableBody.insertRow().insertCell();

        cell.colSpan = 5;
        cell.textContent = "No completed games yet.";

        return;

    }

    recent.forEach(run => {

        const row = tableBody.insertRow();

        [
            `${run.size} × ${run.size}`,
            run.difficulty.toUpperCase(),
            run.moves,
            `${run.seconds}s`,
            run.assists
        ].forEach(value => {

            row.insertCell().textContent = value;

        });

    });

}

// Retrieve saved player progress

async function refreshPlayerProgress() {

    const result = await apiRequest("profile.php");

    const history = await loadGameHistory();

    currentPlayer = result.profile;
    csrfToken = result.csrf_token;

    completedRuns.length = 0;

    history
        .filter(run => run.status === "completed")
        .sort((a, b) =>
            String(a.ended_at).localeCompare(String(b.ended_at)) ||
            Number(a.id) - Number(b.id)
        )
        .forEach(run => {

            completedRuns.push({
                size: Number(run.board_size),
                moves: Number(run.moves),
                seconds: Number(run.time_seconds),
                difficulty: run.difficulty,
                startingDistance: Number(run.starting_distance),
                assists: Number(run.assists_used),
                status: "completed"
            });

        });

    recommendedDifficulty =
        result.profile.recommended_difficulty;

    abandonedGames =
        Number(result.analytics.abandoned_games);

    document.getElementById("abandonedGames")
        .textContent = abandonedGames;

    magicPoints = Number(result.profile.magic_points);

    unlockedRewards.clear();

    result.rewards.forEach(reward => {

        unlockedRewards.add(reward.reward_key);

    });

    document.getElementById("playerName")
        .textContent = result.profile.display_name;

    updateAnalytics();
    renderRecentRuns();
    renderRewards();
    updateStory();
    updateMagicDisplay();

    return result;

}

// Finish game

async function finishGame() {

    if (busy || !playing || !isSolved()) return;

    setBusy(true);

    stopTimer();

    playing = false;

    const sessionId = serverSessionId;

    serverSessionId = null;

    let saved = false;

    try {

        if (sessionId) {

            const result = await closeServerSession(
                sessionId,
                "finish",
                moves,
                seconds,
                assistsUsed,
                moveHistory
            );

            saved = Boolean(result);

            if (saved) {

                showServerStatus(
                    "Game successfully saved to MySQL."
                );

                try {

                    await refreshPlayerProgress();

                } catch (error) {

                    showServerStatus(
                        "Game saved, but progress refresh failed. Reload the page."
                    );

                }

            }

        }

        if (!saved) {

            visitScores.push({
                player: "Visit-only player",
                size,
                difficulty: activeDifficulty,
                moves,
                seconds
            });

            if (!authenticated) {

                recordCompletedRun(
                    size,
                    moves,
                    seconds,
                    activeDifficulty,
                    startingDistance,
                    assistsUsed
                );

                processRewards();

            }

            showServerStatus(
                "Server save not confirmed. Result kept for this visit only."
            );

        }

        renderRecentRuns();
        renderBoard();
        updateStats();

        playVictorySound();
        celebrateVictory();

        message.textContent =
            `🎉 Puzzle solved in ${moves} moves and ${seconds} seconds! ` +
            (saved ? "Progress saved." : "Visit-only result.");

        await refreshLeaderboard();

    } finally {

        setBusy(false);

    }

}

// Refresh leaderboard

async function refreshLeaderboard() {

    await loadLeaderboard(
        Number(boardSize.value),
        difficulty.value,
        themeSelect.value
    );

    if (visitScores.length > 0) {

        const tableBody =
            document.getElementById("leaderboardBody");

        const selectedSize = Number(boardSize.value);

        visitScores
            .filter(score => score.size === selectedSize)
            .sort((a, b) => a.moves - b.moves || a.seconds - b.seconds)
            .forEach(score => {

                const row = tableBody.insertRow();

                [
                    score.player,
                    score.difficulty.toUpperCase(),
                    score.moves,
                    `${score.seconds}s`
                ].forEach(value => {

                    row.insertCell().textContent = value;

                });

            });

    }

}

// Day/night theme

function toggleTheme() {

    document.body.classList.toggle("dark");

    colorMode = document.body.classList.contains("dark")
        ? "night"
        : "day";

}

// Save preferences

async function savePreferences() {

    if (!authenticated || busy) return;

    try {

        await savePlayerPreferences(
            themeSelect.value,
            Number(boardSize.value),
            colorMode,
            musicPlaying,
            window.matchMedia(
                "(prefers-reduced-motion: reduce)"
            ).matches
        );

        showServerStatus("Preferences saved.");

    } catch (error) {

        showServerStatus(error.message);

    }

}

// Save display name

async function saveDisplayName() {

    if (!authenticated || busy) return;

    const name = document.getElementById("displayName")
        .value.trim();

    try {

        await updatePlayerName(name);

        document.getElementById("playerName")
            .textContent = name;

        showServerStatus("Display name saved.");

        await refreshLeaderboard();

    } catch (error) {

        showServerStatus(error.message);

    }

}

// Initialize account and database

async function initializeApplication() {

    setBusy(true);

    try {

        const result = await loadPlayerProfile();

        if (result) {

            document.getElementById("guestAccount")
                .hidden = true;

            document.getElementById("playerAccount")
                .hidden = false;

            document.getElementById("logoutToken")
                .value = csrfToken;

            document.getElementById("displayName")
                .value = result.profile.display_name;

            const preferences = result.preferences;

            if (preferences) {

                boardSize.value = preferences.board_size;
                themeSelect.value = preferences.theme;

                colorMode = preferences.color_mode;

                if (colorMode === "auto") {

                    applyTimeBasedTheme();

                } else {

                    document.body.classList.toggle(
                        "dark",
                        colorMode === "night"
                    );

                }

            }

            await refreshPlayerProgress();

            difficulty.value = recommendedDifficulty;

            showServerStatus(
                "Logged in. Saved player progress loaded."
            );

        } else {

            showServerStatus(
                "Guest mode or server unavailable. Progress is visit-only."
            );

        }

    } catch (error) {

        showServerStatus(
            "Saved progress could not be loaded."
        );

    } finally {

        clearGame();

        updateAnalytics();
        renderRecentRuns();

        await refreshLeaderboard();

        setBusy(false);

    }

}

// Event listeners

document.getElementById("shuffleBtn")
    .addEventListener("click", shuffleBoard);

document.getElementById("resetBtn")
    .addEventListener("click", resetGame);

document.getElementById("hintBtn")
    .addEventListener("click", showHint);

document.getElementById("previewBtn")
    .addEventListener("click", previewPuzzle);

document.getElementById("themeBtn")
    .addEventListener("click", toggleTheme);

document.getElementById("refreshLeaderboardBtn")
    .addEventListener("click", refreshLeaderboard);

document.getElementById("saveNameBtn")
    .addEventListener("click", saveDisplayName);

document.getElementById("savePreferencesBtn")
    .addEventListener("click", savePreferences);

boardSize.addEventListener("change", () => {

    clearGame();
    refreshLeaderboard();

});

difficulty.addEventListener("change", () => {

    clearGame();
    refreshLeaderboard();

});

themeSelect.addEventListener("change", () => {

    renderBoard();
    refreshLeaderboard();

});

// Wait for all JavaScript files to load

document.addEventListener(
    "DOMContentLoaded",
    initializeApplication
);
