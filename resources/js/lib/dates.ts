// Dates travel as Y-m-d strings. These helpers treat them as UTC days so no timezone can shift them.

const DAY_MS = 86_400_000;

export function addDays(date: string, days: number): string {
    return new Date(Date.parse(`${date}T00:00:00Z`) + days * DAY_MS).toISOString().slice(0, 10);
}

export function daysBetween(from: string, to: string): number {
    return Math.round((Date.parse(`${to}T00:00:00Z`) - Date.parse(`${from}T00:00:00Z`)) / DAY_MS);
}

/** "Thu 31 Dec" */
export function mid(date: string): string {
    const d = new Date(`${date}T00:00:00Z`);
    const weekday = d.toLocaleDateString('en-GB', { weekday: 'short', timeZone: 'UTC' });
    const month = d.toLocaleDateString('en-GB', { month: 'short', timeZone: 'UTC' });
    return `${weekday} ${d.getUTCDate()} ${month}`;
}

export function plural(count: number, word: string): string {
    return `${count} ${word}${count === 1 ? '' : 's'}`;
}

/** Today's date in the browser's timezone, as Y-m-d. */
export function localToday(): string {
    const now = new Date();
    return new Date(Date.UTC(now.getFullYear(), now.getMonth(), now.getDate())).toISOString().slice(0, 10);
}
