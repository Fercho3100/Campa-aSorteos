<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Comprobante {{ $award->voucher_code }}</title>
<style>
    @page { margin: 28px; }
    body { font-family: DejaVu Sans, sans-serif; color: #1f2937; font-size: 12px; }
    .brand { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: {{ $campaign->branding['primary_color'] ?? '#b45309' }}; }
    h1 { font-size: 20px; margin: 4px 0 18px; }
    .code { border: 2px dashed {{ $campaign->branding['primary_color'] ?? '#b45309' }}; border-radius: 8px; padding: 14px; text-align: center; margin: 14px 0; }
    .code span { display: block; font-size: 10px; color: #6b7280; }
    .code strong { font-family: DejaVu Sans Mono, monospace; font-size: 26px; letter-spacing: 3px; }
    table { width: 100%; border-collapse: collapse; margin-top: 8px; }
    td { padding: 6px 0; border-bottom: 1px solid #e5e7eb; vertical-align: top; }
    td.l { color: #6b7280; width: 38%; }
    .warn { background: #fef3c7; padding: 10px; border-radius: 6px; margin-top: 14px; }
    .foot { margin-top: 18px; font-size: 10px; color: #6b7280; }
</style>
</head>
<body>
    <div class="brand">{{ $campaign->brand->name }}</div>
    <h1>{{ $campaign->name }}</h1>

    <div class="code">
        <span>COMPROBANTE DE PREMIO</span>
        <strong>{{ $award->voucher_code }}</strong>
    </div>

    <table>
        <tr><td class="l">Premio</td><td><strong>{{ $award->prize->name }}</strong></td></tr>
        <tr><td class="l">Ganador</td><td>{{ $award->participant->full_name }}</td></tr>
        <tr><td class="l">Identificación</td><td>{{ $award->participant->id_number }}</td></tr>
        <tr><td class="l">Fecha</td><td>{{ $award->created_at->timezone($campaign->timezone)->format('d/m/Y H:i') }}</td></tr>
        <tr><td class="l">Reclamar antes del</td><td>{{ $award->claim_deadline?->timezone($campaign->timezone)->format('d/m/Y') }}</td></tr>
    </table>

    @if ($pendingInvoice)
        <div class="warn">Premio sujeto a la aprobación de la factura {{ $award->entry->invoice->invoice_number }}.</div>
    @endif

    @if ($campaign->claim_instructions)
        <p><strong>Cómo reclamarlo:</strong> {{ $campaign->claim_instructions }}</p>
    @endif

    <p class="foot">Presentá este comprobante junto con tu identificación. Válido solo para la persona indicada. Sujeto a las bases de la promoción.</p>
</body>
</html>
