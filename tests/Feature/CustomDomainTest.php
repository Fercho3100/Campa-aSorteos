<?php

namespace Tests\Feature;

use App\Filament\Resources\Campaigns\Pages\EditCampaign;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\BuildsCampaigns;
use Tests\TestCase;

class CustomDomainTest extends TestCase
{
    use BuildsCampaigns, RefreshDatabase;

    private const HOST = 'http://promo.tortillas.cr';

    public function test_landing_is_served_on_its_domain_with_clean_links(): void
    {
        $c = $this->campaign(['name' => 'Promo con dominio', 'custom_domain' => 'Promo.Tortillas.CR']);
        $this->assertSame('promo.tortillas.cr', $c->custom_domain); // normalizado

        $this->get(self::HOST.'/')
            ->assertOk()
            ->assertSee('Promo con dominio')
            ->assertSee('action="'.self::HOST.'/registro"', false)
            ->assertDontSee('/c/'.$c->slug, false);

        $this->get(self::HOST.'/bases')->assertOk()->assertSee('Bases de prueba');
    }

    public function test_full_flow_on_custom_domain(): void
    {
        $c = $this->campaign(['custom_domain' => 'promo.tortillas.cr', 'win_probability' => 1]);
        $this->prize($c, total: 5, todayQuota: 5);
        [$code] = $this->codes($c, 1);

        $this->post(self::HOST.'/registro', [
            'full_name' => 'Ana', 'id_number' => '111111111', 'email' => 'ana@example.com', 'accept_terms' => '1',
        ])->assertRedirect(self::HOST.'#participar'); // URL raíz sin barra final (equivalente)

        $response = $this->post(self::HOST.'/participar', ['code' => $code]);
        $entry = $c->entries()->firstOrFail();
        $response->assertRedirect(self::HOST.'/resultado/'.$entry->id);

        $this->get(self::HOST.'/resultado/'.$entry->id)->assertOk()->assertSee('¡Ganaste');
    }

    public function test_custom_domain_only_serves_its_campaign(): void
    {
        $this->campaign(['custom_domain' => 'promo.tortillas.cr']);
        $other = $this->campaign();

        $this->get(self::HOST.'/admin')->assertNotFound();
        $this->get(self::HOST.'/admin/login')->assertNotFound();
        $this->get(self::HOST.'/c/'.$other->slug)->assertNotFound();
    }

    public function test_main_domain_is_unaffected_and_unknown_hosts_pass_through(): void
    {
        $c = $this->campaign(['custom_domain' => 'promo.tortillas.cr']);

        $this->get('/c/'.$c->slug)->assertOk()->assertSee('action="'.route('campaign.register', $c).'"', false);
        $this->assertStringEndsWith('/c/'.$c->slug.'/registro', route('campaign.register', $c));
        $this->get('http://otro-dominio.test/c/'.$c->slug)->assertOk();
    }

    public function test_changing_the_domain_invalidates_the_cache(): void
    {
        $c = $this->campaign(['custom_domain' => 'viejo.tortillas.cr']);
        $this->get('http://viejo.tortillas.cr/')->assertOk();

        $c->update(['custom_domain' => 'nuevo.tortillas.cr']);

        $this->get('http://nuevo.tortillas.cr/')->assertOk()->assertSee($c->name);
        $this->get('http://viejo.tortillas.cr/c/'.$c->slug)->assertOk(); // ya no es dominio propio: pasa de largo
        $this->get('http://viejo.tortillas.cr/')->assertRedirect('/admin'); // raíz normal, no la campaña
    }

    public function test_tls_ask_endpoint_only_allows_campaign_domains(): void
    {
        $this->campaign(['custom_domain' => 'promo.tortillas.cr']);

        $this->get('/tls/allowed?domain=promo.tortillas.cr')->assertOk();
        $this->get('/tls/allowed?domain=PROMO.tortillas.cr')->assertOk();
        $this->get('/tls/allowed?domain=evil.example.com')->assertNotFound();
        $this->get('/tls/allowed')->assertNotFound();
    }

    public function test_panel_validates_the_domain(): void
    {
        $c = $this->campaign();
        $taken = $this->campaign(['brand_id' => $c->brand_id, 'custom_domain' => 'usado.tortillas.cr']);
        $user = User::factory()->create(['is_super_admin' => true]);
        $this->actingAs($user);
        Filament::setCurrentPanel('admin');
        Filament::setTenant($c->brand);
        Filament::bootCurrentPanel();

        foreach (['no es un dominio', 'usado.tortillas.cr', 'localhost'] as $bad) {
            Livewire::test(EditCampaign::class, ['record' => $c->slug])
                ->fillForm(['custom_domain' => $bad])
                ->call('save')
                ->assertHasFormErrors(['custom_domain']);
        }

        Livewire::test(EditCampaign::class, ['record' => $c->slug])
            ->fillForm(['custom_domain' => 'https://Nueva.Tortillas.cr/'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('nueva.tortillas.cr', $c->fresh()->custom_domain);
        $this->assertSame('https://nueva.tortillas.cr', $c->fresh()->publicUrl());
    }
}
