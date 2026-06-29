<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #333; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #059669; padding-bottom: 10px; }
        .header h1 { color: #059669; margin: 0; font-size: 20px; }
        .header p { margin: 3px 0; color: #666; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #059669; color: white; padding: 6px; text-align: left; font-size: 9px; }
        td { padding: 5px 6px; border-bottom: 1px solid #e2e8f0; font-size: 9px; }
        tr:nth-child(even) { background: #f8fafc; }
        .footer { margin-top: 20px; text-align: center; color: #666; font-size: 8px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>MAJESTY GWM</h1>
        <p>{{ $title }}</p>
        <p>Generated: {{ $date }}</p>
    </div>

    @if($data->isNotEmpty())
    <table>
        <thead>
            <tr>
                @foreach(array_keys($data->first()->toArray()) as $header)
                    <th>{{ ucfirst(str_replace('_', ' ', $header)) }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($data as $row)
            <tr>
                @foreach($row->toArray() as $value)
                    <td>{{ is_array($value) ? json_encode($value) : $value }}</td>
                @endforeach
            </tr>
            @endforeach
        </tbody>
    </table>
    @else
        <p>No data available.</p>
    @endif

    <div class="footer">
        <p>Majesty GWM Battery Management System</p>
    </div>
</body>
</html>
