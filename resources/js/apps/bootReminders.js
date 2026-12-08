import { browserNotify, dueNotes, markNotified } from '@/apps/notesStore';
import { pushToast } from '@/lib/toast';

/** Check local note schedules when the app opens (user-wise localStorage). */
export function bootNoteReminders(userId) {
    if (!userId || typeof window === 'undefined') return;

    const run = () => {
        const due = dueNotes(userId);
        if (!due.length) return;
        due.forEach((n) => {
            pushToast('success', `রিমাইন্ডার: ${n.title}`);
            browserNotify('ঘরের হিসাব — কাজের রিমাইন্ডার', n.title);
        });
        markNotified(
            userId,
            due.map((n) => n.id),
        );
    };

    run();
    window.setInterval(run, 60000);
}
