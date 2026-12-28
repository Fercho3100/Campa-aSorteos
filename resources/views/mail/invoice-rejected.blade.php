<x-mail::message>
# Hola, {{ $invoice->participant->full_name }}

Revisamos la factura **{{ $invoice->invoice_number }}** que registraste en **{{ $campaign->name }}** y no pudimos aprobarla.

<x-mail::panel>
Motivo: {{ $invoice->rejection_reason }}
</x-mail::panel>

@if ($award)
Por eso el premio **{{ $award->prize->name }}** (comprobante {{ $award->voucher_code }}) quedó anulado.
@endif

Si tenés otra factura válida, podés seguir participando mientras la promoción esté activa.

<x-mail::button :url="$url">
Participar de nuevo
</x-mail::button>

{{ $campaign->brand->name }}
</x-mail::message>
