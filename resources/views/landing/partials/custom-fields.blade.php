{{-- Renderiza preguntas personalizadas (App\Support\CustomFields). Espera $fields. --}}
@foreach($fields as $f)
    @php($name = "answers[{$f['key']}]")
    @php($id = 'q_'.$f['key'])
    @php($old = old("answers.{$f['key']}"))
    <div class="lp-group">
        @if(in_array($f['type'], ['radio', 'checkboxes'], true))
            <fieldset>
                <legend class="lp-label">{{ $f['label'] }} @if(!empty($f['required']))<span class="lp-req">*</span>@endif</legend>
                <div class="lp-options">
                    @foreach($f['options'] ?? [] as $opt)
                        <label class="lp-option">
                            @if($f['type'] === 'radio')
                                <input type="radio" name="{{ $name }}" value="{{ $opt }}" @checked($old === $opt)>
                            @else
                                <input type="checkbox" name="{{ $name }}[]" value="{{ $opt }}" @checked(in_array($opt, (array) $old))>
                            @endif
                            <span>{{ $opt }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
        @elseif($f['type'] === 'boolean')
            <label class="lp-check"><input type="checkbox" name="{{ $name }}" value="1" @checked($old)> <span>{{ $f['label'] }}</span></label>
        @else
            <label class="lp-label" for="{{ $id }}">{{ $f['label'] }} @if(!empty($f['required']))<span class="lp-req">*</span>@endif</label>
            @switch($f['type'])
                @case('textarea')
                    <textarea id="{{ $id }}" name="{{ $name }}" class="lp-field" rows="3" @error("answers.{$f['key']}") aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror>{{ $old }}</textarea>
                    @break
                @case('select')
                    <select id="{{ $id }}" name="{{ $name }}" class="lp-field" @error("answers.{$f['key']}") aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror>
                        <option value="">Seleccioná…</option>
                        @foreach($f['options'] ?? [] as $opt)
                            <option value="{{ $opt }}" @selected($old === $opt)>{{ $opt }}</option>
                        @endforeach
                    </select>
                    @break
                @default
                    <input id="{{ $id }}" type="{{ in_array($f['type'], ['number','email','date']) ? $f['type'] : 'text' }}" name="{{ $name }}" value="{{ $old }}" class="lp-field" @error("answers.{$f['key']}") aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror>
            @endswitch
        @endif

        @if(!empty($f['help']))<p class="lp-hint">{{ $f['help'] }}</p>@endif
        @error("answers.{$f['key']}")<p class="lp-field-error" id="{{ $id }}-error">{{ $message }}</p>@enderror
    </div>
@endforeach
