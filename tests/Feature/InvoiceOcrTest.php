<?php

namespace Tests\Feature;

use App\Actions\Invoices\AnalyzeInvoice;
use App\Actions\Invoices\FillInvoiceFromOcr;
use App\Actions\Participation\SubmitInvoice;
use App\Contracts\InvoiceOcr;
use App\Enums\ActivationMethod;
use App\Enums\EntryResult;
use App\Enums\InvoiceStatus;
use App\Enums\OcrSuggestion;
use App\Exceptions\OcrUnsupportedFile;
use App\Jobs\AnalyzeInvoiceJob;
use App\Models\User;
use App\Services\Ocr\TesseractOcr;
use App\Support\InvoiceTextParser;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\ExecutableFinder;
use Tests\Support\BuildsCampaigns;
use Tests\TestCase;

class InvoiceOcrTest extends TestCase
{
    use BuildsCampaigns, RefreshDatabase;

    private const TICKET = <<<'TXT'
        SUPER DEMO S.A.
        Cédula jurídica 3-101-123456
        FACTURA ELECTRÓNICA
        Consecutivo: 001-00001-01-0000012345
        Clave: 50601122600310112345600100001010000012345100000001
        Fecha: 28/11/2026 14:32
        Tortillas x2          2.400,00
        SUBTOTAL              2.123,89
        IVA 13%                 276,11
        TOTAL               ₡ 2.400,00
        TXT;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    /** OCR simulado que devuelve un texto fijo (o lanza la excepción indicada). */
    private function fakeOcr(string|\Throwable $result): void
    {
        $this->app->instance(InvoiceOcr::class, new class($result) implements InvoiceOcr
        {
            public function __construct(private string|\Throwable $result) {}

            public function enabled(): bool
            {
                return true;
            }

            public function read(string $absolutePath): string
            {
                if ($this->result instanceof \Throwable) {
                    throw $this->result;
                }

                return $this->result;
            }
        });
    }

    private function invoice(array $declared = [], array $rules = [], string $file = 'f.jpg')
    {
        Queue::fake(); // el análisis se llama a mano en estos tests
        $c = $this->campaign([
            'activation_method' => ActivationMethod::Invoice,
            'win_probability' => 1,
            'starts_at' => '2026-11-01 06:00:00',
            'invoice_rules' => $rules ?: null,
        ]);
        $this->prize($c, total: 5, todayQuota: 5);

        $photo = str_ends_with($file, '.heic')
            ? UploadedFile::fake()->create($file, 50, 'image/heic')
            : UploadedFile::fake()->image($file);

        return app(SubmitInvoice::class)->handle($c, $this->participant($c), ['invoice_number' => '001-00001-01-0000012345', ...$declared], $photo);
    }

    public function test_parser_reads_costa_rican_ticket(): void
    {
        $read = InvoiceTextParser::parse(self::TICKET);

        $this->assertContains('00100001010000012345', $read['numbers']);
        $this->assertContains('50601122600310112345600100001010000012345100000001', $read['numbers']);
        $this->assertSame('2026-11-28', $read['date']);
        $this->assertSame(2400.0, $read['total']); // TOTAL, no SUBTOTAL
        $this->assertSame('SUPER DEMO S.A.', $read['store']);
    }

    public function test_matching_ticket_is_suggested_for_approval_but_not_approved(): void
    {
        $this->fakeOcr(self::TICKET);
        $r = $this->invoice(['amount' => 2400, 'store_name' => 'Super Demo'], ['min_amount' => 2000, 'allowed_stores' => ['Super Demo']]);

        $invoice = app(AnalyzeInvoice::class)->handle($r->entry->invoice);

        $this->assertSame(OcrSuggestion::Approve, $invoice->ocr_suggestion);
        $this->assertSame(['pass'], array_values(array_unique(array_column($invoice->ocr_data['checks'], 'status'))));
        // Solo una sugerencia: la factura sigue pendiente y el premio intacto.
        $this->assertSame(InvoiceStatus::Pending, $invoice->fresh()->status);
        $this->assertSame(EntryResult::Won, $r->entry->fresh()->result);
    }

    public function test_mismatches_are_flagged_for_review(): void
    {
        $this->fakeOcr(str_replace('0000012345', '0000099999', self::TICKET));
        $r = $this->invoice(['amount' => 5000], ['min_amount' => 3000]);

        $invoice = app(AnalyzeInvoice::class)->handle($r->entry->invoice);

        $this->assertSame(OcrSuggestion::Review, $invoice->ocr_suggestion);
        $this->assertSame('fail', $invoice->ocr_data['checks']['number']['status']);
        $this->assertSame('fail', $invoice->ocr_data['checks']['amount']['status']);
        $this->assertStringContainsString('menor que el mínimo', $invoice->ocr_data['checks']['amount']['detail']);
    }

    /** Campaña que empieza hoy (00:00 en Costa Rica = 06:00 UTC) y factura de hoy: no debe marcarse fuera de rango. */
    public function test_date_check_uses_local_calendar_days(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-30 10:00', 'America/Costa_Rica'));
        $this->fakeOcr(str_replace('28/11/2026', '30/11/2026', self::TICKET));
        Queue::fake();
        $c = $this->campaign([
            'activation_method' => ActivationMethod::Invoice,
            'starts_at' => CarbonImmutable::parse('2026-11-30 00:00', 'America/Costa_Rica')->utc(),
        ]);
        $r = app(SubmitInvoice::class)->handle($c, $this->participant($c), ['invoice_number' => '001-00001-01-0000012345'], UploadedFile::fake()->image('f.jpg'));

        $invoice = app(AnalyzeInvoice::class)->handle($r->entry->invoice);

        $this->assertSame('pass', $invoice->ocr_data['checks']['date']['status'], $invoice->ocr_data['checks']['date']['detail']);
    }

    public function test_unreadable_unsupported_and_failed(): void
    {
        $this->fakeOcr("  \n ~ ");
        $this->assertSame(OcrSuggestion::Unreadable, app(AnalyzeInvoice::class)->handle($this->invoice()->entry->invoice)->ocr_suggestion);

        $this->fakeOcr(new OcrUnsupportedFile('HEIC'));
        $this->assertSame('unsupported', app(AnalyzeInvoice::class)->handle($this->invoice()->entry->invoice)->ocr_status);

        $this->fakeOcr(new \RuntimeException('tesseract explotó'));
        $failed = app(AnalyzeInvoice::class)->handle($this->invoice()->entry->invoice);
        $this->assertSame('failed', $failed->ocr_status);
        $this->assertNull($failed->ocr_suggestion);
    }

    public function test_analysis_is_queued_only_when_ocr_is_enabled(): void
    {
        $this->invoice(); // OCR_DRIVER=none por defecto
        Queue::assertNotPushed(AnalyzeInvoiceJob::class);

        $this->fakeOcr(self::TICKET);
        $r = $this->invoice();
        Queue::assertPushed(AnalyzeInvoiceJob::class, fn ($job) => $job->invoiceId === $r->entry->invoice_id);
        $this->assertSame('pending', $r->entry->invoice->fresh()->ocr_status);
    }

    public function test_fill_only_completes_empty_fields(): void
    {
        $this->fakeOcr(self::TICKET);
        $r = $this->invoice(['store_name' => 'Lo que escribió la persona']);
        $invoice = app(AnalyzeInvoice::class)->handle($r->entry->invoice);
        $admin = User::factory()->create();

        $filled = app(FillInvoiceFromOcr::class)->handle($invoice, $admin);

        $this->assertSame(['amount', 'purchase_date'], $filled);
        $invoice->refresh();
        $this->assertSame('2400.00', $invoice->amount);
        $this->assertSame('2026-11-28', $invoice->purchase_date->toDateString());
        $this->assertSame('Lo que escribió la persona', $invoice->store_name);
        $this->assertSame($admin->id, $invoice->ocr_data['filled'][0]['by']);
        $this->assertSame([], app(FillInvoiceFromOcr::class)->handle($invoice, $admin));
    }

    /** Integración con Tesseract real: una factura generada con texto nítido. */
    public function test_real_tesseract_reads_a_generated_invoice(): void
    {
        if (! (new ExecutableFinder)->find('tesseract')) {
            $this->markTestSkipped('tesseract no está instalado');
        }

        $font = '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf';
        $img = imagecreatetruecolor(900, 600);
        imagefill($img, 0, 0, imagecolorallocate($img, 255, 255, 255));
        $ink = imagecolorallocate($img, 20, 20, 20);
        foreach (['SUPER DEMO S.A.', 'Factura 001-00001-01-0000012345', 'Fecha: 28/11/2026', 'TOTAL 2.400,00'] as $i => $line) {
            imagettftext($img, 28, 0, 40, 90 + $i * 110, $ink, $font, $line);
        }
        $path = sys_get_temp_dir().'/ocr-test-'.getmypid().'.png';
        imagepng($img, $path);

        $read = InvoiceTextParser::parse((new TesseractOcr)->read($path));
        @unlink($path);

        $this->assertContains('00100001010000012345', $read['numbers']);
        $this->assertSame('2026-11-28', $read['date']);
        $this->assertSame(2400.0, $read['total']);
    }
}
