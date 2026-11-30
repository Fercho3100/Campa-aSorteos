<?php

namespace Tests\Feature;

use App\Actions\Participation\RedeemCode;
use App\Enums\CampaignMode;
use App\Enums\LossReason;
use App\Models\WinningMoment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsCampaigns;
use Tests\TestCase;

class WinningMomentsTest extends TestCase
{
    use BuildsCampaigns, RefreshDatabase;

    public function test_first_valid_entry_after_moment_wins_and_next_does_not(): void
    {
        $c = $this->campaign(['mode' => CampaignMode::WinningMoments]);
        $prize = $this->prize($c, total: 5);
        WinningMoment::create(['campaign_id' => $c->id, 'prize_id' => $prize->id, 'moment_at' => now()->subMinutes(5)]);
        WinningMoment::create(['campaign_id' => $c->id, 'prize_id' => $prize->id, 'moment_at' => now()->addHour()]);
        [$a, $b] = $this->codes($c, 2);

        $first = app(RedeemCode::class)->handle($c, $this->participant($c, '1'), $a);
        $second = app(RedeemCode::class)->handle($c, $this->participant($c, '2'), $b);

        $this->assertTrue($first->won());
        $this->assertFalse($second->won());
        $this->assertSame(LossReason::NoMomentOpen, $second->entry->loss_reason);
        $this->assertSame($first->entry->id, WinningMoment::whereNotNull('claimed_at')->first()->claimed_by_entry_id);
    }
}
