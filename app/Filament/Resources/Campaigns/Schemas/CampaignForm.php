<?php

namespace App\Filament\Resources\Campaigns\Schemas;

use App\Enums\ActivationMethod;
use App\Enums\CampaignMode;
use App\Enums\CampaignStatus;
use App\Filament\Resources\Campaigns\CampaignResource;
use App\Landing\ColumnsSection;
use App\Landing\ExtraBlocks;
use App\Landing\PageBlocks;
use App\Landing\Template;
use App\Landing\TemplateRegistry;
use App\Landing\Texts;
use App\Landing\Theme;
use App\Models\Campaign;
use App\Support\CampaignDomains;
use App\Support\CustomFieldKey;
use App\Support\CustomFields;
use BackedEnum;
use Closure;
use DateTimeZone;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;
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
        return Tab::make('Diseño')
            ->icon('heroicon-o-paint-brush')
            ->schema([
                // Al crear: elegir plantilla y armar desde acá. Al editar: el diseñador con vista previa en vivo.
                Group::make(self::landingComponents())->visibleOn('create'),
                Section::make('Diseñador de la landing')
                    ->description('Editá la página con la vista previa al lado: cada cambio se ve al instante y nada se publica hasta que guardás.')
                    ->icon('heroicon-o-paint-brush')
                    ->visibleOn('edit')
                    ->schema([
                        Actions::make([
                            Action::make('openDesigner')
                                ->label('Abrir el diseñador')
                                ->icon('heroicon-o-arrow-right')
                                ->url(fn (?Campaign $record) => $record ? CampaignResource::getUrl('design', ['record' => $record]) : null),
                        ]),
                    ]),
            ]);
    }

    /**
     * Campos de diseño de la landing (plantilla, colores, imágenes, secciones, FAQ).
     * Los usa el formulario de creación y el diseñador (Pages\DesignLanding).
     *
     * @return array<Component>
     */
    public static function landingComponents(bool $designer = false): array
    {
        return [
            Section::make('Plantilla')
                ->description('Elegí un diseño y adaptalo a tu marca, o empezá desde cero con «Libre».')
                ->schema([
                    Radio::make('template')
                        ->hiddenLabel()
                        ->options(fn () => collect(TemplateRegistry::all())->map(fn (Template $t) => new HtmlString(
                            ($t->thumbnail() ? '<img src="'.e($t->thumbnail()).'" alt="" style="width:100%;max-width:220px;aspect-ratio:3/4;object-fit:cover;object-position:top;border-radius:10px;border:1px solid rgb(0 0 0 / .1);margin-bottom:6px">' : '')
                            .'<strong>'.e($t->name).'</strong>'
                        ))->all())
                        ->descriptions(fn () => collect(TemplateRegistry::all())->map(fn (Template $t) => $t->description)->all())
                        ->default(TemplateRegistry::DEFAULT)
                        ->in(fn () => array_keys(TemplateRegistry::all()))
                        ->required()
                        ->live()
                        // En el diseñador la columna es angosta: dos plantillas por fila.
                        ->columns($designer ? ['default' => 1, 'sm' => 2] : ['default' => 1, 'sm' => 2, 'xl' => 4]),
                    Actions::make([
                        Action::make('useSample')
                            ->label('Usar el contenido de ejemplo de la plantilla')
                            ->icon('heroicon-o-sparkles')
                            ->color('gray')
                            ->requiresConfirmation()
                            ->modalDescription('Reemplaza las secciones de la página por las de ejemplo de la plantilla, vuelve a sus colores y tipografía y usa su juego sugerido. Tus imágenes, preguntas frecuentes y reglas no se tocan. Los cambios se aplican al guardar.')
                            ->action(function (Get $get, Set $set, ?Campaign $record) {
                                $key = $get('template') ?: TemplateRegistry::DEFAULT;
                                $brand = $record?->brand?->name ?? Filament::getTenant()?->name ?? '';
                                $set('content', self::withBlockFields(TemplateRegistry::sampleContent($key, $get('name') ?: $record?->name ?: 'Tu promoción', $brand, $get('activation_method') ?? $record?->activation_method)));
                                foreach (Theme::OVERRIDABLE as $field) {
                                    $set("branding.{$field}", null);
                                }
                                $set('game_type', TemplateRegistry::get($key)->game);
                            }),
                        Action::make('preview')
                            ->label('Vista previa')
                            ->icon('heroicon-o-eye')
                            ->color('gray')
                            ->url(fn (Get $get, ?Campaign $record) => $record
                                ? route('landing.campaign-preview', [$record, 'inicio']).'?plantilla='.($get('template') ?: TemplateRegistry::DEFAULT)
                                : route('landing.template-preview', [$get('template') ?: TemplateRegistry::DEFAULT, 'inicio']), shouldOpenInNewTab: true)
                            ->tooltip('Muestra la plantilla con datos de ejemplo.')
                            ->hidden(fn (?Campaign $record) => $record !== null), // en el diseñador la vista previa ya está al lado
                    ])->key('templateActions'),
                ]),
            Section::make('Colores y tipografía')
                ->description('Vacío = lo que trae la plantilla. El texto de los botones se ajusta solo para que siempre se lea.')
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    ColorPicker::make('branding.primary_color')->label('Color principal')->live(onBlur: true)
                        ->placeholder(fn (Get $get) => self::templateToken($get, 'primary_color')),
                    ColorPicker::make('branding.secondary_color')->label('Color secundario')
                        ->placeholder(fn (Get $get) => self::templateToken($get, 'secondary_color')),
                    ColorPicker::make('branding.background_color')->label('Fondo de la página')->live(onBlur: true)
                        ->placeholder(fn (Get $get) => self::templateToken($get, 'background_color')),
                    ColorPicker::make('branding.text_color')->label('Color del texto')->live(onBlur: true)
                        ->placeholder(fn (Get $get) => self::templateToken($get, 'text_color'))
                        ->helperText(fn (Get $get) => self::contrastWarning($get)),
                    Select::make('branding.font_pair')->label('Tipografía')
                        ->options(fn () => collect(config('landing.fonts'))->map(fn ($f) => $f['label'])->all())
                        ->placeholder(fn (Get $get) => 'De la plantilla: '.(config('landing.fonts')[self::templateToken($get, 'font_pair')]['label'] ?? '')),
                    Select::make('branding.radius')->label('Bordes')
                        ->options(fn () => collect(config('landing.radius'))->map(fn ($r) => $r['label'])->all())
                        ->placeholder(fn (Get $get) => 'De la plantilla: '.(config('landing.radius')[self::templateToken($get, 'radius')]['label'] ?? '')),
                ]),
            Section::make('Imágenes')
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    FileUpload::make('branding.logo')
                        ->label('Logo')
                        ->helperText('PNG o SVG con fondo transparente.')
                        ->image()
                        ->disk('public')
                        ->directory('branding')
                        ->maxSize(2048),
                    FileUpload::make('branding.hero_image')
                        ->label('Imagen principal')
                        ->helperText('Se usa en la portada si el bloque no tiene su propia imagen. Horizontal, mínimo 1600 px.')
                        ->image()
                        ->disk('public')
                        ->directory('branding')
                        ->maxSize(4096),
                ]),
            Builder::make('content')
                ->label('Secciones de la página')
                ->helperText('Arrastrá para ordenar. Si no agregás «Formulario», va después de la portada; las preguntas frecuentes van al final.')
                ->addActionLabel('Agregar sección')
                ->collapsible()
                ->cloneable()
                ->blockNumbers(false)
                ->blocks(self::blocks()),
            Repeater::make('faq')
                ->label('Preguntas frecuentes')
                ->extraAttributes(['data-lpd-field' => 'faq']) // destino del clic en la vista previa del diseñador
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
            self::pageTextsSection(),
        ];
    }

    /** @return Block[] bloques de la landing (contrato en App\Landing; las plantillas los dibujan). */
    private static function blocks(): array
    {
        $image = fn (string $name, string $label) => FileUpload::make($name)->label($label)->image()->disk('public')->directory('content')->maxSize(4096);

        $blocks = [
            Block::make('hero')->label('Portada')->icon('heroicon-o-photo')->schema([
                TextInput::make('title')->label('Título')->required()->maxLength(90),
                Textarea::make('subtitle')->label('Subtítulo')->rows(2)->maxLength(200),
                $image('image', 'Imagen (opcional)'),
                self::textsSection('hero'),
                self::styleSection(),
                self::hideToggle(),
            ]),
            Block::make('countdown')->label('Cuenta regresiva')->icon('heroicon-o-clock')->schema([
                TextInput::make('title')->label('Texto')->default('La promoción termina en')->maxLength(80),
                Select::make('target')->label('Cuenta hasta')->options(['end' => 'El cierre de la campaña', 'draw' => 'La fecha del sorteo'])->default('end'),
                self::styleSection(),
                self::hideToggle(),
            ]),
            Block::make('how_it_works')->label('Cómo participar')->icon('heroicon-o-list-bullet')->schema([
                TextInput::make('title')->label('Título')->default('¿Cómo participar?'),
                Repeater::make('steps')
                    ->label('Pasos')
                    ->simple(TextInput::make('text')->required()->maxLength(120))
                    ->addActionLabel('Agregar paso')
                    ->minItems(1),
                self::textsSection('how_it_works'),
                self::styleSection(),
                self::hideToggle(),
            ]),
            Block::make('participate')->label('Formulario para participar')->icon('heroicon-o-pencil-square')->schema([
                Placeholder::make('participate_info')->hiddenLabel()->content('Acá va el registro y el campo para el código o la factura. No necesita configuración.'),
                self::textsSection('participate'),
                self::styleSection(canHide: false),
            ]),
            Block::make('prizes')->label('Premios')->icon('heroicon-o-gift')->schema([
                TextInput::make('title')->label('Título')->default('Premios'),
                Textarea::make('text')->label('Texto')->rows(2),
                self::textsSection('prizes'),
                self::styleSection(),
                self::hideToggle(),
            ]),
            Block::make('cta')->label('Llamado a la acción')->icon('heroicon-o-cursor-arrow-rays')->schema([
                TextInput::make('text')->label('Texto')->required()->maxLength(120),
                TextInput::make('button_label')->label('Botón')->default('Participá ya')->maxLength(30),
                self::styleSection(),
                self::hideToggle(),
            ]),
            Block::make('text')->label('Texto')->icon('heroicon-o-bars-3-bottom-left')->schema([
                TextInput::make('title')->label('Título')->maxLength(90),
                Textarea::make('body')->label('Texto')->rows(4)->required(),
                self::styleSection(),
                self::hideToggle(),
            ]),
            Block::make('image')->label('Imagen')->icon('heroicon-o-photo')->schema([
                $image('image', 'Imagen')->required(),
                TextInput::make('alt')->label('Descripción (para lectores de pantalla)')->maxLength(150),
                TextInput::make('caption')->label('Pie de foto')->maxLength(150),
                self::styleSection(),
                self::hideToggle(),
            ]),
            self::columnsBlock(),
            Block::make('gallery')->label('Galería de fotos')->icon('heroicon-o-squares-2x2')->schema([
                TextInput::make('title')->label('Título')->maxLength(90),
                Textarea::make('text')->label('Texto (opcional)')->rows(2)->maxLength(240),
                Repeater::make('items')->label('Fotos')->addActionLabel('Agregar foto')
                    ->schema([
                        $image('image', 'Foto')->required(),
                        TextInput::make('alt')->label('Qué se ve (para lectores de pantalla)')->maxLength(150),
                        TextInput::make('caption')->label('Pie de foto (opcional)')->maxLength(120),
                    ])
                    ->minItems(1)->maxItems(ExtraBlocks::MAX_ITEMS)->reorderable()->cloneable()->collapsible()
                    ->itemLabel(fn (array $state) => $state['caption'] ?: ($state['alt'] ?: 'Foto')),
                Select::make('layout')->label('Cómo se muestran')->default('grid')->selectablePlaceholder(false)->live()
                    ->options(['grid' => 'Cuadrícula', 'carousel' => 'Carrusel (se desliza de lado)']),
                Select::make('columns')->label('Columnas en computadora')->default('3')->selectablePlaceholder(false)
                    ->options(['2' => '2', '3' => '3', '4' => '4'])
                    ->visible(fn (Get $get) => $get('layout') !== 'carousel'),
                Select::make('ratio')->label('Forma de las fotos')->default('square')->selectablePlaceholder(false)
                    ->options(['square' => 'Cuadradas', 'landscape' => 'Horizontales (4:3)', 'portrait' => 'Verticales (3:4)', 'original' => 'Como vienen']),
                self::textsSection('gallery'),
                self::styleSection(),
                self::hideToggle(),
            ]),
            Block::make('logos')->label('Logos')->icon('heroicon-o-building-storefront')->schema([
                TextInput::make('title')->label('Título')->default('Encontranos en')->maxLength(90),
                Textarea::make('text')->label('Texto (opcional)')->rows(2)->maxLength(240),
                Repeater::make('items')->label('Logos')->addActionLabel('Agregar logo')
                    ->helperText('Comercios participantes, aliados o patrocinadores. Si no tenés el logo, se muestra el nombre.')
                    ->schema([
                        $image('image', 'Logo (PNG o SVG con fondo transparente)'),
                        TextInput::make('name')->label('Nombre')->required()->maxLength(80),
                        TextInput::make('url')->label('Enlace (opcional)')->placeholder('https://…')->maxLength(300)
                            ->rule(fn () => fn (string $attribute, mixed $value, Closure $fail) => filled($value) && ! ExtraBlocks::url($value)
                                ? $fail('El enlace debe empezar con https:// (o http://).') : null),
                    ])
                    ->columns(2)->minItems(1)->maxItems(ExtraBlocks::MAX_ITEMS)->reorderable()->cloneable()->collapsible()
                    ->itemLabel(fn (array $state) => $state['name'] ?: 'Logo'),
                Select::make('size')->label('Tamaño')->default('md')->selectablePlaceholder(false)
                    ->options(['sm' => 'Chico', 'md' => 'Mediano', 'lg' => 'Grande']),
                Toggle::make('grayscale')->label('En gris (se colorean al pasar el mouse)'),
                self::textsSection('logos'),
                self::styleSection(),
                self::hideToggle(),
            ]),
            Block::make('social')->label('Redes sociales')->icon('heroicon-o-share')->schema([
                TextInput::make('title')->label('Título')->default('Seguinos')->maxLength(90),
                Textarea::make('text')->label('Texto (opcional)')->rows(2)->maxLength(240),
                Repeater::make('links')->label('Redes')->addActionLabel('Agregar red')
                    ->schema([
                        Select::make('network')->label('Red')->options(ExtraBlocks::NETWORKS)->required(),
                        TextInput::make('url')->label('Enlace')->required()->maxLength(300)
                            ->placeholder(fn (Get $get) => $get('network') === 'whatsapp' ? 'Número (8888 8888) o enlace' : 'https://…')
                            ->rule(fn (Get $get) => fn (string $attribute, mixed $value, Closure $fail) => (($get('network') === 'whatsapp' ? ExtraBlocks::whatsapp($value) : ExtraBlocks::url($value)) === null)
                                ? $fail('Revisá el enlace: debe empezar con https:// (en WhatsApp también sirve el número).') : null),
                    ])
                    ->columns(2)->minItems(1)->maxItems(12)->reorderable()->collapsible()
                    ->itemLabel(fn (array $state) => ExtraBlocks::NETWORKS[$state['network'] ?? ''] ?? 'Red'),
                Select::make('style')->label('Estilo')->default('icons')->selectablePlaceholder(false)
                    ->options(['icons' => 'Solo íconos', 'buttons' => 'Botones con el nombre']),
                self::textsSection('social'),
                self::styleSection(),
                self::hideToggle(),
            ]),
            Block::make('faq')->label('Preguntas frecuentes')->icon('heroicon-o-question-mark-circle')->schema([
                TextInput::make('title')->label('Título')->default('Preguntas frecuentes'),
                Placeholder::make('faq_info')->hiddenLabel()->content('Las preguntas se editan más abajo, en «Preguntas frecuentes».'),
                self::textsSection('faq'),
                self::styleSection(),
                self::hideToggle(),
            ]),
        ];

        // Etiqueta en el formulario: «Portada (oculta)» si la sección está oculta.
        return array_map(fn (Block $block) => $block->label(fn (?array $state) => (PageBlocks::LABELS[$block->getName()] ?? $block->getName())
            .(($state['hidden'] ?? false) ? ' (oculta)' : '')), $blocks);
    }

    /**
     * Sección con columnas: el bloque "tipo Elementor". Fila de 1 a 4 columnas con elementos,
     * fondo (color o imagen), grilla de 9 posiciones, alto, ancho y espaciado.
     * La validación de lo guardado está en App\Landing\ColumnsSection (la vista solo usa listas cerradas).
     */
    private static function columnsBlock(): Block
    {
        $hide = fn () => Select::make('hide_on')->label('Mostrar en')->placeholder('Todas las pantallas')
            ->options(['mobile' => 'Solo computadora y tablet', 'desktop' => 'Solo celular']);
        $common = fn () => [
            Select::make('align')->label('Alineación')->placeholder('Como la sección')
                ->options(['left' => 'Izquierda', 'center' => 'Centro', 'right' => 'Derecha']),
            $hide(),
        ];

        $elements = Builder::make('elements')
            ->label('Elementos')
            ->addActionLabel('Agregar elemento')
            ->collapsible()
            ->cloneable()
            ->blockNumbers(false)
            ->blockPickerColumns(2)
            ->blocks([
                Block::make('heading')->label('Título')->icon('heroicon-o-h1')->columns(2)->schema([
                    TextInput::make('text')->label('Texto')->required()->maxLength(120)->columnSpanFull(),
                    Select::make('size')->label('Tamaño')->default('md')->selectablePlaceholder(false)
                        ->options(['sm' => 'Chico', 'md' => 'Mediano', 'lg' => 'Grande', 'xl' => 'Enorme']),
                    Select::make('level')->label('Nivel (accesibilidad)')->default('h2')->selectablePlaceholder(false)
                        ->options(['h2' => 'Título de sección', 'h3' => 'Subtítulo']),
                    ...$common(),
                ]),
                Block::make('text')->label('Texto')->icon('heroicon-o-bars-3-bottom-left')->columns(2)->schema([
                    Textarea::make('body')->label('Texto')->rows(3)->required()->maxLength(1500)->columnSpanFull(),
                    Select::make('size')->label('Tamaño')->default('md')->selectablePlaceholder(false)
                        ->options(['sm' => 'Chico', 'md' => 'Normal', 'lg' => 'Grande']),
                    ...$common(),
                ]),
                Block::make('button')->label('Botón')->icon('heroicon-o-cursor-arrow-rays')->columns(2)->schema([
                    TextInput::make('label')->label('Texto del botón')->required()->maxLength(40),
                    Select::make('action')->label('Al tocarlo')->default('participate')->selectablePlaceholder(false)->live()
                        ->options(['participate' => 'Ir al formulario para participar', 'terms' => 'Abrir las bases', 'url' => 'Abrir un enlace']),
                    TextInput::make('url')->label('Enlace')->url()->placeholder('https://…')->maxLength(500)
                        ->visible(fn (Get $get) => $get('action') === 'url')
                        ->required(fn (Get $get) => $get('action') === 'url')
                        ->rule('regex:#^https?://#i')
                        ->columnSpanFull(),
                    Select::make('style')->label('Estilo')->default('primary')->selectablePlaceholder(false)
                        ->options(['primary' => 'Color principal', 'secondary' => 'Color secundario', 'outline' => 'Solo borde']),
                    Toggle::make('full_width')->label('Ancho completo')->inline(false),
                    ...$common(),
                ]),
                Block::make('image')->label('Imagen')->icon('heroicon-o-photo')->columns(2)->schema([
                    FileUpload::make('image')->label('Imagen')->image()->disk('public')->directory('content')->maxSize(4096)->required()->columnSpanFull(),
                    TextInput::make('alt')->label('Descripción (lectores de pantalla)')->maxLength(150),
                    Toggle::make('rounded')->label('Bordes redondeados')->default(true)->inline(false),
                    ...$common(),
                ]),
                Block::make('video')->label('Video')->icon('heroicon-o-play-circle')->columns(2)->schema([
                    TextInput::make('url')->label('Enlace de YouTube o Vimeo')->required()->maxLength(300)->columnSpanFull()
                        ->rule(fn () => function (string $attribute, $value, Closure $fail) {
                            if (! ColumnsSection::videoEmbed($value)) {
                                $fail('Pegá el enlace de un video de YouTube o Vimeo.');
                            }
                        }),
                    $hide(),
                ]),
                Block::make('icon')->label('Ícono o emoji')->icon('heroicon-o-face-smile')->columns(2)->schema([
                    TextInput::make('icon')->label('Emoji')->placeholder('🎁')->required()->maxLength(4),
                    Select::make('size')->label('Tamaño')->default('md')->selectablePlaceholder(false)
                        ->options(['sm' => 'Chico', 'md' => 'Mediano', 'lg' => 'Grande']),
                    ...$common(),
                ]),
                Block::make('spacer')->label('Espacio')->icon('heroicon-o-arrows-up-down')->columns(2)->schema([
                    Select::make('size')->label('Alto')->default('md')->selectablePlaceholder(false)
                        ->options(['sm' => 'Chico', 'md' => 'Mediano', 'lg' => 'Grande']),
                    $hide(),
                ]),
            ]);

        return Block::make('columns')
            ->label('Sección con columnas')
            ->icon('heroicon-o-view-columns')
            ->schema([
                Select::make('layout')->label('Columnas')->default('1-1')->selectablePlaceholder(false)->live()
                    ->options([
                        '1' => '1 columna',
                        '1-1' => '2 columnas iguales',
                        '2-1' => '2 columnas (ancha + angosta)',
                        '1-2' => '2 columnas (angosta + ancha)',
                        '1-1-1' => '3 columnas iguales',
                        '1-2-1' => '3 columnas (centro ancho)',
                        '1-1-1-1' => '4 columnas iguales',
                    ]),
                ToggleButtons::make('position')
                    ->label('Posición del contenido')
                    ->helperText('Dónde se ubica el contenido dentro de la sección. Para mover hacia arriba o abajo, la sección necesita un alto mayor que «Automático».')
                    ->default('center')
                    ->columns(3)
                    // Filament llena la grilla columna por columna: este orden se ve como un 3×3 normal.
                    ->options([
                        'top-left' => '↖ Arriba izq.', 'center-left' => '← Izquierda', 'bottom-left' => '↙ Abajo izq.',
                        'top-center' => '↑ Arriba', 'center' => '• Centro', 'bottom-center' => '↓ Abajo',
                        'top-right' => '↗ Arriba der.', 'center-right' => '→ Derecha', 'bottom-right' => '↘ Abajo der.',
                    ]),
                Repeater::make('columns')
                    ->label('Contenido de cada columna')
                    ->helperText('Si hay más columnas acá que en la distribución elegida, las de más no se muestran. En celular se apilan.')
                    ->schema([$elements])
                    ->addActionLabel('Agregar columna')
                    ->defaultItems(2)
                    ->maxItems(4)
                    ->collapsible()
                    ->cloneable()
                    ->reorderable(),
                Section::make('Fondo y tamaño')
                    ->collapsible()
                    ->collapsed()
                    ->columns(2)
                    ->schema([
                        Select::make('background')->label('Fondo')->default('none')->selectablePlaceholder(false)->live()
                            ->options(['none' => 'Sin fondo', 'color' => 'Color', 'image' => 'Imagen']),
                        ColorPicker::make('bg_color')->label('Color de fondo')
                            ->visible(fn (Get $get) => $get('background') === 'color'),
                        FileUpload::make('bg_image')->label('Imagen de fondo')->image()->disk('public')->directory('content')->maxSize(4096)
                            ->visible(fn (Get $get) => $get('background') === 'image')
                            ->columnSpanFull(),
                        TextInput::make('overlay')->label('Oscurecer la imagen (%)')->numeric()->integer()->minValue(0)->maxValue(85)->default(40)
                            ->helperText('Para que el texto se lea sobre la foto.')
                            ->visible(fn (Get $get) => $get('background') === 'image'),
                        Select::make('text_tone')->label('Color del texto')->default('auto')->selectablePlaceholder(false)
                            ->options(['auto' => 'Automático (según el fondo)', 'light' => 'Claro', 'dark' => 'Oscuro']),
                        Select::make('height')->label('Alto')->default('auto')->selectablePlaceholder(false)
                            ->options(['auto' => 'Automático (según el contenido)', 'sm' => 'Bajo', 'md' => 'Mediano (60 % de la pantalla)', 'lg' => 'Alto (casi toda la pantalla)']),
                        Select::make('width')->label('Ancho')->default('container')->selectablePlaceholder(false)
                            ->options(['container' => 'Centrado', 'full' => 'De borde a borde']),
                        Select::make('padding')->label('Espacio arriba y abajo')->default('md')->selectablePlaceholder(false)
                            ->options(['none' => 'Ninguno', 'sm' => 'Chico', 'md' => 'Mediano', 'lg' => 'Grande']),
                        Select::make('gap')->label('Espacio entre columnas')->default('md')->selectablePlaceholder(false)
                            ->options(['sm' => 'Chico', 'md' => 'Mediano', 'lg' => 'Grande']),
                    ]),
                self::hideToggle(),
            ]);
    }

    /**
     * «Estilo de la sección» (data.style): fondo, ancho del fondo, espacio y pantallas donde se ve.
     * Sin cambios la sección queda como la diseñó la plantilla. Lo valida App\Landing\SectionStyle.
     */
    /**
     * Textos que la plantilla dibuja fijos en esta sección (etiquetas, lemas, notas).
     * Vacío = el de la plantilla. Lo resuelve App\Landing\Texts.
     */
    private static function textsSection(string $type): Section
    {
        return Section::make('Textos de la sección')
            ->description('Tocá un campo y se resalta en azul en la vista previa (o tocá el texto en la vista previa). Vacío: queda el de la plantilla.')
            ->icon('heroicon-o-language')
            ->collapsible()
            ->collapsed()
            ->compact()
            ->schema([
                Group::make(collect(Texts::BLOCK[$type])->map(fn (array $field, string $key) => $key === 'tips'
                    ? Textarea::make($key)->label($field[0])->placeholder($field[1])->rows(3)->maxLength(Texts::MAX_LENGTH)
                    : TextInput::make($key)->label($field[0])->placeholder($field[1])->maxLength(Texts::MAX_LENGTH))->values()->all())
                    ->statePath('texts'),
            ]);
    }

    /**
     * Textos generales de la landing (formulario, resultado, juego, encabezado y pie, bases),
     * en branding.texts. Vacío = el de la plantilla.
     */
    private static function pageTextsSection(): Section
    {
        return Section::make('Textos de la página')
            ->description('Formulario, resultado, juego, encabezado, pie y bases. Tocá un campo y se resalta en azul en la vista previa (cambia de pantalla si hace falta). Vacío: queda el de la plantilla. Podés usar {marca}, {campaña}, {fuente} y {fuentes}.')
            ->icon('heroicon-o-language')
            ->extraAttributes(['data-lpd-field' => 'texts'])
            ->collapsible()
            ->collapsed()
            ->schema(collect(Texts::GLOBAL)->map(fn (array $fields, string $group) => Section::make($group)
                ->collapsible()
                ->collapsed()
                ->compact()
                ->schema(collect($fields)->map(fn (array $field, string $key) => TextInput::make("branding.texts.{$key}")
                    ->label($field[0])
                    ->placeholder($field[1])
                    ->maxLength(Texts::MAX_LENGTH))->values()->all()))->values()->all());
    }

    private static function styleSection(bool $canHide = true): Section
    {
        return Section::make('Estilo de la sección')
            ->description('Fondo, espacio y en qué pantallas se ve. Sin cambios, queda como en la plantilla.')
            ->icon('heroicon-o-swatch')
            ->collapsible()
            ->collapsed()
            ->compact()
            ->schema([
                Group::make([
                    Select::make('background')->label('Fondo')->default('none')->selectablePlaceholder(false)->live()
                        ->options(['none' => 'El de la plantilla', 'color' => 'Color', 'image' => 'Imagen']),
                    ColorPicker::make('bg_color')->label('Color de fondo')
                        ->visible(fn (Get $get) => $get('background') === 'color'),
                    FileUpload::make('bg_image')->label('Imagen de fondo')->image()->disk('public')->directory('content')->maxSize(4096)
                        ->visible(fn (Get $get) => $get('background') === 'image')
                        ->columnSpanFull(),
                    TextInput::make('overlay')->label('Oscurecer la imagen (%)')->numeric()->integer()->minValue(0)->maxValue(85)->default(40)
                        ->helperText('Para que el texto se lea sobre la foto.')
                        ->visible(fn (Get $get) => $get('background') === 'image'),
                    Select::make('text_tone')->label('Color del texto')->default('auto')->selectablePlaceholder(false)
                        ->options(['auto' => 'Automático (según el fondo)', 'light' => 'Claro', 'dark' => 'Oscuro'])
                        ->helperText('Las tarjetas mantienen su propio color.')
                        ->visible(fn (Get $get) => in_array($get('background'), ['color', 'image'], true)),
                    Select::make('width')->label('Ancho del fondo')->default('full')->selectablePlaceholder(false)
                        ->options(['full' => 'De borde a borde', 'boxed' => 'En una caja redondeada'])
                        ->visible(fn (Get $get) => in_array($get('background'), ['color', 'image'], true)),
                    Select::make('padding')->label('Espacio arriba y abajo')->default('auto')->selectablePlaceholder(false)
                        ->options(['auto' => 'El de la plantilla', 'none' => 'Ninguno', 'sm' => 'Chico', 'md' => 'Mediano', 'lg' => 'Grande']),
                    Select::make('hide_on')->label('Mostrar en')->placeholder('Todas las pantallas')
                        ->options(['mobile' => 'Solo computadora y tablet (ocultar en celular)', 'desktop' => 'Solo celular (ocultar en computadora)'])
                        ->visible($canHide),
                ])->statePath('style')->columns(2),
            ]);
    }

    /** «Ocultar sin borrar»: PageBlocks no muestra la sección (el formulario para participar no se puede ocultar). */
    private static function hideToggle(): Toggle
    {
        return Toggle::make('hidden')
            ->label('Ocultar esta sección')
            ->helperText('No se muestra en la landing, pero queda guardada para usarla después.');
    }

    /** Campos de data.style (ver styleSection()). */
    private const STYLE_FIELDS = ['background', 'bg_color', 'bg_image', 'overlay', 'text_tone', 'width', 'padding', 'hide_on'];

    /** Campos de cada bloque (los que no trae un contenido de ejemplo se agregan vacíos). */
    private const BLOCK_FIELDS = [
        'hero' => ['title', 'subtitle', 'image'],
        'countdown' => ['title', 'target'],
        'how_it_works' => ['title', 'steps'],
        'prizes' => ['title', 'text'],
        'cta' => ['text', 'button_label'],
        'text' => ['title', 'body'],
        'image' => ['image', 'alt', 'caption'],
        'faq' => ['title'],
        'gallery' => ['title', 'text', 'items', 'layout', 'columns', 'ratio'],
        'logos' => ['title', 'text', 'items', 'size', 'grayscale'],
        'social' => ['title', 'text', 'links', 'style'],
        'columns' => ['layout', 'position', 'columns', 'background', 'bg_color', 'bg_image', 'overlay', 'text_tone', 'height', 'width', 'padding', 'gap'],
    ];

    /**
     * Completa con null los campos que faltan: si no, componentes como FileUpload no encuentran
     * su propiedad en Livewire al reemplazar el contenido desde una acción.
     */
    private static function withBlockFields(array $content): array
    {
        return array_map(function (array $block) {
            $defaults = array_fill_keys([...self::BLOCK_FIELDS[$block['type']] ?? [], ...($block['type'] === 'participate' ? [] : ['hidden'])], null);
            $block['data'] = [...$defaults, ...($block['data'] ?? [])];
            if ($block['type'] !== 'columns') {
                $style = is_array($block['data']['style'] ?? null) ? $block['data']['style'] : [];
                $block['data']['style'] = [...array_fill_keys(self::STYLE_FIELDS, null), ...$style];
            }
            if (isset(Texts::BLOCK[$block['type']])) {
                $texts = is_array($block['data']['texts'] ?? null) ? $block['data']['texts'] : [];
                $block['data']['texts'] = [...array_fill_keys(array_keys(Texts::BLOCK[$block['type']]), null), ...$texts];
            }

            return $block;
        }, $content);
    }

    /** Valor por defecto de la plantilla elegida (para mostrar como placeholder). */
    private static function templateToken(Get $get, string $token): string
    {
        return (string) (TemplateRegistry::get($get('template'))->theme[$token] ?? '');
    }

    private static function contrastWarning(Get $get): ?string
    {
        $text = Theme::hex($get('branding.text_color')) ?? Theme::hex(self::templateToken($get, 'text_color'));
        $bg = Theme::hex($get('branding.background_color')) ?? Theme::hex(self::templateToken($get, 'background_color'));

        if (! $text || ! $bg) {
            return null;
        }

        $ratio = Theme::contrast($text, $bg);

        return $ratio < 4.5
            ? sprintf('⚠ Poco contraste entre texto y fondo (%.1f:1). Se recomienda al menos 4,5:1 para que se lea bien.', $ratio)
            : sprintf('Contraste texto/fondo: %.1f:1 ✓', $ratio);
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
