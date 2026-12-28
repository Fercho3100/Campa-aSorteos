<?php

namespace Tests\Feature\Admin;

use App\Actions\Participation\RedeemCode;
use App\Enums\CampaignMode;
use App\Enums\EntryResult;
use App\Exceptions\RedemptionException;
use App\Filament\Resources\Campaigns\CampaignResource;
use App\Filament\Resources\Campaigns\Pages\CreateCampaign;
use App\Filament\Resources\Campaigns\Pages\EditCampaign;
use App\Models\Brand;
use App\Models\Campaign;
use App\Models\Draw;
use App\Models\Entry;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\BuildsCampaigns;
use Tests\TestCase;

class CampaignPanelTest extends TestCase
{
    use BuildsCampaigns, RefreshDatabase;

    private Brand $brand;

    protected function setUp(): void
    {
        parent::setUp();
        $this->brand = Brand::create(['name' => 'Marca', 'slug' => 'marca']);
        $user = User::factory()->create();
        $user->brands()->attach($this->brand);
        $this->actingAs($user);
        Filament::setCurrentPanel('admin');
        Filament::setTenant($this->brand);
        Filament::bootCurrentPanel();
    }

    private function baseData(array $extra = []): array
    {
        return [
            'name' => 'Verano',
            'slug' => 'verano',
            'status' => 'draft',
            'timezone' => 'America/Costa_Rica',
            'starts_at' => '2026-12-01 00:00:00',
            'ends_at' => '2027-01-31 23:59:00',
            'mode' => 'instant_win',
            'activation_method' => 'printed_code',
            'game_type' => 'tombola',
            'win_probability' => '12.5',
            'claim_window_days' => 30,
            ...$extra,
        ];
    }

    public function test_creates_campaign_in_current_brand_with_probability_as_percentage(): void
    {
        Livewire::test(CreateCampaign::class)
            ->fillForm($this->baseData())
            ->call('create')
            ->assertHasNoFormErrors();

        $c = Campaign::where('slug', 'verano')->firstOrFail();
        $this->assertSame($this->brand->id, $c->brand_id);
        $this->assertSame('0.125000', $c->win_probability);
        // 00:00 en Costa Rica = 06:00 UTC (Invariante 6).
        $this->assertSame('2026-12-01 06:00:00', $c->starts_at->utc()->toDateTimeString());

        Livewire::test(EditCampaign::class, ['record' => $c->slug])
            ->assertSchemaStateSet(['win_probability' => '12.5']);
    }

    public function test_choice_questions_require_options(): void
    {
        $question = ['label' => '¿Dónde?', 'key' => 'donde', 'type' => 'select', 'scope' => 'entry', 'options' => [], 'required' => true];

        Livewire::test(CreateCampaign::class)
            ->fillForm($this->baseData(['custom_fields' => [$question]]))
            ->call('create')
            ->assertHasFormErrors();

        $this->assertFalse(Campaign::where('slug', 'verano')->exists());
    }

    public function test_cannot_activate_without_published_terms(): void
    {
        Livewire::test(CreateCampaign::class)
            ->fillForm($this->baseData(['status' => 'active']))
            ->call('create')
            ->assertHasFormErrors(['status']);
    }

    public function test_execute_draw_action_runs_the_draw(): void
    {
        $c = $this->campaign(['brand_id' => $this->brand->id, 'mode' => CampaignMode::ScheduledDraw, 'draw_at' => now()->subMinute()]);
        $prize = $this->prize($c, total: 2);
        foreach ($this->codes($c, 5) as $i => $code) {
            app(RedeemCode::class)->handle($c, $this->participant($c, (string) (100 + $i)), $code);
        }

        Livewire::test(EditCampaign::class, ['record' => $c->slug])
            ->callAction('executeDraw', ['prize_id' => $prize->id, 'winners' => 2, 'alternates' => 1, 'close_remaining' => true])
            ->assertNotified();

        $draw = Draw::firstOrFail();
        $this->assertSame(64, strlen($draw->seed));
        $this->assertSame(2, Entry::where('result', EntryResult::Won)->count());
        $this->assertSame(0, Entry::where('result', EntryResult::PendingDraw)->count());
    }

    public function test_execute_draw_is_hidden_for_other_modes(): void
    {
        $c = $this->campaign(['brand_id' => $this->brand->id]);

        Livewire::test(EditCampaign::class, ['record' => $c->slug])->assertActionHidden('executeDraw');
    }

    /** Todas las pestañas de la campaña se renderizan (atrapa relaciones o columnas rotas). */
    public function test_every_relation_manager_renders(): void
    {
        $c = $this->campaign(['brand_id' => $this->brand->id]);
        $this->prize($c, total: 3, todayQuota: 3);
        [$code] = $this->codes($c, 1);
        try {
            app(RedeemCode::class)->handle($c, $this->participant($c), 'NOEXISTE', ip: '1.2.3.4');
        } catch (RedemptionException) {
        }
        app(RedeemCode::class)->handle($c, $this->participant($c), $code, ip: '1.2.3.4');

        foreach (CampaignResource::getRelations() as $manager) {
            if (! $manager::canViewForRecord($c, EditCampaign::class)) {
                continue;
            }
            Livewire::test($manager, ['ownerRecord' => $c, 'pageClass' => EditCampaign::class])->assertOk();
        }
    }
}
