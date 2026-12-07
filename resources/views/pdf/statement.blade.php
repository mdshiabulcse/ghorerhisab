@php
    use App\Support\Bn;
    $font = fn (string $weight) => 'file:///'.str_replace('\\', '/', resource_path("fonts/HindSiliguri-{$weight}.ttf"));
@endphp
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <title>স্টেটমেন্ট — {{ $range }}</title>
    <style>
        @font-face { font-family: 'Hind Siliguri'; font-weight: 400; src: url('{{ $font('Regular') }}') format('truetype'); }
        @font-face { font-family: 'Hind Siliguri'; font-weight: 600; src: url('{{ $font('SemiBold') }}') format('truetype'); }
        @font-face { font-family: 'Hind Siliguri'; font-weight: 700; src: url('{{ $font('Bold') }}') format('truetype'); }

        @page { margin: 28px 32px; }
        body { font-family: 'Hind Siliguri', sans-serif; color: #14201B; font-size: 12px; }
        .header { background: #0B6E4F; color: #FFFFFF; border-radius: 14px; padding: 14px 18px; }
        .header h1 { margin: 0; font-size: 20px; font-weight: 700; }
        .header p { margin: 2px 0 0; color: #CFE8DD; font-size: 12px; }
        .summary { width: 100%; margin-top: 12px; border-collapse: separate; border-spacing: 8px 0; }
        .summary td { background: #F6F7F5; border: 1px solid #E1E6E3; border-radius: 10px; padding: 8px 10px; width: 25%; }
        .summary .label { color: #5B6B64; font-size: 11px; }
        .summary .value { font-size: 15px; font-weight: 600; }
        .rows { width: 100%; margin-top: 14px; border-collapse: collapse; }
        .rows th { background: #EEF1EF; color: #3F4D47; font-size: 11px; font-weight: 600; text-align: left; padding: 6px 8px; }
        .rows td { border-bottom: 1px solid #EEF1EF; padding: 6px 8px; vertical-align: top; }
        .right { text-align: right; }
        .muted { color: #5B6B64; font-size: 11px; }
        .in { color: #0B7A4B; font-weight: 600; }
        .out { color: #C2412D; font-weight: 600; }
        .footer { margin-top: 16px; color: #5B6B64; font-size: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>ঘরের হিসাব — স্টেটমেন্ট</h1>
        <p>{{ $user->name }} · {{ $book->name }} · {{ $range }}</p>
        @if ($wallet || $contact)
            <p>ফিল্টার: {{ collect([$wallet, $contact])->filter()->implode(' · ') }}</p>
        @endif
    </div>

    <table class="summary">
        <tr>
            <td><div class="label">প্রারম্ভিক ব্যালেন্স</div><div class="value">{{ Bn::money($opening) }}</div></td>
            <td><div class="label">মোট Cash In</div><div class="value in">+ {{ Bn::money($totalIn) }}</div></td>
            <td><div class="label">মোট Cash Out</div><div class="value out">− {{ Bn::money($totalOut) }}</div></td>
            <td><div class="label">সমাপনী ব্যালেন্স</div><div class="value">{{ Bn::money($closing) }}</div></td>
        </tr>
    </table>

    <table class="rows">
        <thead>
            <tr>
                <th style="width: 70px">তারিখ</th>
                <th>বিবরণ</th>
                <th style="width: 90px">রেফ নং</th>
                <th class="right" style="width: 90px">টাকা</th>
                <th class="right" style="width: 90px">ব্যালেন্স</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td>{{ Bn::dayMonth(\Illuminate\Support\Carbon::parse($row['txn_at'])) }}</td>
                    <td>{{ $row['title'] }}<div class="muted">{{ $row['wallet'] }}</div></td>
                    <td class="muted">{{ $row['ref_no'] }}</td>
                    <td class="right {{ $row['direction'] }}">{{ $row['direction'] === 'in' ? '+' : '−' }} {{ Bn::number($row['amount']) }}</td>
                    <td class="right">{{ Bn::number($row['running']) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">এই সময়ে কোনো লেনদেন নেই।</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="footer">তৈরি: {{ $generatedAt }}</p>
</body>
</html>
