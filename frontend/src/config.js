// Zeitfenster der Mitfahrbörse. Einmal pro Jahr hier anpassen, wenn die Börse öffnet.
// Das Jahr der Rückfahrt (RETURN_MAX) bestimmt auch den Hinweis auf der Sperrseite:
// angezeigt wird immer das Jahr danach.
export const TOWARDS_MIN = '2026-08-14 12:00';
export const TOWARDS_MAX = '2026-08-15 20:00';
export const RETURN_MIN = '2026-08-15 20:00';
export const RETURN_MAX = '2026-08-16 23:00';

export const REOPEN_YEAR = Number(RETURN_MAX.slice(0, 4)) + 1;
