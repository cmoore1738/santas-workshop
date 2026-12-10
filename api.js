
// Santa's Christmas Workshop
// PHP API Communication

let csrfToken = "";
let authenticated = false;
let currentPlayer = null;

// Send requests to PHP

async function apiRequest(endpoint, method = "GET", data = null) {

    const options = {
        method: method,
        credentials: "same-origin",
        cache: "no-store",
        headers: {
            "Accept": "application/json"
        }
    };

    if (method === "POST") {

        options.headers["Content-Type"] =
            "application/json";

        options.headers["X-CSRF-Token"] =
            csrfToken;

        options.body = JSON.stringify(data);

    }

    const response = await fetch(
        `api/${endpoint}`,
        options
    );

    let result;

    try {

        result = await response.json();

    } catch (error) {

        throw new Error(
            "Server returned an invalid response."
        );

    }

    if (!response.ok || !result.success) {

        throw new Error(
            result.message || "Server request failed."
        );

    }

    return result;
}

// Check authentication and load player profile

async function loadPlayerProfile() {

    try {

        const result = await apiRequest(
            "profile.php"
        );

        authenticated = true;

        csrfToken = result.csrf_token;

        currentPlayer = result.profile;

        return result;

    } catch (error) {

        authenticated = false;

        csrfToken = "";

        currentPlayer = null;

        console.warn(error.message);

        return null;

    }

}

// Start a database game session

async function startServerSession(
    gameSize,
    gameTheme,
    gameDifficulty,
    startingBoard,
    shuffleMoves
) {

    if (!authenticated) return null;

    try {

        const result = await apiRequest(
            "sessions.php",
            "POST",
            {
                action: "start",
                size: gameSize,
                theme: gameTheme,
                difficulty: gameDifficulty,
                board: [...startingBoard],
                shuffle_history: [...shuffleMoves]
            }
        );

        return result.session_id;

    } catch (error) {

        console.error(error.message);

        return null;

    }

}

// Complete or abandon a game session

async function closeServerSession(
    sessionId,
    action,
    gameMoves,
    gameSeconds,
    gameAssists,
    moveHistory
) {

    if (!authenticated || !sessionId) {

        return null;

    }

    if (!["finish", "abandon"].includes(action)) {

        return null;

    }

    try {

        return await apiRequest(
            "sessions.php",
            "POST",
            {
                action: action,
                session_id: sessionId,
                moves: gameMoves,
                seconds: gameSeconds,
                assists: gameAssists,
                move_history: [...moveHistory]
            }
        );

    } catch (error) {

        console.error(error.message);

        return null;

    }

}

// Retrieve saved game history

async function loadGameHistory() {

    if (!authenticated) return [];

    const result = await apiRequest(
        "sessions.php"
    );

    return result.sessions;

}

// Save player preferences

async function savePlayerPreferences(
    selectedTheme,
    selectedSize,
    colorMode,
    musicEnabled,
    reducedMotion
) {

    if (!authenticated) return null;

    return await apiRequest(
        "profile.php",
        "POST",
        {
            action: "update_preferences",
            theme: selectedTheme,
            board_size: selectedSize,
            color_mode: colorMode,
            music_enabled: musicEnabled,
            reduced_motion: reducedMotion
        }
    );

}

// Update display name

async function updatePlayerName(displayName) {

    if (!authenticated) return null;

    return await apiRequest(
        "profile.php",
        "POST",
        {
            action: "update_profile",
            display_name: displayName
        }
    );

}

// Purchase a magic hint through MySQL

async function purchaseServerHint(sessionId) {

    if (!authenticated || !sessionId) {

        throw new Error(
            "An active saved game is required."
        );

    }

    return await apiRequest(
        "profile.php",
        "POST",
        {
            action: "buy_magic_hint",
            session_id: sessionId
        }
    );

}

// Retrieve leaderboard

async function loadLeaderboard(
    selectedSize = 4,
    selectedDifficulty = "all",
    selectedTheme = "all"
) {

    const tableBody =
        document.getElementById("leaderboardBody");

    if (!tableBody) return;

    tableBody.innerHTML = "";

    try {

        const parameters = new URLSearchParams({
            size: selectedSize,
            difficulty: selectedDifficulty,
            theme: selectedTheme
        });

        const result = await apiRequest(
            `leaderboard.php?${parameters.toString()}`
        );

        if (result.scores.length === 0) {

            showLeaderboardMessage(
                "No completed games yet."
            );

            return;

        }

        result.scores.forEach(score => {

            const row = tableBody.insertRow();

            const values = [
                `#${score.rank} ${score.player}`,
                score.difficulty.toUpperCase(),
                score.moves,
                `${score.time_seconds}s`
            ];

            values.forEach(value => {

                const cell = row.insertCell();

                cell.textContent = value;

            });

        });

    } catch (error) {

        showLeaderboardMessage(
            "Server leaderboard unavailable. Progress is visit-only."
        );

    }

}

// Display leaderboard status

function showLeaderboardMessage(text) {

    const tableBody =
        document.getElementById("leaderboardBody");

    if (!tableBody) return;

    tableBody.innerHTML = "";

    const row = tableBody.insertRow();

    const cell = row.insertCell();

    cell.colSpan = 4;

    cell.textContent = text;

}

// Display database connection status

function showServerStatus(text) {

    const status =
        document.getElementById("serverStatus");

    if (status) {

        status.textContent = text;

    }

}
