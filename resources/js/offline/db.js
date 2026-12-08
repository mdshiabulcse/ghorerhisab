const DB_NAME = 'ghorerhisab-offline';
const DB_VERSION = 1;

function openDb() {
    return new Promise((resolve, reject) => {
        const req = indexedDB.open(DB_NAME, DB_VERSION);
        req.onupgradeneeded = () => {
            const db = req.result;
            if (!db.objectStoreNames.contains('meta')) db.createObjectStore('meta');
            if (!db.objectStoreNames.contains('pending')) {
                db.createObjectStore('pending', { keyPath: 'client_uuid' });
            }
        };
        req.onsuccess = () => resolve(req.result);
        req.onerror = () => reject(req.error);
    });
}

async function withStore(storeName, mode, fn) {
    const db = await openDb();
    return new Promise((resolve, reject) => {
        const tx = db.transaction(storeName, mode);
        const store = tx.objectStore(storeName);
        const result = fn(store);
        tx.oncomplete = () => resolve(result);
        tx.onerror = () => reject(tx.error);
    });
}

export async function getSnapshot() {
    return withStore('meta', 'readonly', (store) => {
        return new Promise((resolve, reject) => {
            const req = store.get('snapshot');
            req.onsuccess = () => resolve(req.result ?? null);
            req.onerror = () => reject(req.error);
        });
    });
}

export async function setSnapshot(snapshot) {
    return withStore('meta', 'readwrite', (store) => {
        store.put(snapshot, 'snapshot');
    });
}

export async function listPending() {
    return withStore('pending', 'readonly', (store) => {
        return new Promise((resolve, reject) => {
            const req = store.getAll();
            req.onsuccess = () => resolve(req.result ?? []);
            req.onerror = () => reject(req.error);
        });
    });
}

export async function addPending(entry) {
    return withStore('pending', 'readwrite', (store) => {
        store.put(entry);
    });
}

export async function removePending(clientUuid) {
    return withStore('pending', 'readwrite', (store) => {
        store.delete(clientUuid);
    });
}

export async function clearPending(uuids = null) {
    const all = await listPending();
    const targets = uuids ? all.filter((e) => uuids.includes(e.client_uuid)) : all;
    await withStore('pending', 'readwrite', (store) => {
        targets.forEach((e) => store.delete(e.client_uuid));
    });
}

export async function pendingCount() {
    const list = await listPending();
    return list.length;
}
