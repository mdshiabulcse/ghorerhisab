function asNum(value) {
    const n = Number(value);
    return Number.isFinite(n) ? n : 0;
}

function round2(n) {
    return (Math.round(n * 100) / 100).toFixed(2);
}

/** Apply pending offline entries onto a snapshot for display/calc. */
export function applyPending(snapshot, pending = []) {
    if (!snapshot) return null;

    const wallets = (snapshot.wallets || []).map((w) => ({ ...w, balance: String(w.balance) }));
    const byId = Object.fromEntries(wallets.map((w) => [w.id, w]));

    let monthIn = asNum(snapshot.monthIn);
    let monthOut = asNum(snapshot.monthOut);
    const recent = [...(snapshot.recent || [])];
    const now = new Date();
    const monthStart = new Date(now.getFullYear(), now.getMonth(), 1);

    for (const entry of pending) {
        const amount = asNum(entry.amount);
        const account = byId[entry.account_id];
        const toAccount = entry.to_account_id ? byId[entry.to_account_id] : null;
        const txnAt = entry.txn_at ? new Date(entry.txn_at) : now;
        const inMonth = txnAt >= monthStart;

        const type = entry.type;
        const isTransfer = !!entry.to_account_id || type === 'transfer' || type === 'card_payment';
        const isIn = ['income', 'loan_taken', 'refund'].includes(type);

        if (account) {
            if (isIn) {
                account.balance = round2(asNum(account.balance) + amount);
                if (inMonth) monthIn += amount;
            } else {
                account.balance = round2(asNum(account.balance) - amount);
                if (inMonth && !isTransfer) monthOut += amount;
                if (inMonth && isTransfer && !toAccount) monthOut += amount;
            }
        }

        if (toAccount) {
            toAccount.balance = round2(asNum(toAccount.balance) + amount);
        }

        recent.unshift({
            id: `pending-${entry.client_uuid}`,
            ref_no: 'অফলাইন',
            title: entry.note || 'অফলাইন এন্ট্রি',
            avatar: 'অ',
            wallet: account?.name,
            txn_at: txnAt.toISOString(),
            amount: round2(amount),
            direction: isTransfer && toAccount ? null : isIn ? 'in' : 'out',
            pending: true,
        });
    }

    const totalBalance = round2(wallets.reduce((sum, w) => sum + asNum(w.balance), 0));

    return {
        ...snapshot,
        wallets,
        totalBalance,
        monthIn: round2(monthIn),
        monthOut: round2(monthOut),
        recent: recent.slice(0, 10),
        pendingCount: pending.length,
    };
}
