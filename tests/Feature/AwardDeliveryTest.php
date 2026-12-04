<?php

namespace Tests\Feature;

use App\Actions\Awards\DeliverAward;
use App\Actions\Awards\ValidateAward;
use App\Actions\Participation\RedeemCode;
use App\Actions\Participation\ReviewInvoice;
use App\Actions\Participation\SubmitInvoice;
use App\Enums\ActivationMethod;
use App\Enums\AwardStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\Support\BuildsCampaigns;
use Tests\TestCase;

class AwardDeliveryTest extends TestCase
{
    use BuildsCampaigns, RefreshDatabase;

    private function invoiceWin()
    {
        Storage::fake('local');
        $c = $this->campaign(['activation_method' => ActivationMethod::Invoice, 'win_probability' => 1]);
        $this->prize($c, total: 5, todayQuota: 5);

        return app(SubmitInvoice::class)->handle($c, $this->participant($c), ['invoice_number' => 'F-1'], UploadedFile::fake()->image('f.jpg', 300, 400));
    }

    public function test_code_award_goes_pending_validated_delivered(): void
    {
        $c = $this->campaign(['win_probability' => 1]);
        $this->prize($c, total: 5, todayQuota: 5);
        [$code] = $this->codes($c, 1);
        $award = app(RedeemCode::class)->handle($c, $this->participant($c), $code)->award;
        $admin = User::factory()->create();

        app(ValidateAward::class)->handle($award, $admin);
        $award = app(DeliverAward::class)->handle($award, $admin, 'Entregado en sucursal');

        $this->assertSame(AwardStatus::Delivered, $award->status);
        $this->assertNotNull($award->delivered_at);
        $this->assertSame($admin->id, $award->handled_by);
    }

    public function test_cannot_deliver_without_validating_first(): void
    {
        $r = $this->invoiceWin();

        $this->expectException(InvalidArgumentException::class);
        app(DeliverAward::class)->handle($r->award, User::factory()->create());
    }

    public function test_cannot_deliver_invoice_prize_while_invoice_is_pending(): void
    {
        $r = $this->invoiceWin();
        $admin = User::factory()->create();
        app(ValidateAward::class)->handle($r->award, $admin);

        try {
            app(DeliverAward::class)->handle($r->award, $admin);
            $this->fail('Debió bloquear la entrega');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('factura', $e->getMessage());
        }

        $this->assertSame(AwardStatus::Validated, $r->award->fresh()->status);

        app(ReviewInvoice::class)->approve($r->entry->invoice, $admin);
        $this->assertSame(AwardStatus::Delivered, app(DeliverAward::class)->handle($r->award, $admin)->status);
    }

    public function test_rejected_invoice_award_cannot_be_validated_or_delivered(): void
    {
        $r = $this->invoiceWin();
        $admin = User::factory()->create();
        app(ReviewInvoice::class)->reject($r->entry->invoice, $admin, 'Falsa');

        $this->expectException(InvalidArgumentException::class);
        app(ValidateAward::class)->handle($r->award, $admin);
    }
}
