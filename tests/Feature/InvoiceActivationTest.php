<?php

namespace Tests\Feature;

use App\Actions\Participation\ReviewInvoice;
use App\Actions\Participation\SubmitInvoice;
use App\Enums\ActivationMethod;
use App\Enums\AttemptOutcome;
use App\Enums\AwardStatus;
use App\Enums\EntryResult;
use App\Enums\InvoiceStatus;
use App\Exceptions\RedemptionException;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Tests\Support\BuildsCampaigns;
use Tests\TestCase;

class InvoiceActivationTest extends TestCase
{
    use BuildsCampaigns, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function submit($c, $p, string $number, ?UploadedFile $photo = null, array $extra = [], array $answers = [])
    {
        return app(SubmitInvoice::class)->handle(
            $c, $p, ['invoice_number' => $number, ...$extra],
            $photo ?? UploadedFile::fake()->image('f.jpg', random_int(200, 900), random_int(200, 900)),
            $answers,
        );
    }

    private function invoiceCampaign(array $attrs = [])
    {
        return $this->campaign(['activation_method' => ActivationMethod::Invoice, ...$attrs]);
    }

    public function test_invoice_creates_pending_invoice_and_entry(): void
    {
        $c = $this->invoiceCampaign(['win_probability' => 0]);

        $r = $this->submit($c, $this->participant($c), '001-00001-01-0000012345');

        $this->assertSame(ActivationMethod::Invoice, $r->entry->activation_method);
        $this->assertSame(InvoiceStatus::Pending, $r->entry->invoice->status);
        $this->assertSame('00100001010000012345', $r->entry->invoice->invoice_number);
        Storage::disk('local')->assertExists($r->entry->invoice->photo_path);
    }

    public function test_same_invoice_number_cannot_be_used_twice_even_with_different_format(): void
    {
        $c = $this->invoiceCampaign(['win_probability' => 0]);
        $this->submit($c, $this->participant($c, '1'), '001-0001');

        $this->expectExceptionObject(new RedemptionException(AttemptOutcome::DuplicateInvoice));
        $this->submit($c, $this->participant($c, '2'), '0010001');
    }

    public function test_same_photo_cannot_be_reused_with_another_number(): void
    {
        $c = $this->invoiceCampaign(['win_probability' => 0]);
        $photo = UploadedFile::fake()->image('a.jpg', 640, 480);
        $this->submit($c, $this->participant($c, '1'), 'AAA111', $photo);

        $this->expectExceptionObject(new RedemptionException(AttemptOutcome::DuplicateInvoice));
        $this->submit($c, $this->participant($c, '2'), 'BBB222', UploadedFile::fake()->image('b.jpg', 640, 480));
    }

    public function test_invoice_rules_min_amount(): void
    {
        $c = $this->invoiceCampaign(['invoice_rules' => ['min_amount' => 5000]]);

        $this->expectException(ValidationException::class);
        $this->submit($c, $this->participant($c), 'X1', extra: ['amount' => 3000]);
    }

    public function test_rejecting_winning_invoice_releases_prize(): void
    {
        $c = $this->invoiceCampaign(['win_probability' => 1]);
        $prize = $this->prize($c, total: 1, todayQuota: 1);
        $r = $this->submit($c, $this->participant($c), 'GANADORA1');
        $this->assertTrue($r->won());
        $this->assertSame(1, $prize->fresh()->awarded_count);

        $admin = User::factory()->create();
        app(ReviewInvoice::class)->reject($r->entry->invoice, $admin, 'Foto ilegible');

        $this->assertSame(0, $prize->fresh()->awarded_count);
        $this->assertSame(AwardStatus::Rejected, $r->award->fresh()->status);
        $this->assertSame(EntryResult::Lost, $r->entry->fresh()->result);

        // El cupo liberado lo puede ganar la siguiente factura válida.
        $next = $this->submit($c, $this->participant($c, '9'), 'SIGUIENTE1');
        $this->assertTrue($next->won());
    }

    public function test_code_campaign_does_not_accept_invoices(): void
    {
        $c = $this->campaign(); // printed_code

        $this->expectExceptionObject(new RedemptionException(AttemptOutcome::WrongMethod));
        $this->submit($c, $this->participant($c), 'X1');
    }

    public function test_approved_invoice_cannot_be_rejected_and_prize_stays_awarded(): void
    {
        $c = $this->invoiceCampaign(['win_probability' => 1]);
        $prize = $this->prize($c, total: 1, todayQuota: 1);
        $r = $this->submit($c, $this->participant($c), 'GANADORA1');
        $admin = User::factory()->create();
        app(ReviewInvoice::class)->approve($r->entry->invoice, $admin);

        try {
            app(ReviewInvoice::class)->reject($r->entry->invoice->fresh(), $admin, 'Cambio de opinión');
            $this->fail('Debió impedir revisar dos veces');
        } catch (InvalidArgumentException) {
        }

        $this->assertSame(1, $prize->fresh()->awarded_count);
        $this->assertSame(InvoiceStatus::Approved, $r->entry->invoice->fresh()->status);
        $this->assertSame(EntryResult::Won, $r->entry->fresh()->result);
    }

    public function test_rejected_invoice_cannot_be_approved(): void
    {
        $c = $this->invoiceCampaign(['win_probability' => 0]);
        $r = $this->submit($c, $this->participant($c), 'X1');
        $admin = User::factory()->create();
        app(ReviewInvoice::class)->reject($r->entry->invoice, $admin, 'Ilegible');

        $this->expectException(InvalidArgumentException::class);
        app(ReviewInvoice::class)->approve($r->entry->invoice, $admin);
    }
}
