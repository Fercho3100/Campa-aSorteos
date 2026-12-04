<?php

namespace Tests\Feature;

use App\Filament\Resources\Campaigns\Pages\CreateCampaign;
use App\Filament\Resources\Campaigns\Pages\DesignLanding;
use App\Landing\PageBlocks;
use App\Landing\TemplateRegistry;
use App\Landing\Theme;
use App\Models\Brand;
use App\Models\Campaign;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\BuildsCampaigns;
use Tests\TestCase;

class LandingTemplatesTest extends TestCase
{
    use BuildsCampaigns, RefreshDatabase;

    public static function templates(): array
    {
        return collect(TemplateRegistry::KEYS)->mapWithKeys(fn ($k) => [$k => [$k]])->all();
    }

    /** Cada plantilla define lo mínimo y sus bloques de ejemplo son tipos válidos. */
    public function test_every_template_is_well_formed(): void
    {
        $this->assertArrayHasKey('libre', TemplateRegistry::all());

        foreach (TemplateRegistry::all() as $key => $tpl) {
            $this->assertNotEmpty($tpl->name, $key);
            $this->assertTrue(view()->exists($tpl->layout()), "$key sin layout");
            $this->assertFileExists(resource_path("css/landing/{$key}.css"));
            $this->assertContains($tpl->game, ['tombola', 'ruleta', 'raspadita'], $key);
            foreach (Theme::OVERRIDABLE as $token) {
                $this->assertArrayHasKey($token, $tpl->theme, "$key: falta $token");
            }
            foreach ($tpl->blocks as $block) {
                $this->assertNotNull($tpl->blockView($block['type']), "$key: bloque desconocido {$block['type']}");
            }
        }
    }

    /**
     * Cada plantilla renderiza la landing, el formulario (código y factura), el resultado y
     * las bases con todo lo funcional: formularios, CSRF, campos, juego y enlaces.
     */
    public function test_every_template_renders_all_screens(): void
    {
        foreach (array_keys(TemplateRegistry::all()) as $key) {
            $c = $this->campaign(['template' => $key, 'win_probability' => 1, 'faq' => [['question' => 'P1', 'answer' => 'R1']]]);
            $c->update(['content' => TemplateRegistry::sampleContent($key, $c->name, $c->brand->name)]);
            $this->prize($c, total: 5, todayQuota: 5);
            [$code] = $this->codes($c, 1);

            $this->get(route('campaign.show', $c))
                ->assertOk()
                ->assertSee('id="participar"', false)
                ->assertSee('name="full_name"', false)
                ->assertSee('name="accept_terms"', false)
                ->assertSee('name="_token"', false)
                ->assertSee(route('campaign.terms', $c), false)
                ->assertSee('P1')
                ->assertDontSee('{campaign}');

            $this->post(route('campaign.register', $c), ['full_name' => 'Ana', 'id_number' => "1{$c->id}", 'email' => 'a@x.com', 'accept_terms' => '1'])
                ->assertSessionHasNoErrors();
            $this->get(route('campaign.show', $c))->assertSee('name="code"', false);

            $this->post(route('campaign.participate', $c), ['code' => $code]);
            $entry = $c->entries()->firstOrFail();
            $this->get(route('campaign.result', [$c, $entry]))->assertOk()->assertSee('data-game=', false)->assertSee('¡Ganaste');
            $this->get(route('campaign.terms', $c))->assertOk()->assertSee('Bases de prueba');

            $this->flushSession();
        }
    }

    /** Las fuentes llevan comillas: si se escapan (&#039;) el CSS es inválido y no se aplican. */
    public function test_theme_css_is_printed_unescaped_and_valid(): void
    {
        $c = $this->campaign(['branding' => ['font_pair' => 'elegante']]);

        $this->get(route('campaign.show', $c))
            ->assertSee("--lp-font-heading: 'Playfair Display'", false)
            ->assertDontSee('&#039;Playfair', false);
    }

    /** Revisión UX: los errores vuelven a #participar, todos juntos y accesibles. */
    public function test_validation_errors_return_to_the_form_with_every_message(): void
    {
        $c = $this->campaign();
        $show = route('campaign.show', $c);

        // (assertSessionHasErrors reemplaza los errores de la sesión: se verifica la página primero)
        $post = $this->from($show)->post(route('campaign.register', $c), []);
        $html = $this->get($show)->assertOk()->getContent();
        $post->assertRedirect($show.'#participar');
        $this->assertStringContainsString('role="alert"', $html);
        $this->assertStringContainsString('El nombre completo es obligatorio.', $html);
        $this->assertStringContainsString('El correo es obligatorio.', $html);
        $this->assertStringContainsString('aria-describedby="full_name-error"', $html);
        $this->assertStringContainsString('id="full_name-error"', $html);
    }

    public function test_invalid_code_returns_to_the_form_next_to_the_field(): void
    {
        $c = $this->campaign();
        $p = $this->participant($c);
        $show = route('campaign.show', $c);

        $post = $this->withSession(["campaign.{$c->id}.participant" => $p->id])->from($show)
            ->post(route('campaign.participate', $c), ['code' => 'NOEXISTE']);

        $this->get($show)
            ->assertSee('id="code-error"', false)
            ->assertSee('El código no es válido');
        $post->assertRedirect($show.'#participar');
    }

    public function test_sample_texts_follow_the_activation_method(): void
    {
        foreach (array_keys(TemplateRegistry::all()) as $key) {
            $code = json_encode(TemplateRegistry::sampleContent($key, 'P', 'M', 'printed_code'), JSON_UNESCAPED_UNICODE);
            $invoice = json_encode(TemplateRegistry::sampleContent($key, 'P', 'M', 'invoice'), JSON_UNESCAPED_UNICODE);

            $this->assertDoesNotMatchRegularExpression('/\{(accion|Accion|fuente|fuentes|campaign|brand)\}/', $code.$invoice, $key);
            $this->assertStringNotContainsStringIgnoringCase('código', $invoice, "$key: el ejemplo de factura habla de código");
        }
    }

    public function test_unknown_template_falls_back_to_libre(): void
    {
        $c = $this->campaign(['template' => 'inexistente']);

        $this->assertSame('libre', TemplateRegistry::for($c)->key);
        $this->get(route('campaign.show', $c))->assertOk()->assertSee('lp-libre', false);
    }

    public function test_participation_form_and_faq_are_always_present(): void
    {
        $c = $this->campaign(['content' => [['type' => 'cta', 'data' => ['text' => 'Hola']]], 'faq' => [['question' => 'Q', 'answer' => 'A']]]);

        $types = array_column(PageBlocks::for($c, TemplateRegistry::for($c)), 'type');

        $this->assertSame(['participate', 'cta', 'faq'], $types);
    }

    public function test_theme_uses_template_defaults_and_brand_overrides_safely(): void
    {
        $c = $this->campaign(['template' => 'libre', 'branding' => [
            'primary_color' => '#FDE047',          // amarillo: el texto del botón debe ser oscuro
            'background_color' => 'red; } body { display:none', // inválido → se ignora
            'font_pair' => 'elegante',
        ]]);

        $theme = Theme::for($c, TemplateRegistry::for($c));
        $css = $theme->cssVariables();

        $this->assertStringContainsString('--lp-primary: #fde047;', $css);
        $this->assertStringContainsString('--lp-on-primary: #111827;', $css);
        $this->assertStringContainsString('--lp-bg: '.TemplateRegistry::get('libre')->theme['background_color'].';', $css);
        $this->assertStringNotContainsString('display:none', $css);
        $this->assertStringContainsString('Playfair', $css);
        $this->assertSame('#ffffff', Theme::readableOn('#1d4ed8'));
    }

    public function test_new_campaign_starts_with_template_sample_content(): void
    {
        $this->actingInPanel();
        $key = collect(TemplateRegistry::all())->keys()->last();

        Livewire::test(CreateCampaign::class)
            ->fillForm([
                'name' => 'Verano', 'slug' => 'verano', 'status' => 'draft', 'timezone' => 'America/Costa_Rica',
                'starts_at' => '2026-12-01 00:00:00', 'ends_at' => '2027-01-31 23:59:00',
                'mode' => 'instant_win', 'activation_method' => 'printed_code', 'game_type' => 'tombola',
                'win_probability' => '10', 'claim_window_days' => 30, 'template' => $key, 'content' => [],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $c = Campaign::where('slug', 'verano')->firstOrFail();
        $this->assertSame($key, $c->template);
        $this->assertNotEmpty($c->content);
        $this->assertStringNotContainsString('{campaign}', json_encode($c->content));
    }

    public function test_use_sample_action_fills_content_and_resets_theme(): void
    {
        $this->actingInPanel();
        Storage::fake('public')->put('branding/logo.png', 'png');
        $c = $this->campaign(['brand_id' => Filament::getTenant()->id, 'branding' => ['primary_color' => '#000000', 'logo' => 'branding/logo.png']]);

        Livewire::test(DesignLanding::class, ['record' => $c->slug])
            ->fillForm(['template' => 'libre'])
            ->callAction(TestAction::make('useSample')->schemaComponent('templateActions'))
            ->call('save')
            ->assertHasNoFormErrors();

        $c->refresh();
        // El Builder agrega como null los campos vacíos, «Ocultar» como false y el estilo y los textos vacíos: se comparan sin ellos.
        $clean = fn (array $blocks) => array_map(fn ($b) => ['type' => $b['type'], 'data' => array_filter(
            $b['data'] ?? [],
            fn ($v, $k) => $v !== null && ! ($k === 'hidden' && $v === false) && ! (in_array($k, ['style', 'texts'], true) && ! array_filter($v)),
            ARRAY_FILTER_USE_BOTH,
        )], $blocks);
        $this->assertSame($clean(TemplateRegistry::sampleContent('libre', $c->name, $c->brand->name)), $clean($c->content));
        $this->assertNull($c->branding['primary_color'] ?? null);
        $this->assertSame('branding/logo.png', $c->branding['logo']); // las imágenes no se tocan
    }

    public function test_previews_require_login_and_access_and_change_nothing(): void
    {
        $c = $this->campaign(['status' => 'draft']);
        $this->get(route('landing.template-preview', ['libre', 'inicio']))->assertRedirect();

        $user = User::factory()->create();
        $this->actingAs($user)->get(route('landing.campaign-preview', [$c, 'inicio']))->assertForbidden();
        $this->actingAs($user)->get(route('landing.template-preview', ['libre', 'inexistente']))->assertNotFound();

        foreach (array_keys(TemplateRegistry::all()) as $key) {
            foreach (['inicio', 'participar', 'factura', 'gana', 'pierde', 'bases'] as $screen) {
                $this->actingAs($user)->get(route('landing.template-preview', [$key, $screen]))->assertOk();
            }
        }

        $user->brands()->attach($c->brand_id);
        $this->actingAs($user)->get(route('landing.campaign-preview', [$c, 'inicio']).'?plantilla=libre')
            ->assertOk()->assertSee('Vista previa');
        $this->assertSame(0, Campaign::where('id', '!=', $c->id)->count() + $c->entries()->count());
    }

    private function actingInPanel(): void
    {
        $user = User::factory()->create(['is_super_admin' => true]);
        $brand = Brand::create(['name' => 'Marca', 'slug' => 'marca']);
        $this->actingAs($user);
        Filament::setCurrentPanel('admin');
        Filament::setTenant($brand);
        Filament::bootCurrentPanel();
    }
}
