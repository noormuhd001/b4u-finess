<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Attendance report - {{ $user->name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #202820; font-size: 12px; }
        h1 { margin-bottom: 4px; font-size: 20px; }
        .meta { color: #667; margin-bottom: 18px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccd2cc; padding: 8px; text-align: left; }
        th { background: #f0f3f0; }
    </style>
</head>
<body>
    <h1>Attendance report</h1>
    <div class="meta">{{ $user->name }} · {{ $user->email }}<br>
        Date range: {{ $from ? \Illuminate\Support\Carbon::parse($from)->format('d/m/Y') : 'All dates' }} to {{ $to ? \Illuminate\Support\Carbon::parse($to)->format('d/m/Y') : 'Today' }}<br>
        Generated {{ now()->format('d/m/Y H:i') }} · {{ $records->count() }} {{ \Illuminate\Support\Str::plural('visit', $records->count()) }}
    </div>
    <table>
        <thead><tr><th>#</th><th>Check-in date</th><th>Check-in time</th></tr></thead>
        <tbody>
            @forelse ($records as $record)
                <tr><td>{{ $loop->iteration }}</td><td>{{ $record->checked_in_at->format('d/m/Y') }}</td><td>{{ $record->checked_in_at->format('g:i A') }}</td></tr>
            @empty
                <tr><td colspan="3">No attendance records found for this date range.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
