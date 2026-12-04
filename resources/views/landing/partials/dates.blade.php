<p class="lp-dates">
    {{ $tx('dates', null, null, [
        'inicio' => $campaign->starts_at->timezone($campaign->timezone)->isoFormat('D [de] MMMM'),
        'fin' => $campaign->ends_at->timezone($campaign->timezone)->isoFormat('D [de] MMMM [de] YYYY'),
    ]) }}
</p>
