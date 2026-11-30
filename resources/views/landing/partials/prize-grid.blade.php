{{-- El más escaso primero (suele ser el premio mayor) y destacado. --}}
<ul class="lp-prizes">
    @foreach($campaign->prizes->sortBy('total_quantity')->values() as $prize)
        <li @class(['lp-prize', 'lp-prize-featured' => $loop->first && $loop->count > 1])>
            @if($prize->image_path)
                <img src="{{ Storage::disk('public')->url($prize->image_path) }}" alt="" class="lp-prize-img" loading="lazy">
            @else
                <span class="lp-prize-icon" aria-hidden="true">🎁</span>
            @endif
            <p class="lp-prize-name">{{ $prize->name }}</p>
            @if($prize->description)<p class="lp-prize-desc">{{ $prize->description }}</p>@endif
            <p class="lp-prize-qty">{{ number_format($prize->total_quantity, 0, ',', '.') }} {{ $prize->total_quantity === 1 ? 'premio' : 'premios' }}</p>
        </li>
    @endforeach
</ul>
