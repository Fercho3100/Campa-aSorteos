<?php

namespace Tests\Feature;

use App\Actions\Participation\RedeemCode;
use App\Enums\CampaignMode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsCampaigns;
use Tests\TestCase;

/** La vista de resultado presenta con un juego el resultado ya guardado (Invariante 3). */
class GameTest extends TestCase
{
    use BuildsCampaigns, RefreshDatabase;

    private function playResult(array $attrs, float $probability)
    {
        $c = $this->campaign([...$attrs, 'win_probability' => $probability]);
        $this->prize($c, total: 5, todayQuota: 5);
        [$code] = $this->codes($c, 1);
        $p = $this->participant($c);
        $entry = app(RedeemCode::class)->handle($c, $p, $code)->entry;

        return $this->withSession(["campaign.{$c->id}.participant" => $p->id])
            ->get(route('campaign.result', [$c, $entry]));
    }

    public function test_each_game_type_renders_its_game_with_the_saved_result(): void
    {
        foreach (['tombola', 'ruleta', 'raspadita'] as $game) {
            $this->playResult(['game_type' => $game], 1)
                ->assertOk()
                ->assertSee('data-game="'.$game.'"', false)
                ->assertSee("{$game}({ result: 'won'", false)
                ->assertSee('¡Ganaste');
        }

        $this->playResult(['game_type' => 'ruleta'], 0)
            ->assertSee("ruleta({ result: 'lost'", false)
            ->assertSee('Esta vez no ganaste');
    }

    public function test_unknown_game_type_falls_back_to_tombola(): void
    {
        $this->playResult(['game_type' => 'pinball'], 0)->assertSee('data-game="tombola"', false);
    }

    public function test_pending_draw_has_no_game(): void
    {
        $this->playResult(['mode' => CampaignMode::ScheduledDraw, 'draw_at' => now()->addWeek()], 1)
            ->assertOk()
            ->assertDontSee('data-game', false)
            ->assertSee('quedó registrada');
    }

    public function test_preview_requires_login_and_brand_access_and_creates_nothing(): void
    {
        $c = $this->campaign();
        $url = route('campaign.game-preview', [$c, 'gana']).'?juego=raspadita';

        $this->get($url)->assertRedirect();

        $outsider = User::factory()->create();
        $this->actingAs($outsider)->get($url)->assertForbidden();

        $member = User::factory()->create();
        $member->brands()->attach($c->brand_id);
        $this->actingAs($member)->get($url)
            ->assertOk()
            ->assertSee('Vista previa')
            ->assertSee('data-game="raspadita"', false)
            ->assertSee("raspadita({ result: 'won'", false);

        $this->actingAs($member)->get(route('campaign.game-preview', [$c, 'trampa']))->assertNotFound();
        $this->assertSame(0, $c->entries()->count());
        $this->assertSame(0, $c->awards()->count());
    }
}
