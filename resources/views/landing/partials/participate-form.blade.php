{{--
    Formulario de registro / participación. Compartido por TODAS las plantillas: la lógica,
    el captcha y las preguntas personalizadas viven aquí; la plantilla solo le da estilo
    (clases lp-*) y lo envuelve en su bloque "participate".

    Errores: resumen arriba (role=alert) + mensaje junto a cada campo (aria-invalid y
    aria-describedby) + foco en el primer campo inválido. El controlador vuelve a #participar.
--}}
@php
    $isCode = $campaign->activation_method === \App\Enums\ActivationMethod::PrintedCode;
    // Atributos ARIA de un campo con error.
    $aria = fn (string $field) => $errors->has($field) ? 'aria-invalid="true" aria-describedby="'.$field.'-error"' : '';
@endphp

@if($errors->any())
    <div class="lp-error-summary" role="alert" id="form-errors" tabindex="-1">
        <p><strong>Revisá {{ $errors->count() === 1 ? 'este dato' : 'estos datos' }}:</strong></p>
        <ul>
            @foreach($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                (document.querySelector('#participar [aria-invalid="true"]') || document.getElementById('form-errors'))?.focus()
            })
        </script>
    @endpush
@endif

@if(!$campaign->isOpen())
    <p class="lp-h3">{{ $tx('closed') }}</p>
@elseif(!$participant)
    <h2 class="lp-h2">{{ $tx('register_title') }}</h2>
    <p class="lp-muted">{{ $tx('register_lead') }}</p>
    <form method="POST" action="{{ route('campaign.register', $campaign) }}" class="lp-form" novalidate>
        @csrf
        <p class="lp-hint">{{ $tx('required_hint') }}</p>
        <div class="lp-group">
            <label class="lp-label" for="full_name">{{ $tx('label_name') }} <span class="lp-req">*</span></label>
            <input id="full_name" name="full_name" value="{{ old('full_name') }}" class="lp-field" autocomplete="name" required {!! $aria('full_name') !!}>
            @error('full_name')<p class="lp-field-error" id="full_name-error">{{ $message }}</p>@enderror
        </div>
        <div class="lp-group" x-data="{ type: @js(old('id_type', 'cedula_fisica')) }">
            <label class="lp-label" for="id_number">{{ $tx('label_id') }} <span class="lp-req">*</span></label>
            <div class="lp-row">
                <select name="id_type" class="lp-field lp-field-compact" aria-label="Tipo de identificación" x-model="type">
                    <option value="cedula_fisica" @selected(old('id_type') === 'cedula_fisica')>Cédula</option>
                    <option value="dimex" @selected(old('id_type') === 'dimex')>DIMEX</option>
                    <option value="pasaporte" @selected(old('id_type') === 'pasaporte')>Pasaporte</option>
                </select>
                {{-- Teclado numérico para cédula y DIMEX; el pasaporte lleva letras. --}}
                <input id="id_number" name="id_number" value="{{ old('id_number') }}" class="lp-field" inputmode="numeric" :inputmode="type === 'pasaporte' ? 'text' : 'numeric'" autocomplete="off" placeholder="Ej.: 102345678" aria-describedby="id_number-hint{{ $errors->has('id_number') ? ' id_number-error' : '' }}" @if($errors->has('id_number')) aria-invalid="true" @endif required>
            </div>
            <p class="lp-hint" id="id_number-hint">{{ $tx('id_hint') }}</p>
            @error('id_number')<p class="lp-field-error" id="id_number-error">{{ $message }}</p>@enderror
        </div>
        <div class="lp-group">
            <label class="lp-label" for="email">{{ $tx('label_email') }} <span class="lp-req">*</span></label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" class="lp-field" autocomplete="email" inputmode="email" required {!! $aria('email') !!}>
            @error('email')<p class="lp-field-error" id="email-error">{{ $message }}</p>@enderror
        </div>
        <div class="lp-group">
            <label class="lp-label" for="phone">{{ $tx('label_phone') }} <span class="lp-optional">{{ $tx('optional') }}</span></label>
            <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" class="lp-field" autocomplete="tel" inputmode="tel" {!! $aria('phone') !!}>
            @error('phone')<p class="lp-field-error" id="phone-error">{{ $message }}</p>@enderror
        </div>

        @include('landing.partials.custom-fields', ['fields' => $registrationFields])

        <div class="lp-group">
            {{-- El enlace va FUERA del label: tocar el texto marca la casilla, no abre otra pestaña. --}}
            <label class="lp-check"><input type="checkbox" name="accept_terms" value="1" required @checked(old('accept_terms')) {!! $aria('accept_terms') !!}>
                <span>{{ $tx('accept_terms') }} <span class="lp-req">*</span></span></label>
            <a href="{{ route('campaign.terms', $campaign) }}" target="_blank" rel="noopener" class="lp-link lp-check-link">{{ $tx('read_terms') }} <span class="lp-optional">(se abren en otra pestaña)</span></a>
            @error('accept_terms')<p class="lp-field-error" id="accept_terms-error">{{ $message }}</p>@enderror
        </div>
        <label class="lp-check"><input type="checkbox" name="marketing_opt_in" value="1" @checked(old('marketing_opt_in'))>
            <span>{{ $tx('marketing') }} <span class="lp-optional">{{ $tx('optional') }}</span></span></label>

        @include('landing.partials.captcha')
        <button class="lp-btn lp-btn-block">{{ $tx('register_button') }}</button>
    </form>
@else
    <h2 class="lp-h2">{{ $tx('greeting', null, null, ['nombre' => \Illuminate\Support\Str::before($participant->full_name.' ', ' ')]) }}</h2>
    <form method="POST" action="{{ route('campaign.participate', $campaign) }}" enctype="multipart/form-data" class="lp-form" novalidate>
        @csrf
        @if($isCode)
            @php($codeInvalid = $errors->has('code') || $errors->has('activation'))
            <div class="lp-group">
                <label class="lp-label" for="code">{{ $tx('label_code') }} <span class="lp-req">*</span></label>
                <input id="code" name="code" value="{{ old('code') }}" class="lp-field lp-field-code" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="XXXX-XXXX-XX" required
                       aria-describedby="code-hint{{ $codeInvalid ? ' code-error' : '' }}" @if($codeInvalid) aria-invalid="true" @endif>
                <p class="lp-hint" id="code-hint">{{ $tx('code_hint') }}</p>
                @if($codeInvalid)<p class="lp-field-error" id="code-error">{{ $errors->first('code') ?: $errors->first('activation') }}</p>@endif
            </div>
        @else
            @php($numberInvalid = $errors->has('invoice_number') || $errors->has('activation'))
            <div class="lp-group">
                <label class="lp-label" for="invoice_number">{{ $tx('label_invoice') }} <span class="lp-req">*</span></label>
                <input id="invoice_number" name="invoice_number" value="{{ old('invoice_number') }}" class="lp-field" autocomplete="off" required
                       @if($numberInvalid) aria-invalid="true" aria-describedby="invoice_number-error" @endif>
                @if($numberInvalid)<p class="lp-field-error" id="invoice_number-error">{{ $errors->first('invoice_number') ?: $errors->first('activation') }}</p>@endif
            </div>
            <div class="lp-group">
                <label class="lp-label" for="invoice_photo">{{ $tx('label_photo') }} <span class="lp-req">*</span></label>
                {{-- Sin capture="environment": así se puede elegir de la galería o un PDF (la factura
                     electrónica suele llegar por correo). El sistema igual ofrece la cámara. --}}
                <label class="lp-file" x-data="{ name: '', preview: null }">
                    <input id="invoice_photo" type="file" name="invoice_photo" accept="image/*,application/pdf" required
                           aria-describedby="invoice_photo-hint{{ $errors->has('invoice_photo') ? ' invoice_photo-error' : '' }}" @if($errors->has('invoice_photo')) aria-invalid="true" @endif
                           @change="let f = $event.target.files[0]; name = f?.name ?? ''; preview = f && f.type.startsWith('image/') ? URL.createObjectURL(f) : null">
                    <img x-show="preview" :src="preview" alt="" class="lp-file-preview" x-cloak>
                    <span class="lp-file-icon" aria-hidden="true" x-show="! preview">📷</span>
                    <span class="lp-file-text" x-text="name || {{ \Illuminate\Support\Js::from($tx('photo_button')) }}">{{ $tx('photo_button') }}</span>
                </label>
                <p class="lp-hint" id="invoice_photo-hint">{{ $tx('photo_hint') }}</p>
                @error('invoice_photo')<p class="lp-field-error" id="invoice_photo-error">{{ $message }}</p>@enderror
            </div>
            <details class="lp-more" @if($errors->hasAny(['purchase_date', 'amount', 'store_name']) || old('amount') || old('purchase_date') || old('store_name')) open @endif>
                <summary>{{ $tx('invoice_more') }}</summary>
                <div class="lp-form">
                    <div class="lp-row">
                        <div class="lp-group"><label class="lp-label" for="purchase_date">{{ $tx('label_date') }}</label><input id="purchase_date" type="date" name="purchase_date" value="{{ old('purchase_date') }}" class="lp-field" {!! $aria('purchase_date') !!}>@error('purchase_date')<p class="lp-field-error" id="purchase_date-error">{{ $message }}</p>@enderror</div>
                        <div class="lp-group"><label class="lp-label" for="amount">{{ $tx('label_amount') }}</label><input id="amount" type="number" step="0.01" inputmode="decimal" name="amount" value="{{ old('amount') }}" class="lp-field" {!! $aria('amount') !!}>@error('amount')<p class="lp-field-error" id="amount-error">{{ $message }}</p>@enderror</div>
                    </div>
                    <div class="lp-group"><label class="lp-label" for="store_name">{{ $tx('label_store') }}</label><input id="store_name" name="store_name" value="{{ old('store_name') }}" class="lp-field" {!! $aria('store_name') !!}>@error('store_name')<p class="lp-field-error" id="store_name-error">{{ $message }}</p>@enderror</div>
                </div>
            </details>
        @endif

        @include('landing.partials.custom-fields', ['fields' => $entryFields])

        @include('landing.partials.captcha')
        <button class="lp-btn lp-btn-block">{{ $tx('participate_button') }}</button>
    </form>
@endif
