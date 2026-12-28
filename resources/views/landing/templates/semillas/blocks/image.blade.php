@if(!empty($data['image']))
<figure class="lp-section lp-figure ss-figure">
    <img src="{{ \App\Landing\Media::url($data['image']) }}" alt="{{ $data['alt'] ?? '' }}" loading="lazy">
    @if(!empty($data['caption']))<figcaption class="lp-muted">{{ $data['caption'] }}</figcaption>@endif
</figure>
@endif
