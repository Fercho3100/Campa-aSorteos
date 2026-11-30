<section class="lp-hero">
    @php($image = $data['image'] ?? ($campaign->branding['hero_image'] ?? null))
    @if($image)
        <img src="{{ Storage::disk('public')->url($image) }}" alt="" class="lp-hero-img">
    @endif
    <h1 class="lp-h1">{{ $data['title'] ?? $campaign->name }}</h1>
    @if(!empty($data['subtitle']))<p class="lp-lead">{{ $data['subtitle'] }}</p>@endif
    @include('landing.partials.dates')
    <a href="#participar" class="lp-btn">¡Quiero participar!</a>
</section>
