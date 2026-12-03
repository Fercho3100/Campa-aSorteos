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
}
