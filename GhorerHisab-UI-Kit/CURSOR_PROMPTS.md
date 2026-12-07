# GhorerHisab — Cursor prompts, step by step

Use these in Cursor's Agent chat, **one step at a time**. Wait until a step works in the
browser (phone size, 390 px wide) before you send the next one.

Before step 1:
1. Create the Laravel project (see the Documentation doc, "ইনস্টলেশন ও সেটআপ").
2. Copy the folders `design-kit/` and `.cursor/` from this zip into the project root.
3. In Chrome DevTools, turn on the device toolbar and pick a 390 × 844 phone size.

Tip: in each prompt, `@` attaches a file. Drag the PNG into the chat as well, so Cursor sees the picture.

---

## Step 0 — Theme, fonts, icons

```
Read @.cursor/rules/ghorerhisab-ui.mdc and follow it for all UI work in this project.

Set up the GhorerHisab theme:
1. Copy design-kit/brand/fonts/*.woff2 to public/fonts/.
2. Add the @font-face rules and :root variables from @design-kit/brand/tokens.css to resources/css/app.css.
3. Replace tailwind.config.js with @design-kit/brand/tailwind.config.js (keep any plugin I already use).
   If this project uses Tailwind v4, use @design-kit/brand/tailwind-v4-theme.css instead.
4. Copy design-kit/brand/logo/favicon.svg and design-kit/brand/icons/*.png to public/,
   and add favicon + apple-touch-icon (icon-180.png) + theme-color #0B6E4F to resources/views/app.blade.php.
5. Set <html lang="bn">.
6. npm install lucide-vue-next.
Show me the changed files.
```

## Step 1 — Base components and layout

```
Using @.cursor/rules/ghorerhisab-ui.mdc, create the shared components listed in its
"Components to create first" table, in resources/js/Components/gh/ and resources/js/Layouts/MobileLayout.vue.

Look at @design-kit/screens/png/02-home.png and @design-kit/screens/html/02-home.html for the
bottom navigation, header, buttons, cards and transaction rows — copy their sizes and colours exactly.

Also create resources/js/lib/format.js with:
- toBn(value): converts 0-9 to ০-৯
- money(amount): "৳ ৪৫,২০০" (BD grouping, Bangla digits)
- signedMoney(amount, direction): "+ ৳ ৫০,০০০" / "− ৳ ২,০০০" (use U+2212 for minus)
- bnDate(date) and bnTime(date) in Asia/Dhaka

Then make a temporary page /ui-test that shows every component, so I can check them.
```

## Step 2 — Login screen

```
Build resources/js/Pages/Auth/Login.vue to match @design-kit/screens/png/01-login.png exactly.
Use @design-kit/screens/html/01-login.html for exact sizes, spacing and Bangla text.
- No bottom navigation on this page.
- Keep Laravel Breeze's login logic (useForm, errors, remember me, forgot password link).
- Field "মোবাইল নম্বর বা ইমেইল" should accept either; for now map it to the email field and add a TODO for phone login.
- Show validation errors in Bangla under each field, 13px, text-out.
Size: 390 × 844 design, mobile-first, centred 390px column on larger screens.
When done, list any differences from the PNG.
```

## Step 3 — Home dashboard

```
Build resources/js/Pages/Home.vue to match @design-kit/screens/png/02-home.png.
Use @design-kit/screens/html/02-home.html for exact values.
Sections in order: green header (greeting, book switcher pill, bell with badge, total balance,
two month tiles) → Cash In / Cash Out buttons → 3 wallet cards → gold "এই মাসে কিস্তি" box →
"সাম্প্রতিক লেনদেন" list with "সব দেখুন" → BottomNav (হোম active).
Props from the controller: user, book, totalBalance, monthIn, monthOut, wallets[], dueSummary, recent[].
Until the controller exists, use resources/js/mock/home.js with the same numbers as the image.
Cash In / Cash Out buttons go to the entry page with ?mode=in / ?mode=out.
```

## Step 4 — Cash In / Cash Out entry

```
Build resources/js/Pages/Entry/Create.vue to match @design-kit/screens/png/03-cash-entry.png.
Use @design-kit/screens/html/03-cash-entry.html for exact values.
- SegmentedTabs: Cash In (#0B7A4B) / Cash Out (#C2412D) / ট্রান্সফার (#0B6E4F). The chosen tab
  colours the amount, the selected chip, and both bottom buttons.
- Category chips change with the tab:
  in: ব্যবসা, বেতন, পরিবার থেকে, ধার নেওয়া, ধার ফেরত পেলাম, অন্যান্য
  out: খরচ, আব্বাকে, স্ত্রীকে, বোনকে, বন্ধুকে, ধার শোধ, DPS কিস্তি
  transfer: নিজের ওয়ালেটে, অন্য ব্যক্তিকে, কার্ডের বিল
- Amount input: inputmode="decimal", accepts Bangla or English digits, and "500+300" is summed on blur.
- Fields: কাকে / কার থেকে (contact select), কারণ (purpose select), ওয়ালেট (shows balance), তারিখ ও সময়, নোট, attachment.
- Bottom buttons fixed above the safe area: "সেভ + আরেকটা" (outline) and "<mode> সেভ করুন" (filled).
- Use Inertia useForm; post to route('transactions.store'). Read ?mode= from the URL for the starting tab.
```

## Step 5 — Statement

```
Build resources/js/Pages/Statement/Index.vue to match @design-kit/screens/png/04-statement.png.
Use @design-kit/screens/html/04-statement.html for exact values.
- Top: title + download (PDF) and share icon buttons (aria-label in Bangla).
- Period chips: আজ, এই সপ্তাহ, এই মাস, তারিখ বাছাই (opens a date range sheet).
- Two selects: wallet and person filters. Changing a filter reloads with Inertia (preserveState).
- Green summary card: opening, closing (gold), total in, total out.
- Table rows: date (dd/mm in Bangla), description + wallet, signed amount + running balance under it.
- BottomNav with লেনদেন active.
Props: period, filters, opening, closing, totalIn, totalOut, rows[] (running balance comes from the server).
```

## Step 6 — People and family

```
Build resources/js/Pages/Contacts/Index.vue to match @design-kit/screens/png/05-contacts.png.
Use @design-kit/screens/html/05-contacts.html for exact values.
- Search field, relation filter chips (সব, পরিবার, বন্ধু, প্রতিষ্ঠান), "+ নতুন" button.
- Profile card of the selected person: avatar initial, name, relation, দিয়েছি / পেয়েছি tiles,
  "কোন কারণে কত" purpose bars, WhatsApp share button.
- List of people: tapping a row selects it and updates the card (no page reload).
  Right side shows net: "পাবো ৳ …" in green or "দেবো ৳ …" / "− ৳ …" in red.
- BottomNav with মানুষ active.
```

## Step 7 — Loans and DPS

```
Build resources/js/Pages/Loans/Index.vue to match @design-kit/screens/png/06-loans-dps.png.
Use @design-kit/screens/html/06-loans-dps.html for exact values.
- Two summary tiles (মোট দেনা in red, মোট সঞ্চয় ও পাওনা in green), a link button to cards.
- SegmentedTabs: নেওয়া লোন / দেওয়া লোন / DPS / সঞ্চয়.
- One reusable LoanCard.vue: badge, title, sub line, status pill, progress label + bar,
  two key/value cells, full-width action button (কিস্তি দিন / ফেরত দিন / ফেরত পেয়েছি / কিস্তি জমা দিন).
- Dashed "+ নতুন লোন / DPS যোগ করুন" button.
- BottomNav with আরও active.
```

## Step 8 — Credit card

```
Build resources/js/Pages/Cards/Show.vue to match @design-kit/screens/png/07-credit-card.png.
Use @design-kit/screens/html/07-credit-card.html for exact values.
- Dark card visual (#14201B, green circle top-right, gold chip): bank, card name,
  "•••• •••• •••• 4521" (only last four digits are ever stored), available limit in gold.
- Limit usage bar with "৮০% পার হলে নোটিফিকেশন যাবে".
- Gold bill box: total, minimum, due date, "N দিন বাকি" pill.
- Buttons: বিল পরিশোধ (filled) and খরচ লিখুন (outline, goes to entry page).
- Recent card transactions list. BottomNav with আরও active.
```

## Step 9 — Notifications

```
Build resources/js/Pages/Notifications/Index.vue to match @design-kit/screens/png/08-notifications.png.
Use @design-kit/screens/html/08-notifications.html for exact values.
- Groups আজ / আগে. Unread items have a #F1F8F4 background and a green dot.
- Icon tile colour by type: transfer/out = red tint, due = gold tint, security = blue tint (#E7EEFB / #24467A), in = green tint.
- "সব পড়া হয়েছে" marks all read (POST, then reload).
- Settings card with app / email checkboxes per event; the login-alert row is always on and disabled.
- Data comes from Laravel's database notifications ($user->notifications()).
```

## Step 10 — Final check

```
Go through every page at 360, 390 and 430 px width and compare with design-kit/screens/png.
Fix: text that wraps badly, anything hidden behind the bottom navigation, tap targets under 44px,
missing aria-labels on icon buttons, English text that should be Bangla. List what you changed.
```
