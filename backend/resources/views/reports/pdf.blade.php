<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>{{ $report->title }}</title>
    <style>
        @page { margin: 28px 32px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1d1d1d; }
        .brand { font-size: 18px; font-weight: bold; color: #1f4647; letter-spacing: 1px; }
        .brand small { display: block; font-size: 8px; font-weight: normal; color: #6b6b6b; letter-spacing: 0; }
        h1 { font-size: 16px; margin: 16px 0 2px; }
        .muted { color: #6b6b6b; }
        .summary { margin: 14px 0; }
        .summary span { display: inline-block; margin-right: 8px; padding: 6px 10px; border: 1px solid #ececec; border-radius: 6px; }
        .summary strong { font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th { background: #f7f7f7; color: #6b6b6b; font-size: 8px; text-transform: uppercase; text-align: left; padding: 7px 6px; border-bottom: 1px solid #ececec; }
        td { padding: 6px; border-bottom: 1px solid #f0f0f0; }
        tr:nth-child(even) td { background: #fcfcfc; }
        .footer { position: fixed; bottom: -14px; left: 0; right: 0; font-size: 8px; color: #6b6b6b; }
    </style>
</head>
<body>
    <div class="brand">Bloom <small>Rede de Apoio à Família · Barbalha | Crato | Orós | Quitaiús</small></div>

    <h1>{{ $report->title }}</h1>
    <div class="muted">{{ $report->description }} Período: {{ $report->period }}.</div>

    @if (count($report->summary))
        <div class="summary">
            @foreach ($report->summary as $label => $value)
                <span>{{ $label }}: <strong>{{ $value }}</strong></span>
            @endforeach
        </div>
    @endif

    <table>
        <thead>
            <tr>
                @foreach ($report->columns as $column)
                    <th>{{ $column }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($report->rows as $row)
                <tr>
                    @foreach ($row as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($report->columns) }}" class="muted">Nenhum registro encontrado.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">Gerado em {{ now()->format('d/m/Y \à\s H:i') }} pelo painel de frequência do Bloom.</div>
</body>
</html>
