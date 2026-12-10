
// Santa's Christmas Workshop
// Rewards and Story System

let magicPoints = 0;

const unlockedRewards = new Set();

const giftRewards = [
    {
        id: "first",
        name: "🎁 Santa's First Gift",
        description: "Complete your first puzzle.",
        requirement: 1
    },
    {
        id: "elf",
        name: "🧝 Magical Elf Badge",
        description: "Complete three puzzles.",
        requirement: 3
    },
    {
        id: "snowflake",
        name: "❄️ Golden Snowflake",
        description: "Complete five puzzles.",
        requirement: 5
    },
    {
        id: "master",
        name: "🏆 Christmas Champion",
        description: "Complete ten puzzles.",
        requirement: 10
    }
];

const storyChapters = [
    {
        title: "Chapter 1: The Christmas Emergency",
        text: "Santa needs your help organizing the workshop before Christmas Eve."
    },
    {
        title: "Chapter 2: The Missing Presents",
        text: "You restored the workshop! Help Santa find the missing presents."
    },
    {
        title: "Chapter 3: The North Pole Adventure",
        text: "The elves discovered a magical path through the snowy North Pole."
    },
    {
        title: "Chapter 4: Preparing the Sleigh",
        text: "Christmas Eve is approaching. Prepare Santa's sleigh for its journey."
    },
    {
        title: "Chapter 5: Christmas Is Saved!",
        text: "Congratulations! You helped Santa deliver presents around the world."
    }
];

// Local rewards for guest gameplay

function processRewards() {

    const totalGames = completedRuns.length;

    magicPoints += 2;

    giftRewards.forEach(reward => {

        if (totalGames >= reward.requirement) {

            unlockedRewards.add(reward.id);

        }

    });

    renderRewards();
    updateStory();
    updateMagicDisplay();

}

// Display gifts

function renderRewards() {

    const rewardList =
        document.getElementById("rewardList");

    rewardList.innerHTML = "";

    giftRewards.forEach(reward => {

        const unlocked =
            unlockedRewards.has(reward.id);

        const card = document.createElement("div");

        card.className = unlocked
            ? "reward-card unlocked"
            : "reward-card locked";

        const title = document.createElement("h3");

        title.textContent = unlocked
            ? reward.name
            : "🔒 " + reward.name;

        const description = document.createElement("p");

        description.textContent = reward.description;

        const status = document.createElement("p");

        status.textContent = unlocked
            ? "Unlocked!"
            : "Not unlocked yet";

        card.appendChild(title);
        card.appendChild(description);
        card.appendChild(status);

        rewardList.appendChild(card);

    });

}

// Christmas story progression

function updateStory() {

    const totalGames = completedRuns.length;

    let chapter = 0;

    if (totalGames >= 10) {

        chapter = 4;

    } else if (totalGames >= 5) {

        chapter = 3;

    } else if (totalGames >= 3) {

        chapter = 2;

    } else if (totalGames >= 1) {

        chapter = 1;

    }

    const storyText =
        document.getElementById("storyText");

    storyText.innerHTML = "";

    const title = document.createElement("h3");

    title.textContent = storyChapters[chapter].title;

    const description = document.createElement("p");

    description.textContent = storyChapters[chapter].text;

    storyText.appendChild(title);
    storyText.appendChild(description);

}

// Display magic points

function updateMagicDisplay() {

    document.getElementById("magicPoints")
        .textContent = magicPoints;

}

// Restore hint

async function buyMagicHint() {

    if (busy || !playing || previewing) {

        message.textContent =
            "Start a puzzle before using magic points.";

        return;

    }

    if (magicPoints < 2) {

        message.textContent =
            "You need 2 magic points to restore a hint.";

        return;

    }

    const maxHints = {
        easy: 5,
        normal: 3,
        hard: 1
    };

    if (hints >= maxHints[activeDifficulty]) {

        message.textContent =
            "Your hints are already full.";

        return;

    }

    setBusy(true);

    try {

        if (authenticated) {

            if (!serverSessionId) {

                throw new Error(
                    "Saved magic points require an active server game."
                );

            }

            const result = await purchaseServerHint(
                serverSessionId
            );

            magicPoints = Number(result.magic_points);

            hints += Number(result.hints_awarded);

        } else {

            magicPoints -= 2;

            hints++;

        }

        updateStats();
        updateMagicDisplay();

        message.textContent =
            "✨ Holiday magic restored one hint!";

    } catch (error) {

        message.textContent = error.message;

    } finally {

        setBusy(false);

    }

}

// Automatic festive theme

function applyTimeBasedTheme() {

    const hour = new Date().getHours();

    const isNight = hour >= 18 || hour < 6;

    document.body.classList.toggle("dark", isNight);

}

// Victory celebration

function celebrateVictory() {

    const reducedMotion = window.matchMedia(
        "(prefers-reduced-motion: reduce)"
    ).matches;

    if (reducedMotion) return;

    const celebration = document.createElement("div");

    celebration.className = "celebration";

    celebration.setAttribute("aria-hidden", "true");

    const symbols = [
        "❄️", "🎁", "⭐", "🎄", "✨"
    ];

    for (let i = 0; i < 30; i++) {

        const particle = document.createElement("span");

        particle.className = "celebration-particle";

        particle.textContent =
            symbols[Math.floor(Math.random() * symbols.length)];

        particle.style.left =
            Math.random() * 100 + "%";

        particle.style.animationDelay =
            Math.random() * 0.8 + "s";

        celebration.appendChild(particle);

    }

    document.body.appendChild(celebration);

    setTimeout(() => {

        celebration.remove();

    }, 3500);

}

// Initialize rewards

function initializeRewards() {

    renderRewards();
    updateStory();
    updateMagicDisplay();
    applyTimeBasedTheme();

    document.getElementById("magicPowerBtn")
        .addEventListener("click", buyMagicHint);

}

initializeRewards();
