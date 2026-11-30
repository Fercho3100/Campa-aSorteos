<section class="space-y-3">
    @if(!empty($data['image']))
        <img src="{{ Storage::disk('public')->url($data['image']) }}" alt="" class="w-full rounded-2xl">
    @endif
    <h1 class="text-3xl font-bold text-brand">{{ $data['title'] ?? $campaign->name }}</h1>
    @if(!empty($data['subtitle']))<p class="text-lg text-zinc-700">{{ $data['subtitle'] }}</p>@endif
    @include('landing.partials.dates')
</section>
