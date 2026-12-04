<?php

namespace Tests\Feature;

use App\Actions\ExecuteDraw;
use App\Actions\Participation\RedeemCode;
use App\Actions\PlanWeeklyQuotas;
use App\Enums\CampaignMode;
use App\Enums\EntryResult;
use App\Models\Entry;
use App\Models\PrizeQuota;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsCampaigns;
use Tests\TestCase;
use InvalidArgumentException;

class ScheduledDrawAndQuotasTest extends TestCase
{
    use BuildsCampaigns, RefreshDatabase;

    public function test_draw_picks_distinct_participants_and_records_seed(): void
    {
        $c = $this->campaign(['mode' => CampaignMode::ScheduledDraw, 'draw_at' => now()->subMinute()]);
        $prize = $this->prize($c, total: 3);
        $codes = $this->codes($c, 10);

        // 5 personas con 2 participaciones cada una
        foreach ($codes as $i => $code) {
            $p = $this->participant($c, (string) (500 + intdiv($i, 2)));
            $r = app(RedeemCode::class)->handle($c, $p, $code);
            $this->assertSame(EntryResult::PendingDraw, $r->entry->result);
        }

        $draw = app(ExecuteDraw::class)->handle($c, $prize, winners: 3, alternates: 1, closeRemaining: true);

        $winners = Entry::where('result', EntryResult::Won)->get();
        $this->assertCount(3, $winners);
        $this->assertCount(3, $winners->pluck('participant_id')->unique());
        $this->assertSame(64, strlen($draw->seed));
        $this->assertSame(10, $draw->eligible_count);
        $this->assertSame(1, $draw->alternates_count);
        $this->assertSame(0, Entry::where('result', EntryResult::PendingDraw)->count());
        $this->assertSame(3, $prize->fresh()->awarded_count);
    }

    public function test_draw_checks_stock_against_locked_prize_row(): void
    {
        $c = $this->campaign(['mode' => CampaignMode::ScheduledDraw, 'draw_at' => now()->subMinute()]);
        $prize = $this->prize($c, total: 2);
        foreach ($this->codes($c, 4) as $i => $code) {
            app(RedeemCode::class)->handle($c, $this->participant($c, (string) (700 + $i)), $code);
        }

        app(ExecuteDraw::class)->handle($c, $prize, winners: 2);

        // $prize es la instancia vieja (awarded_count = 0 en memoria): el segundo sorteo
        // debe ver el valor real de la fila bloqueada y negarse.
        $this->expectException(InvalidArgumentException::class);
        try {
            app(ExecuteDraw::class)->handle($c, $prize, winners: 1);
        } finally {
            $this->assertSame(2, $prize->fresh()->awarded_count);
        }
    }

    public function test_weekly_plan_creates_daily_quotas_for_selected_weekdays(): void
    {
        $c = $this->campaign(['starts_at' => now()->startOfWeek(), 'ends_at' => now()->startOfWeek()->addWeeks(4)->subSecond()]);
        $prize = $this->prize($c, total: 1000);

        $summary = app(PlanWeeklyQuotas::class)->handle($c, $prize, [1 => 3, 3 => 5, 5 => 7]);

        $this->assertGreaterThan(0, $summary['days']);
        $this->assertFalse($summary['exceeds_stock']);
        $weekdays = PrizeQuota::all()->map(fn ($q) => $q->date->isoWeekday())->unique()->sort()->values()->all();
        $this->assertEmpty(array_diff($weekdays, [1, 3, 5]));
    }
}
