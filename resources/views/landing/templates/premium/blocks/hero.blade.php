{{-- Portada premium: marco con esquinas, emblema circular (o la foto de portada en arco) y CTA. --}}
@php
    $image = $data['image'] ?? ($campaign->branding['hero_image'] ?? null);
    $brandName = $campaign->brand?->name;
    $ringBase = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::limit($brandName ?: $campaign->name, 28, '')).'  ✦  '.$campaign->starts_at->timezone($campaign->timezone)->year.'  ✦  ';
    $ring = mb_strlen($ringBase) <= 26 ? str_repeat($ringBase, 2) : $ringBase;
@endphp
<section class="lp-hero pm-hero {{ $image ? 'pm-hero--image' : 'pm-hero--plain' }}">
    <span class="pm-corner pm-corner--tl" aria-hidden="true"></span>
    <span class="pm-corner pm-corner--tr" aria-hidden="true"></span>
    <span class="pm-corner pm-corner--bl" aria-hidden="true"></span>
    <span class="pm-corner pm-corner--br" aria-hidden="true"></span>

    <div class="pm-hero-visual">
        @if($image)
            <div class="pm-arch">
                <img src="{{ Storage::disk('public')->url($image) }}" alt="" class="lp-hero-img">
            </div>
        @else
            <svg class="pm-emblem" viewBox="0 0 300 300" aria-hidden="true" focusable="false">
                <defs>
                    <path id="pm-ring-path" d="M150,150 m0,-114 a114,114 0 1,1 -0.01,0"/>
                    <radialGradient id="pm-emblem-glow" cx="50%" cy="50%" r="50%">
                        <stop offset="0" stop-color="currentColor" stop-opacity=".22"/>
                        <stop offset="1" stop-color="currentColor" stop-opacity="0"/>
                    </radialGradient>
                </defs>
                <circle cx="150" cy="150" r="96" fill="url(#pm-emblem-glow)"/>
                <circle cx="150" cy="150" r="147" fill="none" stroke="currentColor" stroke-width=".8"/>
                <circle cx="150" cy="150" r="141" fill="none" stroke="currentColor" stroke-width=".5" opacity=".55"/>
                <g class="pm-emblem-ticks" stroke="currentColor" stroke-width=".8" opacity=".7">
                    @for($i = 0; $i < 72; $i++)
                        <line x1="150" y1="{{ $i % 6 === 0 ? 11 : 14 }}" x2="150" y2="18" transform="rotate({{ $i * 5 }} 150 150)"/>
                    @endfor
                </g>
                <g class="pm-emblem-ring">
                    <text class="pm-emblem-text" fill="currentColor"><textPath href="#pm-ring-path" textLength="712" lengthAdjust="spacing">{{ $ring }}</textPath></text>
                </g>
                <circle cx="150" cy="150" r="98" fill="none" stroke="currentColor" stroke-width=".8"/>
                <circle cx="150" cy="150" r="92" fill="none" stroke="currentColor" stroke-width=".4" stroke-dasharray="1 4" opacity=".8"/>
                <g class="pm-emblem-star" fill="currentColor">
                    <path d="M150 92 L157 143 L208 150 L157 157 L150 208 L143 157 L92 150 L143 143 Z"/>
                    <path d="M150 118 L154 146 L182 150 L154 154 L150 182 L146 154 L118 150 L146 146 Z" transform="rotate(45 150 150)" opacity=".6"/>
                </g>
            </svg>
        @endif
    </div>

    <div class="pm-hero-copy">
        @if($brandName)
            <p class="pm-eyebrow"><span>{{ $brandName }} presenta</span></p>
        @endif
        <h1 class="lp-h1 pm-hero-title">{{ $data['title'] ?? $campaign->name }}</h1>
        <span class="pm-divider" aria-hidden="true"><svg viewBox="0 0 24 24" width="12" height="12"><path d="M12 0 L14 10 L24 12 L14 14 L12 24 L10 14 L0 12 L10 10 Z" fill="currentColor"/></svg></span>
        @if(!empty($data['subtitle']))<p class="lp-lead pm-hero-lead">{{ $data['subtitle'] }}</p>@endif
        @include('landing.partials.dates')
        <div class="pm-hero-actions">
            <a href="#participar" class="lp-btn pm-btn-shine">Quiero participar</a>
        </div>
    </div>
</section>
