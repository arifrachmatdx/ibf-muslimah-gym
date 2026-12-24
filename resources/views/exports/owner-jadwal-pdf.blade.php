<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Jadwal</title>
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
        .footer { margin-top: 14px; color: #9ca3af; font-size: 9px; }
    </style>
</head>
<body>
    <div class="hero">
        <div class="hero__eyebrow">IBF Muslimah · Owner</div>
        <h1>Jadwal & sesi latihan</h1>
        <p>Siapa ngajar, kapan mulai, berapa yang booking — semuanya di sini.</p>
    </div>

    <span class="chip">{{ $rows->count() }} sesi</span>
    <span class="chip">{{ $generatedAt->translatedFormat('d M Y · H:i') }}</span>

    <table>
        <thead>
            <tr>
                <th>Kapan</th>
                <th>Kelas</th>
                <th>Coach</th>
                <th>Slot</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td>
                        <div class="name">{{ $row->session_date?->translatedFormat('D, d M Y') }}</div>
                        <div class="muted">{{ $row->time_range }}</div>
                    </td>
                    <td>
                        <div class="name">{{ $row->class_name }}</div>
                        <div class="muted">{{ $row->schedule?->type_label }} · {{ $row->schedule?->package_name }}</div>
                    </td>
                    <td>{{ $row->trainer?->name ?? 'Belum di-assign' }}</td>
                    <td>
                        {{ $row->activeBookings->count() }}/{{ $row->capacity }}
                        <div class="muted">booking aktif</div>
                    </td>
                    <td>
                        <span class="pill">{{ $row->workout_status }}</span>
                        <div class="muted">{{ $row->schedule?->is_published ? 'Sudah published' : 'Masih draft' }}</div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">Belum ada sesi di filter ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">Dibuat otomatis dari Panel Owner IBF Muslimah</div>
</body>
</html>
