@extends('landing.layout')

{{-- TODO(fase 3): animación de tómbola antes de revelar el resultado. El resultado YA está decidido en servidor; la animación solo lo presenta. --}}
@section('content')
    <section class="bg-white rounded-2xl p-6 shadow-sm text-center space-y-4">
        @switch($entry->result)
            @case(\App\Enums\EntryResult::Won)
                <p class="text-4xl">🎉</p>
                <h1 class="text-2xl font-bold text-brand">¡Ganaste {{ $entry->award?->prize?->name }}!</h1>
                <p>Tu comprobante:</p>
                <p class="text-2xl font-mono tracking-widest bg-zinc-100 rounded-xl py-3">{{ $entry->award?->voucher_code }}</p>
                @if($entry->invoice)
                    <p class="text-sm text-zinc-600">Tu premio queda sujeto a la revisión de la factura. Te avisaremos por correo.</p>
                @endif
                @if($campaign->claim_instructions)
                    <div class="text-left text-sm text-zinc-700">{!! nl2br(e($campaign->claim_instructions)) !!}</div>
                @endif
                @break
            @case(\App\Enums\EntryResult::PendingDraw)
                <h1 class="text-2xl font-bold">¡Tu participación quedó registrada!</h1>
                <p>El sorteo se realizará el {{ $campaign->draw_at?->timezone($campaign->timezone)->isoFormat('D [de] MMMM [a las] h:mm a') }}.</p>
                @break
            @default
                <h1 class="text-2xl font-bold">Esta vez no ganaste</h1>
                <p>Seguí participando con otra compra.</p>
        @endswitch

        <a href="{{ route('campaign.show', $campaign) }}#participar" class="btn inline-block">Participar de nuevo</a>
    </section>
@endsection
