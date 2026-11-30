<ul class="grid grid-cols-2 gap-3">
    @foreach($campaign->prizes as $prize)
        <li class="bg-white rounded-xl p-3 shadow-sm">
            @if($prize->image_path)<img src="{{ Storage::disk('public')->url($prize->image_path) }}" alt="" class="rounded-lg mb-2">@endif
            <p class="font-semibold">{{ $prize->name }}</p>
            @if($prize->description)<p class="text-sm text-zinc-600">{{ $prize->description }}</p>@endif
            <p class="text-sm text-zinc-500">{{ $prize->total_quantity }} disponibles</p>
        </li>
    @endforeach
</ul>
