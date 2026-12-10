
// Santa's Workshop - Audio System

let audioContext;
let musicPlaying = false;
let musicInterval = null;
let noteIndex = 0;

const musicButton = document.getElementById("musicBtn");

// Jingle Bells melody (public domain)

const melody = [
    329.63, 329.63, 329.63, 0,
    329.63, 329.63, 329.63, 0,
    329.63, 392.00, 261.63, 293.66,
    329.63, 0, 0, 0,
    349.23, 349.23, 349.23, 349.23,
    349.23, 329.63, 329.63, 329.63,
    329.63, 293.66, 293.66, 329.63,
    293.66, 0, 392.00, 0
];

// Initialize audio after user interaction

function initializeAudio() {
    if (!audioContext) {
        audioContext = new (
            window.AudioContext ||
            window.webkitAudioContext
        )();
    }

    return audioContext.resume();
}

// Generate a musical note

function playNote(frequency, duration, volume = 0.07) {
    if (!audioContext || frequency === 0) return;

    const oscillator = audioContext.createOscillator();
    const gain = audioContext.createGain();

    oscillator.type = "sine";
    oscillator.frequency.value = frequency;

    const now = audioContext.currentTime;

    gain.gain.setValueAtTime(0, now);

    gain.gain.linearRampToValueAtTime(
        volume,
        now + 0.02
    );

    gain.gain.exponentialRampToValueAtTime(
        0.001,
        now + duration
    );

    oscillator.connect(gain);
    gain.connect(audioContext.destination);

    oscillator.start(now);
    oscillator.stop(now + duration);
}

// Background music with dynamic intensity

function playNextNote() {
    if (!musicPlaying) return;

    let speed = 350;
    let volume = 0.07;

    if (playing && seconds >= 30) {
        speed = 280;
        volume = 0.09;
    }

    if (playing && seconds >= 60) {
        speed = 210;
        volume = 0.11;
    }

    playNote(
        melody[noteIndex],
        speed / 1000,
        volume
    );

    noteIndex = (noteIndex + 1) % melody.length;

    musicInterval = setTimeout(playNextNote, speed);
}

// Start or stop music

async function toggleMusic() {
    if (musicPlaying) {
        stopMusic();
        return;
    }

    try {
        await initializeAudio();

        musicPlaying = true;
        noteIndex = 0;

        musicButton.textContent = "🔇 Stop Music";

        playNextNote();
    } catch (error) {
        console.error("Audio unavailable:", error);
    }
}

// Stop background music

function stopMusic() {
    musicPlaying = false;

    clearTimeout(musicInterval);

    musicButton.textContent = "🎵 Start Music";
}

// Tile movement sound

function playMoveSound() {
    if (!musicPlaying) return;

    playNote(523.25, 0.08, 0.04);
}

// Victory celebration sound

function playVictorySound() {
    if (!musicPlaying) return;

    const victoryNotes = [
        523.25,
        659.25,
        783.99,
        1046.50
    ];

    victoryNotes.forEach((note, index) => {
        setTimeout(() => {
            if (musicPlaying) {
                playNote(note, 0.5, 0.12);
            }
        }, index * 180);
    });
}

// Music button listener

musicButton.addEventListener("click", toggleMusic);
