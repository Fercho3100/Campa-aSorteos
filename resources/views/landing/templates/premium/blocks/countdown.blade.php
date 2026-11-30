{{-- Cuenta regresiva: cifras serif separadas por filetes. --}}
@php($target = ($campaign->draw_at && ($data['target'] ?? 'end') === 'draw') ? $campaign->draw_at : $campaign->ends_at)
<section class="lp-countdown pm-countdown" x-data="countdown({{ $target->getTimestamp() * 1000 }})">
    <p class="lp-countdown-title pm-eyebrow"><span>{{ $data['title'] ?? 'La promoción termina en' }}</span></p>
    <div class="lp-countdown-grid pm-countdown-grid" role="timer" aria-live="off">
        <div><strong x-text="d">–</strong><span>días</span></div>
        <div><strong x-text="h">–</strong><span>horas</span></div>
        <div><strong x-text="m">–</strong><span>min</span></div>
        <div><strong x-text="s">–</strong><span>seg</span></div>
    </div>
    <noscript><p class="lp-muted">Hasta el {{ $target->timezone($campaign->timezone)->isoFormat('D [de] MMMM') }}</p></noscript>
</section>
