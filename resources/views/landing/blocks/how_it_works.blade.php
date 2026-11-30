<section>
    <h2 class="text-xl font-semibold mb-3">{{ $data['title'] ?? '¿Cómo participar?' }}</h2>
    <ol class="space-y-2">
        @foreach(($data['steps'] ?? []) as $i => $step)
            <li class="flex gap-3 items-start bg-white rounded-xl p-3 shadow-sm">
                <span class="shrink-0 w-7 h-7 rounded-full bg-brand text-white grid place-items-center text-sm font-bold">{{ $loop->iteration }}</span>
                <span>{{ is_array($step) ? ($step['text'] ?? '') : $step }}</span>
            </li>
        @endforeach
    </ol>
</section>
