<?php

namespace Tests\Feature;

use App\Actions\Participation\RedeemCode;
use App\Actions\Participation\SubmitInvoice;
use App\Enums\ActivationMethod;
use App\Exceptions\RedemptionException;
use App\Models\PrizeQuota;
use App\Support\BrandDashboardStats;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\BuildsCampaigns;
use Tests\TestCase;

class BrandDashboardStatsTest extends TestCase
{
    use BuildsCampaigns, RefreshDatabase;

    public function test_counts_today_activations_quota_and_pending_invoices_per_brand(): void
    {
        Storage::fake('local');
        $c = $this->campaign(['win_probability' => 1]);
        $this->prize($c, total: 10, todayQuota: 3);
        [$a, $b] = $this->codes($c, 2);
        app(RedeemCode::class)->handle($c, $this->participant($c, '1'), $a);
        app(RedeemCode::class)->handle($c, $this->participant($c, '2'), $b);

        $inv = $this->campaign(['brand_id' => $c->brand_id, 'activation_method' => ActivationMethod::Invoice, 'win_probability' => 0]);
        app(SubmitInvoice::class)->handle($inv, $this->participant($inv), ['invoice_number' => 'X1'], UploadedFile::fake()->image('f.jpg'));

        $other = $this->campaign(); // otra marca: no cuenta
        [$code] = $this->codes($other, 1);
        app(RedeemCode::class)->handle($other, $this->participant($other), $code);

        $this->assertSame([
            'activations' => 3,
            'awarded_today' => 2,
            'quota_today' => 3,
            'pending_invoices' => 1,
            'pending_winning_invoices' => 0,
            'pending_delivery' => 2,
        ], BrandDashboardStats::for($c->brand));
    }

    public function test_daily_series_use_campaign_local_day(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-10 12:00', 'America/Costa_Rica'));
        $c = $this->campaign(['win_probability' => 1, 'starts_at' => now()->subDays(20), 'ends_at' => now()->addDays(20)]);
        $prize = $this->prize($c, total: 50);
        PrizeQuota::create(['campaign_id' => $c->id, 'prize_id' => $prize->id, 'date' => '2026-12-09', 'max_awards' => 4]);
        PrizeQuota::create(['campaign_id' => $c->id, 'prize_id' => $prize->id, 'date' => '2026-12-10', 'max_awards' => 3]);
        $codes = $this->codes($c, 3);

        // 9 dic 23:30 en Costa Rica = 10 dic 05:30 UTC: debe contar el 9 (día local), no el 10.
        $this->travelTo(CarbonImmutable::parse('2026-12-09 23:30', 'America/Costa_Rica'));
        app(RedeemCode::class)->handle($c, $this->participant($c, '1'), $codes[0]);
        $this->travelTo(CarbonImmutable::parse('2026-12-10 08:00', 'America/Costa_Rica'));
        app(RedeemCode::class)->handle($c, $this->participant($c, '2'), $codes[1]);
        app(RedeemCode::class)->handle($c, $this->participant($c, '3'), $codes[2]);

        $activations = BrandDashboardStats::activationsByDay($c->brand, 3);
        $this->assertSame(['2026-12-08' => 0, '2026-12-09' => 1, '2026-12-10' => 2], $activations);

        $vsQuota = BrandDashboardStats::awardsVsQuotaByDay($c->brand, 2);
        $this->assertSame(['2026-12-09' => ['awarded' => 1, 'quota' => 4], '2026-12-10' => ['awarded' => 2, 'quota' => 3]], $vsQuota);
    }

    public function test_failed_attempts_grouped_by_ip_only_for_the_brand(): void
    {
        $c = $this->campaign();
        $p = $this->participant($c);
        foreach (['1.1.1.1', '1.1.1.1', '1.1.1.1', '2.2.2.2'] as $ip) {
            try {
                app(RedeemCode::class)->handle($c, $p, 'NOEXISTE', ip: $ip);
            } catch (RedemptionException) {
            }
        }
        $other = $this->campaign();
        try {
            app(RedeemCode::class)->handle($other, $this->participant($other), 'X', ip: '9.9.9.9');
        } catch (RedemptionException) {
        }

        $rows = BrandDashboardStats::failedAttemptsByIpQuery($c->brand)->orderByDesc('failed')->get();

        $this->assertSame(['1.1.1.1' => 3, '2.2.2.2' => 1], $rows->pluck('failed', 'ip')->map(fn ($n) => (int) $n)->all());
    }
}
