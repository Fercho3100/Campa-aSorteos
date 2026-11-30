<?php

namespace Tests\Feature;

use App\Actions\Participation\RedeemCode;
use App\Actions\Participation\SubmitInvoice;
use App\Enums\ActivationMethod;
use App\Support\BrandDashboardStats;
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
        ], BrandDashboardStats::for($c->brand));
    }
}
