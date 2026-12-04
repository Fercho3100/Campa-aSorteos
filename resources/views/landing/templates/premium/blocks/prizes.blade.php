{{-- Premios: el más exclusivo (menor cantidad) se destaca; el resto, en una lista fina. --}}
@if($campaign->prizes->isNotEmpty())
@php
    $sorted = $campaign->prizes->sortBy('total_quantity')->values();
    $top = $sorted->first();
    $rest = $sorted->slice(1);
    $roman = ['II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
    $qty = fn ($p) => $p->total_quantity === 1 ? $tx('prize_single', 'Premio único') : number_format($p->total_quantity, 0, ',', '.').' '.$tx('prize_many');
@endphp
<section id="premios" class="lp-section pm-section pm-prizes">
    <header class="pm-head">
        <p class="pm-eyebrow"><span>{{ $tx('kicker', 'Los premios', $data) }}</span></p>
        <h2 class="lp-h2">{{ $data['title'] ?? 'Premios' }}</h2>
        @if(!empty($data['text']))<p class="lp-muted pm-head-text">{{ $data['text'] }}</p>@endif
    </header>

    <article class="pm-feature">
        <div class="pm-feature-visual">
            @if($top->image_path)
                <img src="{{ Storage::disk('public')->url($top->image_path) }}" alt="{{ $top->name }}" loading="lazy">
            @else
                <svg class="pm-medal" viewBox="0 0 200 200" aria-hidden="true" focusable="false">
                    <circle cx="100" cy="100" r="96" fill="none" stroke="currentColor" stroke-width=".8"/>
                    <circle cx="100" cy="100" r="88" fill="none" stroke="currentColor" stroke-width=".4" stroke-dasharray="1 4"/>
                    <circle cx="100" cy="100" r="64" fill="none" stroke="currentColor" stroke-width=".8"/>
                    <path d="M100 52 L106 94 L148 100 L106 106 L100 148 L94 106 L52 100 L94 94 Z" fill="currentColor"/>
                    <path d="M100 76 L103 97 L124 100 L103 103 L100 124 L97 103 L76 100 L97 97 Z" fill="currentColor" opacity=".55" transform="rotate(45 100 100)"/>
                </svg>
            @endif
        </div>
        <div class="pm-feature-body">
            <p class="pm-kicker">{{ $tx('top_prize', 'El premio mayor', $data) }}</p>
            <h3 class="pm-feature-name">{{ $top->name }}</h3>
            @if($top->description)<p class="pm-feature-desc">{{ $top->description }}</p>@endif
            <p class="pm-qty">{{ $qty($top) }}</p>
        </div>
    </article>

    @if($rest->isNotEmpty())
        <ul class="pm-prize-list">
            @foreach($rest as $prize)
                <li class="pm-prize">
                    @if($prize->image_path)
                        <img src="{{ Storage::disk('public')->url($prize->image_path) }}" alt="{{ $prize->name }}" class="pm-prize-img" loading="lazy">
                    @else
                        <span class="pm-prize-num" aria-hidden="true">{{ $roman[$loop->index] ?? '' }}</span>
                    @endif
                    <div class="pm-prize-body">
                        <p class="pm-prize-name">{{ $prize->name }}</p>
                        @if($prize->description)<p class="pm-prize-desc">{{ $prize->description }}</p>@endif
                    </div>
                    <p class="pm-qty">{{ $qty($prize) }}</p>
                </li>
            @endforeach
        </ul>
    @endif
</section>
@endif
