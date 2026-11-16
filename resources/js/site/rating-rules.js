/**
 * When to ask for a star rating. Pure functions over values read from browser storage, tested in node.
 *
 * A calculator counts as used once it has shown a result after the visitor changed something. The prompt
 * appears after results from THRESHOLD different calculators, at most once every COOLDOWN_DAYS, and never
 * twice in one browser session.
 */
export const THRESHOLD = 3;
export const COOLDOWN_DAYS = 30;
export const MAX_REMEMBERED = 50;
export const USED_KEY = 'solvekit-calculators-used';
export const PROMPTED_KEY = 'solvekit-rating-prompted';
export const SESSION_KEY = 'solvekit-rating-session';

const DAY_MS = 24 * 60 * 60 * 1000;
const PATH = /^\/[A-Za-z0-9/_\-.]{1,250}$/;

/**
 * The remembered calculator paths; anything malformed is dropped.
 */
export function parseUsed(raw) {
    let parsed;

    try {
        parsed = JSON.parse(raw ?? '[]');
    } catch {
        return [];
    }

    return Array.isArray(parsed) ? [...new Set(parsed.filter((path) => typeof path === 'string' && PATH.test(path)))].slice(-MAX_REMEMBERED) : [];
}

/**
 * The list with this calculator added (most recent last), capped at MAX_REMEMBERED.
 */
export function addUsed(used, path) {
    if (!PATH.test(path)) {
        return used;
    }

    return [...used.filter((existing) => existing !== path), path].slice(-MAX_REMEMBERED);
}

/**
 * Whether to show the prompt now.
 */
export function shouldPrompt({ used, promptedAt, now, promptedThisSession = false }) {
    if (promptedThisSession || used.length < THRESHOLD) {
        return false;
    }

    const last = Number(promptedAt);

    return !(Number.isFinite(last) && last > 0 && now - last < COOLDOWN_DAYS * DAY_MS);
}
