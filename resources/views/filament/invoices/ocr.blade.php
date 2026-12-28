@php($invoice = $getRecord())
@php($checks = $invoice->ocr_data['checks'] ?? [])
@php($read = $invoice->ocr_data['read'] ?? [])
<div class="space-y-4 text-sm">
    @if($invoice->ocr_status === 'pending')
        <p class="text-gray-500" wire:poll.5s="refreshOcr">Leyendo la factura… (se actualiza sola al terminar).</p>
    @elseif($invoice->ocr_status === 'unsupported')
        <p class="text-gray-500">Este formato no se puede leer automáticamente ({{ $invoice->ocr_data['error'] ?? '' }}).</p>
    @elseif($invoice->ocr_status === 'failed')
        <p style="color:#dc2626">La lectura falló: {{ $invoice->ocr_data['error'] ?? 'error desconocido' }}</p>
    @endif

    @if($checks)
        <ul class="space-y-1">
            @foreach($checks as $check)
                <li class="flex gap-2">
                    {{-- Colores en línea: las clases de Tailwind de esta vista no están en el CSS compilado del panel. --}}
                    <span style="font-weight:700;color:{{ ['pass' => '#16a34a', 'fail' => '#dc2626', 'unknown' => '#9ca3af'][$check['status']] }}">{{ ['pass' => '✓', 'fail' => '✗', 'unknown' => '?'][$check['status']] }}</span>
                    <span><strong>{{ $check['label'] }}:</strong> {{ $check['detail'] }}</span>
                </li>
            @endforeach
        </ul>
    @endif

    @if($read)
        <table class="w-full text-left">
            <thead><tr class="text-gray-500"><th class="py-1"></th><th>Declarado</th><th>Leído</th></tr></thead>
            <tbody>
                <tr><td class="py-1 text-gray-500">Monto</td><td>{{ $invoice->amount !== null ? number_format((float) $invoice->amount, 2, ',', '.') : '—' }}</td><td>{{ isset($read['total']) ? number_format($read['total'], 2, ',', '.') : '—' }}</td></tr>
                <tr><td class="py-1 text-gray-500">Fecha</td><td>{{ $invoice->purchase_date?->format('d/m/Y') ?? '—' }}</td><td>{{ isset($read['date']) ? \Carbon\Carbon::parse($read['date'])->format('d/m/Y') : '—' }}</td></tr>
                <tr><td class="py-1 text-gray-500">Comercio</td><td>{{ $invoice->store_name ?: '—' }}</td><td>{{ $read['store'] ?? '—' }}</td></tr>
            </tbody>
        </table>
    @endif

    <p class="text-xs text-gray-500">Es una sugerencia automática: la decisión de aprobar o rechazar es tuya.</p>
</div>
