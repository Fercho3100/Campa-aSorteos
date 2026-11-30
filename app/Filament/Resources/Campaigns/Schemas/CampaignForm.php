<?php

namespace App\Filament\Resources\Campaigns\Schemas;

use App\Enums\ActivationMethod;
use App\Enums\CampaignMode;
use App\Enums\CampaignStatus;
use App\Models\Campaign;
use App\Support\CampaignDomains;
use App\Support\CustomFieldKey;
use App\Support\CustomFields;
use BackedEnum;
use Closure;
use DateTimeZone;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

/**
 * Formulario de campaña. Solo configuración: ninguna regla de premios vive aquí
 * (las operaciones están en app/Actions y se llaman desde acciones del panel).
 */
class CampaignForm
{
    /** Tipos de pregunta que necesitan opciones. */
    private const CHOICE_TYPES = ['select', 'radio', 'checkboxes'];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('campaign')
                    ->persistTabInQueryString()
                    ->columnSpanFull()
                    ->tabs([
                        self::generalTab(),
                        self::rulesTab(),
                        self::landingTab(),
                        self::questionsTab(),
                    ]),
            ]);
    }

    /** El valor de un Select con enum puede llegar como enum o como string. */
    public static function is(mixed $value, BackedEnum $case): bool
    {
        return ($value instanceof BackedEnum ? $value->value : $value) === $case->value;
    }

    private static function timezone(Get $get): string
    {
        return $get('timezone') ?: 'America/Costa_Rica';
    }

    private static function generalTab(): Tab
    {
        return Tab::make('General')
            ->icon('heroicon-o-information-circle')
            ->columns(2)
            ->schema([
                TextInput::make('name')
                    ->label('Nombre')
                    ->required()
                    ->maxLength(150)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (Get $get, Set $set, ?string $state, ?Campaign $record) {
                        if (! $record && blank($get('slug'))) {
                            $set('slug', Str::slug((string) $state));
                        }
                    }),
                TextInput::make('slug')
                    ->label('Dirección pública')
                    ->prefix('/c/')
                    ->required()
                    ->maxLength(80)
                    ->alphaDash()
                    // El slug es único en toda la plataforma (es la URL pública).
                    ->unique(Campaign::class, 'slug', ignoreRecord: true)
                    ->helperText('Cambiarla con la campaña activa rompe los enlaces ya publicados.'),
                TextInput::make('custom_domain')
                    ->label('Dominio propio (opcional)')
                    ->placeholder('promo.tumarca.cr')
                    ->prefix('https://')
                    ->maxLength(253)
                    ->dehydrateStateUsing(fn (?string $state) => CampaignDomains::normalize($state))
                    // Se valida el valor normalizado (acepta "https://Promo.Marca.cr/" y lo guarda como "promo.marca.cr").
                    ->rule(fn (?Campaign $record) => function (string $attribute, $value, Closure $fail) use ($record) {
                        $domain = CampaignDomains::normalize($value);
                        if ($domain === null) {
                            return;
                        }
                        if (! preg_match(CampaignDomains::PATTERN, $domain)) {
                            $fail('Escribí solo el dominio, por ejemplo promo.tumarca.cr.');
                        } elseif ($domain === CampaignDomains::appHost()) {
                            $fail('Ese es el dominio de la plataforma.');
                        } elseif (Campaign::withoutGlobalScopes()->where('custom_domain', $domain)->whereKeyNot($record?->getKey())->exists()) {
                            $fail('Ese dominio ya lo usa otra campaña.');
                        }
                    })
                    ->helperText(fn () => 'Creá un registro CNAME de ese dominio hacia '.CampaignDomains::appHost().'. El certificado HTTPS se emite solo la primera vez que alguien entra.')
                    ->columnSpanFull(),
                Select::make('status')
                    ->label('Estado')
                    ->options(CampaignStatus::class)
                    ->default(CampaignStatus::Draft)
                    ->required()
                    ->rule(fn (?Campaign $record) => function (string $attribute, $value, Closure $fail) use ($record) {
                        // Sin bases publicadas nadie puede registrarse: no se activa.
                        if (self::is($value, CampaignStatus::Active) && ! $record?->currentTerms()->exists()) {
                            $fail('Publicá las bases (pestaña Bases) antes de activar la campaña.');
                        }
                    }),
                Select::make('timezone')
                    ->label('Zona horaria')
                    ->options(fn () => array_combine(
                        $zones = DateTimeZone::listIdentifiers(DateTimeZone::AMERICA),
                        $zones,
                    ))
                    ->searchable()
                    ->default('America/Costa_Rica')
                    ->required()
                    ->live(),
                DateTimePicker::make('starts_at')
                    ->label('Inicio')
                    ->seconds(false)
                    ->timezone(fn (Get $get) => self::timezone($get))
                    ->required(),
                DateTimePicker::make('ends_at')
                    ->label('Cierre')
                    ->seconds(false)
                    ->timezone(fn (Get $get) => self::timezone($get))
                    ->required()
                    ->after('starts_at'),
                Select::make('mode')
                    ->label('Modalidad')
                    ->options(CampaignMode::class)
                    ->required()
                    ->live()
                    // Cambiar de modalidad con participaciones registradas invalida la auditoría.
                    ->disabled(fn (?Campaign $record) => $record?->entries()->exists())
                    // Deshabilitado = no se guarda: ni manipulando el request se cambia con participaciones.
                    ->dehydrated(fn (?Campaign $record) => ! $record?->entries()->exists()),
                Select::make('activation_method')
                    ->label('Método de activación')
                    ->options(ActivationMethod::class)
                    ->default(ActivationMethod::PrintedCode)
                    ->required()
                    ->live()
                    ->disabled(fn (?Campaign $record) => $record?->entries()->exists())
                    // Deshabilitado = no se guarda: ni manipulando el request se cambia con participaciones.
                    ->dehydrated(fn (?Campaign $record) => ! $record?->entries()->exists()),
                Select::make('game_type')
                    ->label('Presentación del resultado')
                    ->options(['tombola' => 'Tómbola', 'ruleta' => 'Ruleta', 'raspadita' => 'Raspadita'])
                    ->default('tombola')
                    ->required()
                    ->helperText('Solo cambia la animación: el resultado siempre lo decide el servidor.'),
            ]);
    }

    private static function rulesTab(): Tab
    {
        return Tab::make('Reglas')
            ->icon('heroicon-o-scale')
            ->columns(2)
            ->schema([
                TextInput::make('win_probability')
                    ->label('Probabilidad de ganar')
                    ->numeric()
                    ->suffix('%')
                    ->minValue(0)
                    ->maxValue(100)
                    ->step(0.0001)
                    // Se muestra en % y se guarda como decimal (0.25 = 25 %).
                    ->formatStateUsing(fn ($state) => $state === null ? null : rtrim(rtrim(number_format((float) $state * 100, 4, '.', ''), '0'), '.'))
                    ->dehydrateStateUsing(fn ($state) => blank($state) ? null : round((float) $state / 100, 6))
                    ->visible(fn (Get $get) => self::is($get('mode'), CampaignMode::InstantWin))
                    ->required(fn (Get $get) => self::is($get('mode'), CampaignMode::InstantWin))
                    ->helperText('Además de la probabilidad, nunca se entregan más premios que el cupo del día.'),
                DateTimePicker::make('draw_at')
                    ->label('Fecha del sorteo')
                    ->seconds(false)
                    ->timezone(fn (Get $get) => self::timezone($get))
                    ->visible(fn (Get $get) => self::is($get('mode'), CampaignMode::ScheduledDraw))
                    ->required(fn (Get $get) => self::is($get('mode'), CampaignMode::ScheduledDraw)),
                TextInput::make('max_entries_per_participant')
                    ->label('Máximo de participaciones por persona')
                    ->numeric()
                    ->integer()
                    ->minValue(1)
                    ->placeholder('Sin límite'),
                TextInput::make('max_wins_per_participant')
                    ->label('Máximo de premios por persona')
                    ->numeric()
                    ->integer()
                    ->minValue(1)
                    ->default(1)
                    ->placeholder('Sin límite'),
                TextInput::make('claim_window_days')
                    ->label('Días para reclamar el premio')
                    ->numeric()
                    ->integer()
                    ->minValue(1)
                    ->default(30)
                    ->required(),
                Textarea::make('unawarded_prize_policy')
                    ->label('Política de premios no entregados')
                    ->rows(2)
                    ->maxLength(255)
                    ->helperText('Según las bases. Un tope de premios no garantiza que se entreguen todos.'),
                Fieldset::make('Reglas de la factura')
                    ->statePath('invoice_rules')
                    ->visible(fn (Get $get) => self::is($get('activation_method'), ActivationMethod::Invoice))
                    ->columns(2)
                    ->schema([
                        TextInput::make('min_amount')
                            ->label('Monto mínimo')
                            ->numeric()
                            ->minValue(0)
                            ->prefix('₡'),
                        TagsInput::make('allowed_stores')
                            ->label('Comercios permitidos')
                            ->placeholder('Vacío = cualquiera')
                            ->helperText('Deben coincidir exactamente con lo que digita el participante.'),
                        DatePicker::make('purchase_from')->label('Compras desde'),
                        DatePicker::make('purchase_to')->label('Compras hasta')->afterOrEqual('purchase_from'),
                    ]),
            ]);
    }

    private static function landingTab(): Tab
    {
        return Tab::make('Landing')
            ->icon('heroicon-o-paint-brush')
            ->schema([
                Section::make('Marca visual')
                    ->statePath('branding')
                    ->columns(2)
                    ->schema([
                        FileUpload::make('logo')
                            ->label('Logo')
                            ->image()
                            ->disk('public')
                            ->directory('branding')
                            ->maxSize(2048),
                        FileUpload::make('hero_image')
                            ->label('Imagen principal')
                            ->image()
                            ->disk('public')
                            ->directory('branding')
                            ->maxSize(4096),
                        ColorPicker::make('primary_color')->label('Color principal')->default('#b45309'),
                        ColorPicker::make('secondary_color')->label('Color secundario')->default('#fde68a'),
                    ]),
                Repeater::make('faq')
                    ->label('Preguntas frecuentes')
                    ->schema([
                        TextInput::make('question')->label('Pregunta')->required(),
                        Textarea::make('answer')->label('Respuesta')->rows(2)->required(),
                    ])
                    ->itemLabel(fn (array $state) => $state['question'] ?? null)
                    ->addActionLabel('Agregar pregunta frecuente')
                    ->collapsible()
                    ->defaultItems(0),
                Textarea::make('claim_instructions')
                    ->label('Instrucciones para reclamar el premio')
                    ->rows(3),
                Builder::make('content')
                    ->label('Contenido de la página')
                    ->addActionLabel('Agregar bloque')
                    ->collapsible()
                    ->blocks([
                        Block::make('hero')
                            ->label('Portada')
                            ->icon('heroicon-o-photo')
                            ->schema([
                                TextInput::make('title')->label('Título')->required(),
                                Textarea::make('subtitle')->label('Subtítulo')->rows(2),
                                FileUpload::make('image')->label('Imagen')->image()->disk('public')->directory('content'),
                            ]),
                        Block::make('how_it_works')
                            ->label('Cómo participar')
                            ->icon('heroicon-o-list-bullet')
                            ->schema([
                                TextInput::make('title')->label('Título')->default('¿Cómo participar?'),
                                Repeater::make('steps')
                                    ->label('Pasos')
                                    ->simple(TextInput::make('text')->required())
                                    ->addActionLabel('Agregar paso')
                                    ->minItems(1),
                            ]),
                        Block::make('prizes')
                            ->label('Premios')
                            ->icon('heroicon-o-gift')
                            ->schema([
                                TextInput::make('title')->label('Título')->default('Premios'),
                                Textarea::make('text')->label('Texto')->rows(2),
                            ]),
                        Block::make('cta')
                            ->label('Llamado a la acción')
                            ->icon('heroicon-o-cursor-arrow-rays')
                            ->schema([
                                TextInput::make('text')->label('Texto')->required(),
                                TextInput::make('button_label')->label('Botón')->default('Participá ya'),
                            ]),
                    ]),
            ]);
    }

    private static function questionsTab(): Tab
    {
        return Tab::make('Preguntas')
            ->icon('heroicon-o-chat-bubble-left-right')
            ->schema([
                Repeater::make('custom_fields')
                    ->hiddenLabel()
                    ->addActionLabel('Agregar pregunta')
                    ->defaultItems(0)
                    ->collapsible()
                    ->reorderable()
                    ->itemLabel(fn (array $state) => $state['label'] ?? null)
                    ->columns(2)
                    ->schema([
                        TextInput::make('label')
                            ->label('Pregunta')
                            ->required()
                            ->maxLength(150)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Get $get, Set $set, ?string $state, ?Campaign $record) => self::syncKey($get, $set, (string) $state, $record)),
                        TextInput::make('key')
                            ->label('Clave')
                            ->readOnly()
                            ->required()
                            ->distinct()
                            ->helperText('Se genera desde la pregunta y no cambia después de guardar (identifica las respuestas).'),
                        Select::make('type')
                            ->label('Tipo')
                            ->options([
                                'text' => 'Texto corto',
                                'textarea' => 'Texto largo',
                                'number' => 'Número',
                                'email' => 'Correo',
                                'date' => 'Fecha',
                                'select' => 'Lista desplegable',
                                'radio' => 'Opción única',
                                'checkboxes' => 'Varias opciones',
                                'boolean' => 'Sí / No',
                            ])
                            ->in(CustomFields::TYPES)
                            ->default('text')
                            ->required()
                            ->live(),
                        Select::make('scope')
                            ->label('Se pregunta')
                            ->options(['registration' => 'Una vez, al registrarse', 'entry' => 'En cada participación'])
                            ->in(CustomFields::SCOPES)
                            ->default('registration')
                            ->required(),
                        TagsInput::make('options')
                            ->label('Opciones')
                            ->placeholder('Escribí una opción y presioná Enter')
                            ->visible(fn (Get $get) => in_array($get('type'), self::CHOICE_TYPES, true))
                            ->required(fn (Get $get) => in_array($get('type'), self::CHOICE_TYPES, true))
                            ->validationMessages(['required' => 'Agregá al menos una opción.'])
                            ->columnSpanFull(),
                        TextInput::make('help')->label('Ayuda (opcional)')->maxLength(255),
                        Toggle::make('required')->label('Obligatoria')->inline(false),
                    ]),
            ]);
    }

    /**
     * Genera la clave desde la etiqueta mientras la pregunta no esté guardada.
     * Las claves ya guardadas no cambian: las respuestas existentes dependen de ellas.
     */
    private static function syncKey(Get $get, Set $set, string $label, ?Campaign $record): void
    {
        $saved = array_column($record?->custom_fields ?? [], 'key');
        $current = $get('key');

        if (filled($current) && in_array($current, $saved, true)) {
            return;
        }

        $others = collect($get('../../custom_fields') ?? [])
            ->pluck('key')
            ->filter()
            ->reject(fn ($k) => $k === $current)
            ->merge($saved)
            ->unique()
            ->all();

        $set('key', CustomFieldKey::fromLabel($label, $others));
    }
}
