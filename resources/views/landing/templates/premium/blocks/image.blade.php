@if(!empty($data['image']))
<figure class="lp-section lp-figure pm-figure">
    <div class="pm-figure-frame">
        <img src="{{ \App\Landing\Media::url($data['image']) }}" alt="{{ $data['alt'] ?? '' }}" loading="lazy">
    </div>
    @if(!empty($data['caption']))<figcaption class="lp-muted">{{ $data['caption'] }}</figcaption>@endif
</figure>
@endif
