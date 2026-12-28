{{-- Cuenta regresiva al cierre de la campaña (o al sorteo, si es sorteo en fecha). --}}
@php($target = ($campaign->draw_at && ($data['target'] ?? 'end') === 'draw') ? $campaign->draw_at : $campaign->ends_at)
<section class="lp-countdown fi-countdown" x-data="countdown({{ $target->getTimestamp() * 1000 }})">
    <p class="lp-countdown-title">{{ $data['title'] ?? 'La promoción termina en' }}</p>
    <div class="lp-countdown-grid" role="timer" aria-live="off">
        <div><strong x-text="d">–</strong><span>{{ $tx('cd_days') }}</span></div>
        <div><strong x-text="h">–</strong><span>{{ $tx('cd_hours') }}</span></div>
        <div><strong x-text="m">–</strong><span>{{ $tx('cd_minutes') }}</span></div>
        <div><strong x-text="s">–</strong><span>{{ $tx('cd_seconds') }}</span></div>
    </div>
    <noscript><p class="fi-countdown-date">{{ $tx('cd_until', null, null, ['fecha' => $target->timezone($campaign->timezone)->isoFormat('D [de] MMMM')]) }}</p></noscript>
</section>
