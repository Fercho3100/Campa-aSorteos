@if($campaign->prizes->isNotEmpty())
@php($topId = $campaign->prizes->count() > 1 ? spl_object_id($campaign->prizes->sortBy('total_quantity')->first()) : null)
<section class="fi-section fi-wide fi-prizes">
    <header class="fi-head">
        <span class="fi-sticker">{{ $tx('kicker', 'Premios', $data) }}</span>
        <h2 class="lp-h2">{{ $data['title'] ?? 'Premios' }}</h2>
        @if(!empty($data['text']))<p class="fi-head-text">{{ $data['text'] }}</p>@endif
    </header>
    <ul class="lp-prizes fi-prize-list">
        @foreach($campaign->prizes as $prize)
            @php($isTop = $topId === spl_object_id($prize))
            <li class="lp-prize fi-prize {{ $isTop ? 'is-top' : '' }}">
                @if($isTop)<span class="fi-prize-flag">{{ $tx('top_prize', '¡Premio mayor!', $data) }}</span>@endif
                <div class="fi-prize-media">
                    @if($prize->image_path)
                        <img src="{{ Storage::disk('public')->url($prize->image_path) }}" alt="{{ $prize->name }}" class="lp-prize-img" loading="lazy">
                    @else
                        <span class="fi-prize-icon" aria-hidden="true">
                            <svg viewBox="0 0 48 48" width="44" height="44" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linejoin="round" stroke-linecap="round"><rect x="7" y="18" width="34" height="23" rx="3"/><rect x="4" y="11" width="40" height="8" rx="2.5"/><path d="M24 11v30"/><path d="M24 11c-3-6-12-7-12-2 0 3 6 2 12 2zM24 11c3-6 12-7 12-2 0 3-6 2-12 2z"/></svg>
                        </span>
                    @endif
                    <span class="fi-prize-qty"><strong>{{ number_format($prize->total_quantity, 0, ',', '.') }}</strong> {{ $prize->total_quantity === 1 ? $tx('prize_one') : $tx('prize_many') }}</span>
                </div>
                <p class="lp-prize-name">{{ $prize->name }}</p>
                @if($prize->description)<p class="lp-prize-desc">{{ $prize->description }}</p>@endif
            </li>
        @endforeach
    </ul>
</section>
@endif
