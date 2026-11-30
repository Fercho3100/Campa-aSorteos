@extends('landing.layout')

@section('content')
    {{-- HERO / contenido editable. TODO(fase 2): renderizar bloques de $campaign->content (Builder de Filament). --}}
    <section class="space-y-3">
        @if(!empty($campaign->branding['hero_image']))
            <img src="{{ Storage::disk('public')->url($campaign->branding['hero_image']) }}" alt="" class="w-full rounded-2xl">
        @endif
        <h1 class="text-3xl font-bold text-brand">{{ $campaign->name }}</h1>
        <p class="text-zinc-600">
            Del {{ $campaign->starts_at->timezone($campaign->timezone)->isoFormat('D [de] MMMM') }}
            al {{ $campaign->ends_at->timezone($campaign->timezone)->isoFormat('D [de] MMMM [de] YYYY') }}.
        </p>
    </section>

    @if($campaign->prizes->isNotEmpty())
        <section>
            <h2 class="text-xl font-semibold mb-3">Premios</h2>
            <ul class="grid grid-cols-2 gap-3">
                @foreach($campaign->prizes as $prize)
                    <li class="bg-white rounded-xl p-3 shadow-sm">
                        @if($prize->image_path)<img src="{{ Storage::disk('public')->url($prize->image_path) }}" alt="" class="rounded-lg mb-2">@endif
                        <p class="font-semibold">{{ $prize->name }}</p>
                        <p class="text-sm text-zinc-500">{{ $prize->total_quantity }} disponibles</p>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section id="participar" class="bg-white rounded-2xl p-5 shadow-sm space-y-4">
        @if(!$campaign->isOpen())
            <p class="font-semibold">La promoción no está activa en este momento.</p>
        @elseif(!$participant)
            <h2 class="text-xl font-semibold">1. Registrate</h2>
            <form method="POST" action="{{ route('campaign.register', $campaign) }}" class="space-y-3">
                @csrf
                <div><label class="label">Nombre completo *</label><input name="full_name" value="{{ old('full_name') }}" class="field" required></div>
                <div class="grid grid-cols-3 gap-2">
                    <select name="id_type" class="field col-span-1">
                        <option value="cedula_fisica">Cédula</option><option value="dimex">DIMEX</option><option value="pasaporte">Pasaporte</option>
                    </select>
                    <input name="id_number" value="{{ old('id_number') }}" placeholder="Número *" class="field col-span-2" required>
                </div>
                <div><label class="label">Correo *</label><input type="email" name="email" value="{{ old('email') }}" class="field" required></div>
                <div><label class="label">Teléfono</label><input name="phone" value="{{ old('phone') }}" class="field"></div>

                @include('landing.partials.custom-fields', ['fields' => $registrationFields])

                <label class="flex gap-2 items-start text-sm"><input type="checkbox" name="accept_terms" value="1" required>
                    <span>Acepto las <a href="{{ route('campaign.terms', $campaign) }}" target="_blank" class="underline">bases y condiciones</a>.</span></label>
                <label class="flex gap-2 items-start text-sm"><input type="checkbox" name="marketing_opt_in" value="1">
                    <span>Autorizo recibir información y publicidad de {{ $campaign->brand->name }}. (Opcional)</span></label>

                @if($errors->any())<div class="text-sm text-red-600">{{ $errors->first() }}</div>@endif
                <button class="btn">Continuar</button>
            </form>
        @else
            <h2 class="text-xl font-semibold">Hola, {{ \Illuminate\Support\Str::before($participant->full_name, ' ') }}</h2>
            <form method="POST" action="{{ route('campaign.participate', $campaign) }}" enctype="multipart/form-data" class="space-y-3">
                @csrf
                @if($campaign->activation_method === \App\Enums\ActivationMethod::PrintedCode)
                    <div>
                        <label class="label">Código del empaque</label>
                        <input name="code" value="{{ old('code') }}" class="field uppercase tracking-widest text-center text-lg" autocomplete="off" required>
                    </div>
                @else
                    <div><label class="label">Número de factura *</label><input name="invoice_number" value="{{ old('invoice_number') }}" class="field" required></div>
                    <div class="grid grid-cols-2 gap-2">
                        <div><label class="label">Fecha de compra</label><input type="date" name="purchase_date" value="{{ old('purchase_date') }}" class="field"></div>
                        <div><label class="label">Monto</label><input type="number" step="0.01" name="amount" value="{{ old('amount') }}" class="field"></div>
                    </div>
                    <div><label class="label">Comercio</label><input name="store_name" value="{{ old('store_name') }}" class="field"></div>
                    <div>
                        <label class="label">Foto de la factura *</label>
                        <input type="file" name="invoice_photo" accept="image/*,application/pdf" capture="environment" class="field" required>
                        <p class="text-xs text-zinc-500 mt-1">Que se lean el número, la fecha y el comercio.</p>
                    </div>
                @endif

                @include('landing.partials.custom-fields', ['fields' => $entryFields])

                @if($errors->any())<div class="text-sm text-red-600">{{ $errors->first() }}</div>@endif
                <button class="btn">Participar</button>
            </form>
        @endif
    </section>

    @if(!empty($campaign->faq))
        <section>
            <h2 class="text-xl font-semibold mb-3">Preguntas frecuentes</h2>
            @foreach($campaign->faq as $item)
                <details class="bg-white rounded-xl p-4 mb-2 shadow-sm">
                    <summary class="font-medium cursor-pointer">{{ $item['question'] ?? '' }}</summary>
                    <div class="mt-2 text-zinc-600">{!! nl2br(e($item['answer'] ?? '')) !!}</div>
                </details>
            @endforeach
        </section>
    @endif
@endsection
