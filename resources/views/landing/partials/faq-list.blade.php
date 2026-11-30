<div class="lp-faq">
    @foreach($campaign->faq ?? [] as $item)
        <details class="lp-faq-item">
            <summary>{{ $item['question'] ?? '' }}</summary>
            <div class="lp-faq-answer">{!! nl2br(e($item['answer'] ?? '')) !!}</div>
        </details>
    @endforeach
</div>
