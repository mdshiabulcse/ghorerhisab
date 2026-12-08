import axios from 'axios';
import { addPending, clearPending, getSnapshot, listPending, pendingCount, setSnapshot } from './db';
import { applyPending } from './calc';

export { pendingCount };

let syncing = false;
const listeners = new Set();

export function onOfflineChange(fn) {
    listeners.add(fn);
    return () => listeners.delete(fn);
}

function emit(state) {
    listeners.forEach((fn) => {
        try {
            fn(state);
        } catch {
            //
        }
    });
}

export function isOnline() {
    return typeof navigator === 'undefined' ? true : navigator.onLine !== false;
}

export async function refreshSnapshot() {
    if (!isOnline() || !window.route) return null;
    try {
        const { data } = await axios.get(route('offline.snapshot'), { headers: { Accept: 'application/json' } });
        await setSnapshot(data);
        emit({ pending: await pendingCount(), online: true });
        return data;
    } catch {
        return getSnapshot();
    }
}

export async function enqueueEntry(entry) {
    const client_uuid = entry.client_uuid || crypto.randomUUID();
    const row = { ...entry, client_uuid, queued_at: new Date().toISOString() };
    await addPending(row);
    emit({ pending: await pendingCount(), online: isOnline() });
    return row;
}

export async function viewModelFromCache() {
    const snapshot = await getSnapshot();
    const pending = await listPending();
    return applyPending(snapshot, pending);
}

export async function flushPending() {
    if (!isOnline() || syncing || !window.route) return { ok: false };
    const pending = await listPending();
    if (!pending.length) {
        emit({ pending: 0, online: true });
        return { ok: true, synced: [] };
    }

    syncing = true;
    emit({ pending: pending.length, online: true, syncing: true });

    try {
        const payload = pending.map(({ queued_at, ...rest }) => rest);
        const { data } = await axios.post(
            route('offline.sync'),
            { entries: payload },
            { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } },
        );

        const done = (data.synced || []).map((s) => s.client_uuid);
        await clearPending(done);
        if (data.snapshot) await setSnapshot(data.snapshot);
        else await refreshSnapshot();

        emit({ pending: await pendingCount(), online: true, syncing: false });
        return { ok: true, synced: done };
    } catch (error) {
        emit({ pending: await pendingCount(), online: true, syncing: false, error: true });
        return { ok: false, error };
    } finally {
        syncing = false;
    }
}

export function bootOfflineSync() {
    if (typeof window === 'undefined') return;

    const run = async () => {
        if (!isOnline()) {
            emit({ pending: await pendingCount(), online: false });
            return;
        }
        await refreshSnapshot();
        await flushPending();
    };

    window.addEventListener('online', () => {
        run();
    });
    window.addEventListener('offline', async () => {
        emit({ pending: await pendingCount(), online: false });
    });

    // After auth pages hydrate
    setTimeout(run, 800);
}
