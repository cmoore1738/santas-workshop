
// Santa's Workshop - Adaptive Difficulty System

const completedRuns = [];

let recommendedDifficulty = "normal";

// Record completed games only

function recordCompletedRun(
    boardLength,
    gameMoves,
    gameSeconds,
    gameDifficulty,
    startingDistance,
    assistsUsed
) {

    const run = {
        size: boardLength,
        moves: gameMoves,
        seconds: gameSeconds,
        difficulty: gameDifficulty,
        startingDistance: startingDistance,
        assists: assistsUsed,
        status: "completed",
        completedAt: new Date().toISOString()
    };

    completedRuns.push(run);

    calculateDifficulty();
    updateAnalytics();
}

// Calculate adaptive difficulty

function calculateDifficulty() {

    const recentRuns = completedRuns.slice(-3);

    // Require three completed games

    if (recentRuns.length < 3) {
        recommendedDifficulty = "normal";
        return recommendedDifficulty;
    }

    let totalScore = 0;

    recentRuns.forEach(run => {

        const baseline = Math.max(
            run.startingDistance, 1
        );

        const moveEfficiency =
            baseline / Math.max(run.moves, 1);

        const secondsPerDistance =
            run.seconds / baseline;

        let score = 0;

        if (moveEfficiency >= 0.6) {
            score += 2;
        } else if (moveEfficiency >= 0.3) {
            score += 1;
        }

        if (secondsPerDistance <= 2) {
            score += 2;
        } else if (secondsPerDistance <= 5) {
            score += 1;
        }

        if (run.assists > 0) {
            score = Math.max(0, score - 1);
        }

        totalScore += score;
    });

    const averageScore =
        totalScore / recentRuns.length;

    if (averageScore >= 3) {

        recommendedDifficulty = "hard";

    } else if (averageScore >= 1.5) {

        recommendedDifficulty = "normal";

    } else {

        recommendedDifficulty = "easy";

    }

    return recommendedDifficulty;
}

// Apply recommended difficulty

function applyAdaptiveDifficulty() {

    if (completedRuns.length >= 3) {

        document.getElementById("difficulty").value =
            recommendedDifficulty;

    }

}

// Calculate player skill level

function getSkillLevel() {

    if (completedRuns.length < 3) {
        return "Beginner";
    }

    switch (recommendedDifficulty) {

        case "hard":
            return "Master Elf";

        case "normal":
            return "Skilled Elf";

        case "easy":
            return "Elf Apprentice";

        default:
            return "Beginner";
    }

}

// Update player analytics

function updateAnalytics() {

    const totalGames = completedRuns.length;

    let averageMoves = 0;
    let averageTime = 0;

    if (totalGames > 0) {

        averageMoves = Math.round(

            completedRuns.reduce(
                (total, run) => total + run.moves,
                0
            ) / totalGames

        );

        averageTime = Math.round(

            completedRuns.reduce(
                (total, run) => total + run.seconds,
                0
            ) / totalGames

        );

    }

    const analytics = {

        completedGames: totalGames,
        avgMoves: averageMoves,
        avgTime: `${averageTime}s`,
        skillLevel: getSkillLevel(),
        recommendedDifficulty:
            recommendedDifficulty.toUpperCase()

    };

    Object.entries(analytics).forEach(([id, value]) => {

        const element = document.getElementById(id);

        if (element) {
            element.textContent = value;
        }

    });

}

// Display recent completed games

function getRecentRuns() {

    return completedRuns.slice(-3).map(
        run => ({ ...run })
    );

}
