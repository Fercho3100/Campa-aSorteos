<?php

namespace Tests\Feature;

use App\Actions\ExecuteDraw;
use App\Actions\Participation\RedeemCode;
use App\Actions\Participation\ReviewInvoice;
use App\Actions\Participation\SubmitInvoice;
use App\Enums\ActivationMethod;
use App\Enums\CampaignMode;
use App\Events\PrizeWon;
use App\Mail\InvoiceRejectedMail;
use App\Mail\PrizeWonMail;
use App\Models\User;
use App\Support\VoucherPdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\Support\BuildsCampaigns;
use Tests\TestCase;

class WinnerNotificationsTest extends TestCase
{
    use BuildsCampaigns, RefreshDatabase;

    public function test_winner_gets_mail_with_pdf_voucher_and_loser_does_not(): void
    {
        Mail::fake();
        $c = $this->campaign(['win_probability' => 1, 'max_wins_per_participant' => 1]);
        $this->prize($c, total: 5, todayQuota: 5);
        [$a, $b] = $this->codes($c, 2);
        $p = $this->participant($c);

        $award = app(RedeemCode::class)->handle($c, $p, $a)->award;
        app(RedeemCode::class)->handle($c, $p, $b); // pierde por límite de premios

        Mail::assertSent(PrizeWonMail::class, 1);
        Mail::assertSent(PrizeWonMail::class, function (PrizeWonMail $mail) use ($award, $p) {
            return $mail->hasTo($p->email)
                && $mail->award->is($award)
                && collect($mail->attachments())->contains(fn ($a) => $a->as === VoucherPdf::filename($award) && $a->mime === 'application/pdf')
                && str_contains($mail->render(), $award->voucher_code);
        });
    }

    public function test_draw_winners_get_mail(): void
    {
        Mail::fake();
        $c = $this->campaign(['mode' => CampaignMode::ScheduledDraw, 'draw_at' => now()->subMinute()]);
        $prize = $this->prize($c, total: 2);
        foreach ($this->codes($c, 4) as $i => $code) {
            app(RedeemCode::class)->handle($c, $this->participant($c, (string) (10 + $i)), $code);
        }
        Mail::assertNothingSent();

        app(ExecuteDraw::class)->handle($c, $prize, winners: 2);

        Mail::assertSent(PrizeWonMail::class, 2);
    }

    public function test_no_event_when_the_transaction_rolls_back(): void
    {
        Event::fake([PrizeWon::class]);
        $c = $this->campaign(['win_probability' => 1]);
        $this->prize($c, total: 5, todayQuota: 5);
        [$code] = $this->codes($c, 1);

        try {
            DB::transaction(function () use ($c, $code) {
                app(RedeemCode::class)->handle($c, $this->participant($c), $code);
                throw new RuntimeException('falla posterior');
            });
        } catch (RuntimeException) {
        }

        Event::assertNotDispatched(PrizeWon::class);
    }

    public function test_invoice_prize_mail_warns_about_review_and_rejection_mail_has_reason(): void
    {
        Mail::fake();
        Storage::fake('local');
        $c = $this->campaign(['activation_method' => ActivationMethod::Invoice, 'win_probability' => 1]);
        $this->prize($c, total: 5, todayQuota: 5);
        $p = $this->participant($c);
        $r = app(SubmitInvoice::class)->handle($c, $p, ['invoice_number' => 'F-9'], UploadedFile::fake()->image('f.jpg'));

        Mail::assertSent(PrizeWonMail::class, fn (PrizeWonMail $m) => str_contains($m->render(), 'vamos a revisar'));

        app(ReviewInvoice::class)->reject($r->entry->invoice, User::factory()->create(), 'La foto está borrosa');

        Mail::assertSent(InvoiceRejectedMail::class, function (InvoiceRejectedMail $m) use ($p) {
            $html = $m->render();

            return $m->hasTo($p->email) && str_contains($html, 'La foto está borrosa') && str_contains($html, 'quedó anulado');
        });
    }

    public function test_voucher_pdf_is_a_pdf(): void
    {
        $c = $this->campaign(['win_probability' => 1]);
        $this->prize($c, total: 1, todayQuota: 1);
        [$code] = $this->codes($c, 1);
        $award = app(RedeemCode::class)->handle($c, $this->participant($c), $code)->award;

        $this->assertStringStartsWith('%PDF', VoucherPdf::render($award));
    }
}
