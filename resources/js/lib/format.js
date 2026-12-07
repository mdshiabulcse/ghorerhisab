// Bangla number, money and date helpers. Server-side twin: app/Support/Bn.php.
// Values sent to the server stay plain numbers; only what is shown is converted.

const BN_DIGITS = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
const TZ = 'Asia/Dhaka';
const MINUS = '\u2212';

export const MONTHS = [
    'জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন',
    'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর',
];

export function toBn(value) {
    return String(value ?? '').replace(/[0-9]/g, (d) => BN_DIGITS[d]);
}

export function toEn(value) {
    return String(value ?? '').replace(/[০-৯]/g, (d) => String(BN_DIGITS.indexOf(d)));
}

/** 4520000 → "৪৫,২০,০০০" (BD grouping). Decimals only when not .00 */
export function formatNumber(amount) {
    const n = Math.abs(Number(amount) || 0);
    const [int, frac] = n.toFixed(2).split('.');
    let grouped = int;
    if (int.length > 3) {
        const rest = int.slice(0, -3).replace(/\B(?=(\d{2})+(?!\d))/g, ',');
        grouped = `${rest},${int.slice(-3)}`;
    }
    return toBn(frac === '00' ? grouped : `${grouped}.${frac}`);
}

/** "৳ ৪৫,২০০"; negative values get "− " in front. */
export function money(amount) {
    const negative = Number(amount) < 0;
    return `${negative ? `${MINUS} ` : ''}৳ ${formatNumber(amount)}`;
}

/** "+ ৳ ৫০,০০০" / "− ৳ ২,০০০". Direction 'in' | 'out'; null = from the sign. */
export function signedMoney(amount, direction = null, { currency = true } = {}) {
    const dir = direction ?? (Number(amount) < 0 ? 'out' : 'in');
    const sign = dir === 'in' ? '+' : MINUS;
    return `${sign} ${currency ? '৳ ' : ''}${formatNumber(amount)}`;
}

/** Date parts in Asia/Dhaka, whatever the device timezone is. */
export function dhakaParts(date) {
    const d = date instanceof Date ? date : new Date(date);
    const parts = new Intl.DateTimeFormat('en-GB', {
        timeZone: TZ,
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        hourCycle: 'h23',
    }).formatToParts(d);
    const get = (type) => Number(parts.find((p) => p.type === type)?.value);
    return { year: get('year'), month: get('month'), day: get('day'), hour: get('hour'), minute: get('minute') };
}

export function dayPeriod(hour) {
    if (hour < 4) return 'রাত';
    if (hour < 6) return 'ভোর';
    if (hour < 12) return 'সকাল';
    if (hour < 15) return 'দুপুর';
    if (hour < 18) return 'বিকাল';
    if (hour < 20) return 'সন্ধ্যা';
    return 'রাত';
}

/** "৭ ডিসেম্বর ২০২৬" */
export function bnDate(date, { year = true } = {}) {
    const p = dhakaParts(date);
    const text = `${toBn(p.day)} ${MONTHS[p.month - 1]}`;
    return year ? `${text} ${toBn(p.year)}` : text;
}

/** "রাত ৯:১০" */
export function bnTime(date) {
    const p = dhakaParts(date);
    const h12 = p.hour % 12 || 12;
    return `${dayPeriod(p.hour)} ${toBn(h12)}:${toBn(String(p.minute).padStart(2, '0'))}`;
}

/** "০১/১২" */
export function ddmm(date) {
    const p = dhakaParts(date);
    return toBn(`${String(p.day).padStart(2, '0')}/${String(p.month).padStart(2, '0')}`);
}

function dayKey(p) {
    return p.year * 10000 + p.month * 100 + p.day;
}

/** Whole days between the date and today, in Dhaka (0 = today, 1 = yesterday). */
export function daysAgo(date, now = new Date()) {
    const a = dhakaParts(date);
    const b = dhakaParts(now);
    const ua = Date.UTC(a.year, a.month - 1, a.day);
    const ub = Date.UTC(b.year, b.month - 1, b.day);
    return Math.round((ub - ua) / 86400000);
}

/** List time: "আজ, রাত ৯:১০" · "গতকাল, বিকাল ৪:২২" · "৫ ডিসেম্বর" */
export function relativeDateTime(date, { timeForOlder = false } = {}) {
    const ago = daysAgo(date);
    if (ago === 0) return `আজ, ${bnTime(date)}`;
    if (ago === 1) return `গতকাল, ${bnTime(date)}`;
    const sameYear = dhakaParts(date).year === dhakaParts(new Date()).year;
    const day = bnDate(date, { year: !sameYear });
    return timeForOlder ? `${day}, ${bnTime(date)}` : day;
}

/** "০১ – ০৭ ডিসেম্বর ২০২৬" from two "YYYY-MM-DD" strings. */
export function bnRange(from, to) {
    const [fy, fm, fd] = from.split('-').map(Number);
    const [ty, tm, td] = to.split('-').map(Number);
    if (dayKey({ year: fy, month: fm, day: fd }) === dayKey({ year: ty, month: tm, day: td })) {
        return `${toBn(fd)} ${MONTHS[fm - 1]} ${toBn(fy)}`;
    }
    if (fy === ty && fm === tm) {
        return `${toBn(String(fd).padStart(2, '0'))} – ${toBn(String(td).padStart(2, '0'))} ${MONTHS[tm - 1]} ${toBn(ty)}`;
    }
    const left = `${toBn(fd)} ${MONTHS[fm - 1]}${fy === ty ? '' : ` ${toBn(fy)}`}`;
    return `${left} – ${toBn(td)} ${MONTHS[tm - 1]} ${toBn(ty)}`;
}

/** Greeting for the home header, by Dhaka time. */
export function greeting(now = new Date()) {
    const { hour } = dhakaParts(now);
    if (hour >= 5 && hour < 12) return 'শুভ সকাল';
    if (hour >= 12 && hour < 17) return 'শুভ দুপুর';
    return 'শুভ সন্ধ্যা';
}

/**
 * Amount typed by the user: Bangla or English digits, commas, and sums like "500+300" or "1000-200".
 * Returns a number rounded to 2 decimals, or null when it cannot be read.
 */
export function evalAmount(input) {
    const text = toEn(input).replace(/[,\s৳]/g, '').replace(/\u2212/g, '-');
    if (text === '') return null;
    if (!/^[\d.+-]+$/.test(text)) return null;
    const terms = text.match(/[+-]?[^+-]+/g) ?? [];
    let total = 0;
    for (const term of terms) {
        const value = Number(term);
        if (Number.isNaN(value)) return null;
        total += value;
    }
    return Math.round(total * 100) / 100;
}

/** First letter cluster of a Bangla or English name: "আব্বা" → "আ", "স্ত্রী" → "স্ত্রী", "বোন" → "বো". */
export function initials(name) {
    const text = String(name ?? '').trim();
    if (!text) return '';
    if (typeof Intl !== 'undefined' && Intl.Segmenter) {
        const first = new Intl.Segmenter('bn', { granularity: 'grapheme' }).segment(text)[Symbol.iterator]().next().value?.segment ?? '';
        // Older ICU splits conjuncts at the hasanta (্); keep joining while the cluster ends with one.
        let cluster = first;
        let rest = text.slice(first.length);
        while (cluster.endsWith('\u09CD') && rest) {
            const next = new Intl.Segmenter('bn', { granularity: 'grapheme' }).segment(rest)[Symbol.iterator]().next().value?.segment ?? '';
            cluster += next;
            rest = rest.slice(next.length);
        }
        return cluster;
    }
    return text.match(/^(?:[\u0995-\u09B9\u09DC-\u09DF]\u09CD)*[\u0980-\u09FF][\u09BC-\u09D7]*|^./u)?.[0] ?? text[0];
}
