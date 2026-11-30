{{-- Renderiza preguntas personalizadas (App\Support\CustomFields). Espera $fields. --}}
@foreach($fields as $f)
    @php($name = "answers[{$f['key']}]")
    @php($old = old("answers.{$f['key']}"))
    <div>
        @if($f['type'] !== 'boolean')
            <label class="label">{{ $f['label'] }} @if(!empty($f['required']))<span class="text-red-600">*</span>@endif</label>
        @endif

        @switch($f['type'])
            @case('textarea')
                <textarea name="{{ $name }}" class="field" rows="3">{{ $old }}</textarea>
                @break
            @case('select')
                <select name="{{ $name }}" class="field">
                    <option value="">Seleccioná…</option>
                    @foreach($f['options'] ?? [] as $opt)
                        <option value="{{ $opt }}" @selected($old === $opt)>{{ $opt }}</option>
                    @endforeach
                </select>
                @break
            @case('radio')
                <div class="space-y-1">
                    @foreach($f['options'] ?? [] as $opt)
                        <label class="flex gap-2 items-center"><input type="radio" name="{{ $name }}" value="{{ $opt }}" @checked($old === $opt)> {{ $opt }}</label>
                    @endforeach
                </div>
                @break
            @case('checkboxes')
                <div class="space-y-1">
                    @foreach($f['options'] ?? [] as $opt)
                        <label class="flex gap-2 items-center"><input type="checkbox" name="{{ $name }}[]" value="{{ $opt }}" @checked(in_array($opt, (array) $old))> {{ $opt }}</label>
                    @endforeach
                </div>
                @break
            @case('boolean')
                <label class="flex gap-2 items-center"><input type="checkbox" name="{{ $name }}" value="1" @checked($old)> {{ $f['label'] }}</label>
                @break
            @default
                <input type="{{ in_array($f['type'], ['number','email','date']) ? $f['type'] : 'text' }}" name="{{ $name }}" value="{{ $old }}" class="field">
        @endswitch

        @if(!empty($f['help']))<p class="text-xs text-zinc-500 mt-1">{{ $f['help'] }}</p>@endif
        @error("answers.{$f['key']}")<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
    </div>
@endforeach
