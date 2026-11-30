<p class="text-zinc-600">
    Del {{ $campaign->starts_at->timezone($campaign->timezone)->isoFormat('D [de] MMMM') }}
    al {{ $campaign->ends_at->timezone($campaign->timezone)->isoFormat('D [de] MMMM [de] YYYY') }}.
</p>
