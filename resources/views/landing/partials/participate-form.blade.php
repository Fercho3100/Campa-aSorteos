{{--
    Formulario de registro / participación. Compartido por TODAS las plantillas: la lógica,
    el captcha y las preguntas personalizadas viven aquí; la plantilla solo le da estilo
    (clases lp-*) y lo envuelve en su bloque "participate".
--}}
@if(!$campaign->isOpen())
    <p class="lp-h3">La promoción no está activa en este momento.</p>
@elseif(!$participant)
    <h2 class="lp-h2">Registrate para participar</h2>
    <p class="lp-muted">Solo la primera vez. Después ingresás tus {{ $campaign->activation_method === \App\Enums\ActivationMethod::PrintedCode ? 'códigos' : 'facturas' }} directo.</p>
    <form method="POST" action="{{ route('campaign.register', $campaign) }}" class="lp-form" novalidate>
        @csrf
        <div class="lp-group">
            <label class="lp-label" for="full_name">Nombre completo <span class="lp-req">*</span></label>
            <input id="full_name" name="full_name" value="{{ old('full_name') }}" class="lp-field" autocomplete="name" required>
        </div>
        <div class="lp-group">
            <label class="lp-label" for="id_number">Identificación <span class="lp-req">*</span></label>
            <div class="lp-row">
                <select name="id_type" class="lp-field lp-field-compact" aria-label="Tipo de identificación">
                    <option value="cedula_fisica" @selected(old('id_type') === 'cedula_fisica')>Cédula</option>
                    <option value="dimex" @selected(old('id_type') === 'dimex')>DIMEX</option>
                    <option value="pasaporte" @selected(old('id_type') === 'pasaporte')>Pasaporte</option>
                </select>
                <input id="id_number" name="id_number" value="{{ old('id_number') }}" class="lp-field" inputmode="numeric" autocomplete="off" placeholder="1-2345-6789" required>
            </div>
        </div>
        <div class="lp-group">
            <label class="lp-label" for="email">Correo <span class="lp-req">*</span></label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" class="lp-field" autocomplete="email" inputmode="email" required>
        </div>
        <div class="lp-group">
            <label class="lp-label" for="phone">Teléfono <span class="lp-optional">(opcional)</span></label>
            <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" class="lp-field" autocomplete="tel" inputmode="tel">
        </div>

        @include('landing.partials.custom-fields', ['fields' => $registrationFields])

        <label class="lp-check"><input type="checkbox" name="accept_terms" value="1" required @checked(old('accept_terms'))>
            <span>Acepto las <a href="{{ route('campaign.terms', $campaign) }}" target="_blank" class="lp-link">bases y condiciones</a>. <span class="lp-req">*</span></span></label>
        <label class="lp-check"><input type="checkbox" name="marketing_opt_in" value="1" @checked(old('marketing_opt_in'))>
            <span>Quiero recibir novedades y promociones de {{ $campaign->brand?->name }}. <span class="lp-optional">(opcional)</span></span></label>

        @include('landing.partials.captcha')
        @if($errors->any())<p class="lp-error" role="alert">{{ $errors->first() }}</p>@endif
        <button class="lp-btn lp-btn-block">Continuar</button>
    </form>
@else
    <h2 class="lp-h2">¡Hola, {{ \Illuminate\Support\Str::before($participant->full_name.' ', ' ') }}!</h2>
    <form method="POST" action="{{ route('campaign.participate', $campaign) }}" enctype="multipart/form-data" class="lp-form" novalidate>
        @csrf
        @if($campaign->activation_method === \App\Enums\ActivationMethod::PrintedCode)
            <div class="lp-group">
                <label class="lp-label" for="code">Código del empaque</label>
                <input id="code" name="code" value="{{ old('code') }}" class="lp-field lp-field-code" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="XXXX-XXXX-XX" required>
                <p class="lp-hint">Lo encontrás impreso dentro del empaque.</p>
            </div>
        @else
            <div class="lp-group">
                <label class="lp-label" for="invoice_number">Número de factura <span class="lp-req">*</span></label>
                <input id="invoice_number" name="invoice_number" value="{{ old('invoice_number') }}" class="lp-field" autocomplete="off" required>
            </div>
            <div class="lp-group">
                <span class="lp-label">Foto de la factura <span class="lp-req">*</span></span>
                <label class="lp-file" x-data="{ name: '' }">
                    <input type="file" name="invoice_photo" accept="image/*,application/pdf" capture="environment" required
                           @change="name = $event.target.files[0]?.name ?? ''">
                    <span class="lp-file-icon" aria-hidden="true">📷</span>
                    <span class="lp-file-text" x-text="name || 'Tomar o elegir foto'">Tomar o elegir foto</span>
                </label>
                <p class="lp-hint">Que se lean el número, la fecha y el comercio.</p>
            </div>
            <details class="lp-more">
                <summary>Agregar fecha, monto y comercio (opcional)</summary>
                <div class="lp-form">
                    <div class="lp-row">
                        <div class="lp-group"><label class="lp-label" for="purchase_date">Fecha de compra</label><input id="purchase_date" type="date" name="purchase_date" value="{{ old('purchase_date') }}" class="lp-field"></div>
                        <div class="lp-group"><label class="lp-label" for="amount">Monto (₡)</label><input id="amount" type="number" step="0.01" inputmode="decimal" name="amount" value="{{ old('amount') }}" class="lp-field"></div>
                    </div>
                    <div class="lp-group"><label class="lp-label" for="store_name">Comercio</label><input id="store_name" name="store_name" value="{{ old('store_name') }}" class="lp-field"></div>
                </div>
            </details>
        @endif

        @include('landing.partials.custom-fields', ['fields' => $entryFields])

        @include('landing.partials.captcha')
        @if($errors->any())<p class="lp-error" role="alert">{{ $errors->first() }}</p>@endif
        <button class="lp-btn lp-btn-block">Participar</button>
    </form>
@endif
