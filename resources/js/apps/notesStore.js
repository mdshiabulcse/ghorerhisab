const KEY = (userId) => `gh_notes_v1_${userId || 'guest'}`;

export function loadNotes(userId) {
    try {
        const raw = localStorage.getItem(KEY(userId));
        const list = raw ? JSON.parse(raw) : [];
        return Array.isArray(list) ? list : [];
    } catch {
        return [];
    }
}

export function saveNotes(userId, notes) {
    localStorage.setItem(KEY(userId), JSON.stringify(notes));
}

export function upsertNote(userId, note) {
    const list = loadNotes(userId);
    const i = list.findIndex((n) => n.id === note.id);
    if (i === -1) list.unshift(note);
    else list[i] = note;
    saveNotes(userId, list);
    return list;
}

export function removeNote(userId, id) {
    const list = loadNotes(userId).filter((n) => n.id !== id);
    saveNotes(userId, list);
    return list;
}

/** Due reminders that were not yet notified. */
export function dueNotes(userId, now = Date.now()) {
    return loadNotes(userId).filter((n) => n.remind_at && !n.notified && new Date(n.remind_at).getTime() <= now);
}

export function markNotified(userId, ids) {
    const set = new Set(ids);
    const list = loadNotes(userId).map((n) => (set.has(n.id) ? { ...n, notified: true } : n));
    saveNotes(userId, list);
    return list;
}

export async function ensureNotifyPermission() {
    if (!('Notification' in window)) return false;
    if (Notification.permission === 'granted') return true;
    if (Notification.permission === 'denied') return false;
    const result = await Notification.requestPermission();
    return result === 'granted';
}

export function browserNotify(title, body) {
    if (!('Notification' in window) || Notification.permission !== 'granted') return;
    try {
        new Notification(title, { body, icon: '/icons/icon-192.png' });
    } catch {
        //
    }
}
