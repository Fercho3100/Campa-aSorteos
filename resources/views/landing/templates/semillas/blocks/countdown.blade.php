{{-- Cuenta regresiva al cierre de la campaña (o al sorteo, si es sorteo en fecha). --}}
@php($target = ($campaign->draw_at && ($data['target'] ?? 'end') === 'draw') ? $campaign->draw_at : $campaign->ends_at)
<section class="lp-countdown ss-countdown" x-data="countdown({{ $target->getTimestamp() * 1000 }})">
    <p class="lp-countdown-title">
        <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><circle cx="12" cy="13" r="8" fill="none" stroke="currentColor" stroke-width="2.2"/><path d="M12 9v4l2.5 2M9 2h6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>
        {{ $data['title'] ?? 'La promoción termina en' }}
    </p>
    <div class="lp-countdown-grid" role="timer" aria-live="off">
        <div><strong x-text="d">–</strong><span>días</span></div>
        <div><strong x-text="h">–</strong><span>horas</span></div>
        <div><strong x-text="m">–</strong><span>min</span></div>
        <div><strong x-text="s">–</strong><span>seg</span></div>
    </div>
    <noscript><p class="lp-muted">Hasta el {{ $target->timezone($campaign->timezone)->isoFormat('D [de] MMMM') }}</p></noscript>
</section>
