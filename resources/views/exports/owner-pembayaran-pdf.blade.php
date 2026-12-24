<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Pembayaran</title>
    <style>
        @page { margin: 22px 24px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1a1a1a; }
        .hero { background: #1a1a1a; color: #fff; border-radius: 14px; padding: 16px 18px; margin-bottom: 12px; }
        .hero__eyebrow { color: #D4AF37; font-size: 9px; letter-spacing: 0.08em; text-transform: uppercase; font-weight: bold; }
        .hero h1 { margin: 6px 0 4px; font-size: 18px; color: #fff; }
        .hero p { margin: 0; color: #d1d5db; font-size: 10px; }
        .chip { display: inline-block; background: #f7efd2; color: #ad841c; border-radius: 999px; padding: 4px 10px; font-size: 9px; font-weight: bold; margin: 0 6px 12px 0; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #f7efd2; color: #5c4a14; text-align: left; padding: 8px; font-size: 9px; text-transform: uppercase; letter-spacing: 0.04em; border-bottom: 2px solid #D4AF37; }
        td { padding: 8px; border-bottom: 1px solid #eee5c8; vertical-align: top; }
        tr:nth-child(even) td { background: #fffdf8; }
        .name { font-weight: bold; }
        .muted { color: #6b7280; font-size: 9px; margin-top: 2px; }
        .pill { display: inline-block; background: #faf7f0; border: 1px solid #e8d9a8; border-radius: 999px; padding: 2px 8px; font-size: 9px; color: #5c4a14; }
        .amount { font-weight: bold; color: #ad841c; }
        .total-box { margin-top: 12px; background: #1a1a1a; color: #fff; border-radius: 10px; padding: 10px 14px; }
        .total-box strong { color: #D4AF37; }
        .footer { margin-top: 14px; color: #9ca3af; font-size: 9px; }
    </style>
</head>
<body>
    <div class="hero">
        <div class="hero__eyebrow">IBF Muslimah · Owner</div>
        <h1>Money in — ringkasan pembayaran</h1>
        <p>Periode: {{ $periodLabel }}. Cek siapa sudah bayar, siapa masih nunggu.</p>
    </div>

    <span class="chip">{{ $rows->count() }} transaksi</span>
    <span class="chip">{{ $generatedAt->translatedFormat('d M Y · H:i') }}</span>

    <table>
        <thead>
            <tr>
                <th>Dari mana</th>
                <th>Member</th>
                <th>Paket</th>
                <th>Nominal</th>
                <th>Status</th>
                <th>Timeline</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td><span class="pill">{{ $row['source'] }}</span></td>
                    <td>
                        <div class="name">{{ $row['name'] }}</div>
                        <div class="muted">{{ $row['email'] }}</div>
                    </td>
                    <td>{{ $row['package'] }}</td>
                    <td class="amount">Rp {{ number_format($row['amount'], 0, ',', '.') }}</td>
                    <td><span class="pill">{{ $row['payment_status_label'] }}</span></td>
                    <td>
                        Diajukan {{ optional($row['submitted_at'])->translatedFormat('d M Y') }}
                        @if ($row['verified_at'])
                            <div class="muted">Verified {{ $row['verified_at']->translatedFormat('d M Y') }}</div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">Belum ada pembayaran di periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="total-box">
        Total nominal di periode ini: <strong>Rp {{ number_format($totalAmount, 0, ',', '.') }}</strong>
    </div>

    <div class="footer">Dibuat otomatis dari Panel Owner IBF Muslimah</div>
</body>
</html>
