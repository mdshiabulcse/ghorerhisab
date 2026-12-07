# GhorerHisab (ঘরের হিসাব) — UI ও ব্র্যান্ড কিট

## ভেতরে কী আছে

```
GhorerHisab-UI-Kit/
├── README.md                     এই ফাইল
├── CURSOR_PROMPTS.md             Cursor-এ ধাপে ধাপে পাঠানোর প্রম্পট (Step 0–10)
├── .cursor/rules/
│   └── ghorerhisab-ui.mdc        Cursor-এর স্থায়ী নিয়ম: মাপ, রং, কম্পোনেন্ট
└── design-kit/
    ├── brand/
    │   ├── logo/                 লোগো SVG (৪ রকম) + ফেভিকন + 1024px PNG
    │   ├── icons/                PWA ও অ্যাপ আইকন PNG (32–512px, maskable)
    │   ├── fonts/                Hind Siliguri woff2 (OFL লাইসেন্স)
    │   ├── tokens.css            রং, মাপ, ফন্টের CSS ভেরিয়েবল
    │   ├── tailwind.config.js    Tailwind v3 (Laravel Breeze)
    │   └── tailwind-v4-theme.css Tailwind v4 হলে এটা
    └── screens/
        ├── png/                  ৯টা স্ক্রিনের ছবি (390×844, 2x)
        └── html/                 একই স্ক্রিনের HTML, হুবহু মাপসহ
```

## কীভাবে ব্যবহার করবেন

1. Laravel প্রজেক্ট তৈরি করুন (ডকুমেন্টেশনের "ইনস্টলেশন ও সেটআপ" অংশ দেখুন)।
2. এই zip-এর `design-kit/` আর `.cursor/` ফোল্ডার দুটো প্রজেক্টের মূল ফোল্ডারে কপি করুন।
3. Cursor-এ প্রজেক্ট খুলুন। `.cursor/rules/ghorerhisab-ui.mdc` নিজে থেকেই প্রতিটা চ্যাটে কাজ করবে।
4. `CURSOR_PROMPTS.md` থেকে Step 0 কপি করে Cursor Agent-এ পাঠান। কাজ হলে ব্রাউজারে দেখে নিন, তারপর পরের ধাপ।
5. প্রতিটা ধাপে মিলিয়ে দেখার জন্য স্ক্রিনের PNG ছবিটা চ্যাটে টেনে দিন।

## মাপ (Size)

- ডিজাইনের মাপ **390 × 844 px** (সাধারণ মোবাইল)।
- 360–430 px চওড়া ফোনে পুরো স্ক্রিন জুড়ে থাকবে।
- ট্যাবলেট বা কম্পিউটারে মাঝখানে 390 px চওড়া কলাম থাকবে।
- Chrome DevTools-এ Device Toolbar চালু করে 390 × 844 মাপে দেখুন।

## লোগো কোথায় কোনটা

| ফাইল | কোথায় ব্যবহার |
|---|---|
| ghorerhisab-icon.svg | অ্যাপ আইকন, হেডার, লগইন |
| ghorerhisab-icon-light.svg | সবুজ ব্যাকগ্রাউন্ডের উপর (সাদা বর্গ) |
| ghorerhisab-mark-mono.svg | প্রিন্ট, PDF স্টেটমেন্ট, রসিদ |
| ghorerhisab-mark-white.svg | গাঢ় ছবির উপর |
| favicon.svg / icon-32.png | ব্রাউজার ট্যাব |
| icon-180.png | iPhone হোম স্ক্রিন |
| icon-192/512, maskable-192/512 | PWA manifest |

লোগোর ৳ চিহ্নটা path হিসেবে আঁকা, তাই ফন্ট ছাড়াও যেকোনো জায়গায় ঠিক দেখাবে।
