<?php

namespace Tests\Feature;

use App\Actions\Campaigns\CreateCodeBatch;
use App\Actions\Campaigns\GenerateWinningMoments;
use App\Actions\Campaigns\PublishCampaignTerms;
use App\Enums\ActivationMethod;
use App\Jobs\GenerateCodeBatch;
use App\Models\Code;
use App\Models\CodeBatch;
use App\Models\WinningMoment;
use App\Support\CustomFieldKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\Support\BuildsCampaigns;
use Tests\TestCase;

class CampaignAdminActionsTest extends TestCase
{
    use BuildsCampaigns, RefreshDatabase;

    public function test_publishing_terms_creates_next_version_and_keeps_previous_intact(): void
    {
        $c = $this->campaign(); // ya trae la versión 1
        $v1 = $c->currentTerms;

        $v2 = app(PublishCampaignTerms::class)->handle($c, '<p>Bases v2</p>');

        $this->assertSame(2, $v2->version);
        $this->assertNotNull($v2->published_at);
        $this->assertSame($v2->id, $c->fresh()->currentTerms->id);
        $this->assertSame('Bases de prueba', $v1->fresh()->body);
        $this->assertSame(3, app(PublishCampaignTerms::class)->handle($c, 'v3')->version);
    }

    public function test_generates_random_moments_inside_range(): void
    {
        $c = $this->campaign();
        $prize = $this->prize($c);
        $from = now()->startOfHour();
        $to = now()->addDays(3);

        $n = app(GenerateWinningMoments::class)->handle($c, $prize, 25, $from, $to);

        $this->assertSame(25, $n);
        $moments = WinningMoment::where('prize_id', $prize->id)->get();
        $this->assertCount(25, $moments);
        foreach ($moments as $m) {
            $this->assertTrue($m->moment_at->between($from, $to));
            $this->assertNull($m->claimed_at);
        }
    }

    public function test_moments_cannot_fall_outside_campaign_or_use_foreign_prize(): void
    {
        $c = $this->campaign();
        $other = $this->campaign();

        try {
            app(GenerateWinningMoments::class)->handle($c, $this->prize($other), 1, now(), now()->addDay());
            $this->fail('Premio ajeno');
        } catch (InvalidArgumentException) {
        }

        $this->expectException(InvalidArgumentException::class);
        app(GenerateWinningMoments::class)->handle($c, $this->prize($c), 1, now(), now()->addDays(90));
    }

    public function test_creating_code_batch_dispatches_generation(): void
    {
        Queue::fake();
        $c = $this->campaign();

        $batch = app(CreateCodeBatch::class)->handle($c, ['name' => 'Imprenta 1', 'quantity' => 500, 'prefix' => 'tv-', 'length' => 8]);

        $this->assertSame('pending', $batch->status);
        $this->assertSame('TV', $batch->prefix);
        Queue::assertPushed(GenerateCodeBatch::class, fn ($job) => $job->batchId === $batch->id);
    }

    public function test_generated_batch_has_unique_codes_and_csv(): void
    {
        Storage::fake('local');
        $c = $this->campaign();

        $batch = app(CreateCodeBatch::class)->handle($c, ['name' => 'Lote', 'quantity' => 1200]); // cola sync en tests

        $batch->refresh();
        $this->assertSame('ready', $batch->status);
        $this->assertSame(1200, Code::where('code_batch_id', $batch->id)->distinct()->count('code'));
        Storage::disk('local')->assertExists($batch->export_path);
    }

    public function test_invoice_campaign_rejects_code_batches(): void
    {
        $c = $this->campaign(['activation_method' => ActivationMethod::Invoice]);

        $this->expectException(InvalidArgumentException::class);
        app(CreateCodeBatch::class)->handle($c, ['name' => 'X', 'quantity' => 10]);
    }

    public function test_custom_field_key_from_label(): void
    {
        $this->assertSame('donde_compraste', CustomFieldKey::fromLabel('¿Dónde compraste?'));
        $this->assertSame('donde_compraste_2', CustomFieldKey::fromLabel('¿Dónde compraste?', ['donde_compraste']));
        $this->assertSame('donde_compraste_3', CustomFieldKey::fromLabel('Dónde compraste', ['donde_compraste', 'donde_compraste_2']));
        $this->assertSame('pregunta', CustomFieldKey::fromLabel('¿?'));
    }
}
