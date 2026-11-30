<x-mail::message>
# ¡Felicidades, {{ $award->participant->full_name }}!

Ganaste **{{ $award->prize->name }}** en la promoción **{{ $campaign->name }}**.

<x-mail::panel>
Tu comprobante: **{{ $award->voucher_code }}**
</x-mail::panel>

@if ($pendingInvoice)
Participaste con una factura, así que antes de entregarte el premio la vamos a revisar.
Si la factura no cumple las bases, la participación se anula y te avisamos por este medio.
@endif

**Cómo reclamarlo:** {{ $campaign->claim_instructions ?: 'Presentá este comprobante y tu identificación según las bases de la promoción.' }}

Tenés hasta el **{{ $award->claim_deadline?->timezone($campaign->timezone)->format('d/m/Y') }}** para reclamarlo.
Adjuntamos el comprobante en PDF.

<x-mail::button :url="$url">
Ver la promoción
</x-mail::button>

{{ $campaign->brand->name }}
</x-mail::message>
