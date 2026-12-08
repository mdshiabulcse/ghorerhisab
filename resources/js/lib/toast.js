import { reactive } from 'vue';

/** Simple app-wide toast queue (success / error). */
export const toastState = reactive({
    items: [],
});

let seq = 0;

/**
 * @param {'success'|'error'} type
 * @param {string} message
 * @param {number} [ms]
 */
export function pushToast(type, message, ms = 3200) {
    const text = String(message ?? '').trim();
    if (!text) return;

    const id = ++seq;
    toastState.items.push({ id, type, message: text });

    window.setTimeout(() => {
        dismissToast(id);
    }, ms);
}

export function dismissToast(id) {
    const i = toastState.items.findIndex((t) => t.id === id);
    if (i !== -1) toastState.items.splice(i, 1);
}
