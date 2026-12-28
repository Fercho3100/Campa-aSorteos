<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Campaigns\Pages\DesignLanding;
use App\Landing\LandingDraft;
use App\Models\Brand;
use App\Models\Campaign;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\BuildsCampaigns;
use Tests\TestCase;

/**
 * Diseñador de landing: lo que se edita se ve en la vista previa al instante,
 * pero la landing pública cambia solo al guardar.
 */
class LandingDesignerTest extends TestCase
{
    use BuildsCampaigns, RefreshDatabase;

    private Brand $brand;

    private User $user;

    private Campaign $campaign;

    protected function setUp(): void
    {
        parent::setUp();
        $this->brand = Brand::create(['name' => 'Marca', 'slug' => 'marca']);
        $this->user = User::factory()->create();
        $this->user->brands()->attach($this->brand);
        $this->campaign = $this->campaign([
            'brand_id' => $this->brand->id,
            'content' => [['type' => 'hero', 'data' => ['title' => 'Título publicado']]],
        ]);
    }

    private function inPanel(): void
    {
        $this->actingAs($this->user);
        Filament::setCurrentPanel('admin');
        Filament::setTenant($this->brand);
        Filament::bootCurrentPanel();
    }

    private function hero(string $title): array
    {
        return ['type' => 'hero', 'data' => ['title' => $title, 'subtitle' => null, 'image' => null]];
    }

    public function test_designer_opens_only_for_own_brand(): void
    {
        // Antes de cualquier request al panel: después Filament asocia lo creado al tenant actual.
        $other = $this->campaign(['brand_id' => Brand::create(['name' => 'Otra', 'slug' => 'otra'])->id]);

        $this->actingAs($this->user)->get("/admin/marca/campanas/{$this->campaign->slug}/disenar")
            ->assertOk()
            ->assertSee('Sin publicar');

        $this->actingAs($this->user)->get("/admin/marca/campanas/{$other->slug}/disenar")->assertNotFound();
    }

    public function test_edits_show_in_preview_but_not_in_public_landing_until_saved(): void
    {
        $this->inPanel();

        $page = Livewire::test(DesignLanding::class, ['record' => $this->campaign->slug])
            ->fillForm(['content' => [$this->hero('Título nuevo sin guardar')]])
            ->assertDispatched('landing-draft-updated');

        $preview = route('landing.campaign-preview', [$this->campaign, 'inicio']);
        $this->get($preview.'?borrador=1&embed=1')->assertOk()->assertSee('Título nuevo sin guardar')->assertDontSee('Vista previa con');
        $this->get($preview)->assertSee('Título publicado'); // sin ?borrador: lo guardado
        $this->get(route('campaign.show', $this->campaign))->assertSee('Título publicado')->assertDontSee('Título nuevo sin guardar');
        $this->assertSame('Título publicado', $this->campaign->fresh()->content[0]['data']['title']);

        $page->call('save')->assertHasNoFormErrors();

        $this->assertSame('Título nuevo sin guardar', $this->campaign->fresh()->content[0]['data']['title']);
    }

    public function test_draft_is_per_user(): void
    {
        $this->inPanel();
        Livewire::test(DesignLanding::class, ['record' => $this->campaign->slug])
            ->fillForm(['content' => [$this->hero('Borrador de otra persona')]]);

        $colleague = User::factory()->create();
        $colleague->brands()->attach($this->brand);

        $this->actingAs($colleague)
            ->get(route('landing.campaign-preview', [$this->campaign, 'inicio']).'?borrador=1')
            ->assertSee('Título publicado')
            ->assertDontSee('Borrador de otra persona');
    }

    public function test_unsaved_uploaded_image_is_previewed(): void
    {
        Storage::fake('public');
        $this->inPanel();

        Livewire::test(DesignLanding::class, ['record' => $this->campaign->slug])
            ->set('data.branding.logo', [UploadedFile::fake()->image('logo.png', 200, 80)]);

        $draft = LandingDraft::get($this->user, $this->campaign);
        $this->assertIsString($draft['branding']['logo']);
        $this->assertStringContainsString('preview-file', $draft['branding']['logo']);
        $this->assertNull($this->campaign->fresh()->branding['logo'] ?? null);
    }

    public function test_embedded_preview_cannot_submit_forms(): void
    {
        $this->actingAs($this->user)
            ->get(route('landing.campaign-preview', [$this->campaign, 'inicio']).'?embed=1')
            ->assertOk()
            ->assertSee("addEventListener('submit'", false);
    }

    public function test_columns_section_can_be_built_and_saved_from_the_designer(): void
    {
        $this->inPanel();
        $columns = ['type' => 'columns', 'data' => [
            'layout' => '1-1', 'position' => 'bottom-right', 'height' => 'md', 'background' => 'color', 'bg_color' => '#1e3a8a',
            'columns' => [
                ['elements' => [['type' => 'heading', 'data' => ['text' => 'Hola columnas', 'size' => 'lg', 'level' => 'h2']]]],
                ['elements' => [['type' => 'button', 'data' => ['label' => 'Participá', 'action' => 'participate', 'style' => 'primary']]]],
            ],
        ]];

        Livewire::test(DesignLanding::class, ['record' => $this->campaign->slug])
            ->fillForm(['content' => [$this->hero('Portada'), $columns]])
            ->call('save')
            ->assertHasNoFormErrors();

        $saved = collect($this->campaign->fresh()->content)->firstWhere('type', 'columns');
        $this->assertSame('bottom-right', $saved['data']['position']);
        $this->assertSame('Hola columnas', $saved['data']['columns'][0]['elements'][0]['data']['text']);

        $this->get(route('campaign.show', $this->campaign))
            ->assertSee('Hola columnas')
            ->assertSee('lp-cols-tone-light', false); // fondo azul oscuro → texto claro

        // El diseñador vuelve a abrir con la sección cargada.
        $this->get("/admin/marca/campanas/{$this->campaign->slug}/disenar")->assertOk()->assertSee('Sección con columnas');
    }

    public function test_designer_rejects_non_video_links(): void
    {
        $this->inPanel();
        $columns = ['type' => 'columns', 'data' => ['layout' => '1', 'columns' => [
            ['elements' => [['type' => 'video', 'data' => ['url' => 'https://evil.com/video']]]],
        ]]];

        Livewire::test(DesignLanding::class, ['record' => $this->campaign->slug])
            ->fillForm(['content' => [$columns]])
            ->call('save')
            ->assertHasFormErrors();
    }

    public function test_logos_and_social_blocks_can_be_saved_and_bad_links_are_rejected(): void
    {
        $this->inPanel();
        $logos = ['type' => 'logos', 'data' => ['title' => 'Encontranos en', 'items' => [['name' => 'Súper Uno', 'url' => 'www.super.example']]]];
        $social = ['type' => 'social', 'data' => ['title' => 'Seguinos', 'links' => [['network' => 'whatsapp', 'url' => '8888 7777']]]];

        Livewire::test(DesignLanding::class, ['record' => $this->campaign->slug])
            ->fillForm(['content' => [$this->hero('Portada'), $logos, $social]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get(route('campaign.show', $this->campaign))
            ->assertSee('Súper Uno')
            ->assertSee('href="https://www.super.example"', false)
            ->assertSee('href="https://wa.me/50688887777"', false);

        $bad = ['type' => 'social', 'data' => ['links' => [['network' => 'facebook', 'url' => 'javascript:alert(1)']]]];
        Livewire::test(DesignLanding::class, ['record' => $this->campaign->slug])
            ->fillForm(['content' => [$bad]])
            ->call('save')
            ->assertHasFormErrors();
    }

    public function test_embedded_preview_marks_each_section_with_its_form_position(): void
    {
        $this->campaign->update(['content' => [
            ['type' => 'hero', 'data' => ['title' => 'Portada']],
            ['type' => 'cta', 'data' => ['text' => 'Llamado']],
        ], 'faq' => [['question' => 'Q', 'answer' => 'A']]]);
        $preview = route('landing.campaign-preview', [$this->campaign, 'inicio']);

        $this->actingAs($this->user)->get($preview.'?embed=1')
            ->assertSeeInOrder([
                'data-lp-block="0" data-lp-type="hero"',
                'data-lp-block="" data-lp-type="participate"', // lo agrega PageBlocks: no tiene sección propia
                'data-lp-block="1" data-lp-type="cta"',
                'data-lp-block="" data-lp-type="faq"',
            ], false);

        // Fuera del diseñador no hay marcas.
        $this->actingAs($this->user)->get($preview)->assertDontSee('data-lp-block', false);
        $this->get(route('campaign.show', $this->campaign))->assertDontSee('data-lp-block', false);
    }

    public function test_hidden_sections_are_kept_but_not_shown(): void
    {
        $this->campaign->update(['content' => [
            ['type' => 'hero', 'data' => ['title' => 'Visible']],
            ['type' => 'text', 'data' => ['title' => 'Sección oculta', 'body' => 'x', 'hidden' => true]],
            ['type' => 'participate', 'data' => ['hidden' => true]], // el formulario no se puede ocultar
        ]]);

        $this->get(route('campaign.show', $this->campaign))
            ->assertSee('Visible')
            ->assertDontSee('Sección oculta')
            ->assertSee('id="participar"', false);

        $this->actingAs($this->user)
            ->get(route('landing.campaign-preview', [$this->campaign, 'inicio']).'?embed=1')
            ->assertSee('data-lp-block="0" data-lp-type="hero"', false)
            ->assertSee('data-lp-block="2" data-lp-type="participate"', false) // índice original, saltando la oculta
            ->assertDontSee('data-lp-type="text"', false);
    }
}
