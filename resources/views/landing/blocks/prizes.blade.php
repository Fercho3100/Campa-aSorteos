<section>
    <h2 class="text-xl font-semibold mb-1">{{ $data['title'] ?? 'Premios' }}</h2>
    @if(!empty($data['text']))<p class="text-zinc-600 mb-3">{{ $data['text'] }}</p>@endif
    @include('landing.partials.prize-grid')
</section>
