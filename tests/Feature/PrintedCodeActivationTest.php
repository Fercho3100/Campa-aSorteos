<?php

namespace Tests\Feature;

use App\Actions\Participation\RedeemCode;
use App\Enums\AttemptOutcome;
use App\Enums\EntryResult;
use App\Enums\LossReason;
use App\Exceptions\RedemptionException;
use App\Models\RedemptionAttempt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsCampaigns;
use Tests\TestCase;

class PrintedCodeActivationTest extends TestCase
{
    use BuildsCampaigns, RefreshDatabase;

    private function redeem(...$args)
    {
        return app(RedeemCode::class)->handle(...$args);
    }

    public function test_invalid_code_is_rejected_and_logged(): void
    {
        $c = $this->campaign();
        $p = $this->participant($c);

        try {
            $this->redeem($c, $p, 'NOEXISTE');
            $this->fail('Debió lanzar excepción');
        } catch (RedemptionException $e) {
            $this->assertSame(AttemptOutcome::InvalidCode, $e->outcome);
        }

        $this->assertSame(1, RedemptionAttempt::where('outcome', 'invalid_code')->count());
    }

    public function test_code_cannot_be_used_twice(): void
    {
        $c = $this->campaign(['win_probability' => 0]);
        [$code] = $this->codes($c, 1);
        $p = $this->participant($c);

        $this->redeem($c, $p, $code);

        $this->expectExceptionObject(new RedemptionException(AttemptOutcome::AlreadyUsed));
        $this->redeem($c, $this->participant($c, '202220222'), $code);
    }

    public function test_code_input_is_normalized(): void
    {
        $c = $this->campaign(['win_probability' => 0]);
        $this->codes($c, 1);

        $result = $this->redeem($c, $this->participant($c), ' test-000 001 ');

        $this->assertSame(EntryResult::Lost, $result->entry->result);
    }

    public function test_wins_when_roll_passes_and_quota_available(): void
    {
        $c = $this->campaign(['win_probability' => 1]);
        $prize = $this->prize($c, total: 5, todayQuota: 2);
        [$code] = $this->codes($c, 1);

        $result = $this->redeem($c, $this->participant($c), $code);

        $this->assertTrue($result->won());
        $this->assertSame($prize->id, $result->award->prize_id);
        $this->assertSame(1, $prize->fresh()->awarded_count);
    }

    public function test_daily_quota_caps_winners_even_with_100_percent_probability(): void
    {
        $c = $this->campaign(['win_probability' => 1]);
        $this->prize($c, total: 100, todayQuota: 2);
        $codes = $this->codes($c, 4);

        $wins = 0;
        foreach ($codes as $i => $code) {
            $r = $this->redeem($c, $this->participant($c, (string) (300000000 + $i)), $code);
            $wins += $r->won() ? 1 : 0;
            if (! $r->won()) {
                $this->assertSame(LossReason::NoQuotaAvailable, $r->entry->loss_reason);
            }
        }

        $this->assertSame(2, $wins);
    }

    public function test_total_prize_stock_is_never_exceeded(): void
    {
        $c = $this->campaign(['win_probability' => 1]);
        $prize = $this->prize($c, total: 1, todayQuota: 10);
        $codes = $this->codes($c, 3);

        foreach ($codes as $i => $code) {
            $this->redeem($c, $this->participant($c, (string) (400000000 + $i)), $code);
        }

        $this->assertSame(1, $prize->fresh()->awarded_count);
    }

    public function test_max_wins_per_participant(): void
    {
        $c = $this->campaign(['win_probability' => 1, 'max_wins_per_participant' => 1]);
        $this->prize($c, total: 10, todayQuota: 10);
        [$a, $b] = $this->codes($c, 2);
        $p = $this->participant($c);

        $this->assertTrue($this->redeem($c, $p, $a)->won());
        $second = $this->redeem($c, $p, $b);

        $this->assertFalse($second->won());
        $this->assertSame(LossReason::ParticipantWinLimit, $second->entry->loss_reason);
    }

    public function test_entry_limit_per_participant(): void
    {
        $c = $this->campaign(['win_probability' => 0, 'max_entries_per_participant' => 1]);
        [$a, $b] = $this->codes($c, 2);
        $p = $this->participant($c);

        $this->redeem($c, $p, $a);

        $this->expectExceptionObject(new RedemptionException(AttemptOutcome::EntryLimit));
        $this->redeem($c, $p, $b);
    }

    public function test_closed_campaign_rejects_codes(): void
    {
        $c = $this->campaign(['ends_at' => now()->subMinute()]);
        [$code] = $this->codes($c, 1);

        $this->expectExceptionObject(new RedemptionException(AttemptOutcome::CampaignClosed));
        $this->redeem($c, $this->participant($c), $code);
    }
}
