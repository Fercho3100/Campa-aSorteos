<?php

namespace Tests\Concurrency;

use App\Enums\ActivationMethod;
use App\Enums\CampaignMode;
use App\Models\Award;
use App\Models\Campaign;
use App\Models\Entry;
use App\Models\Invoice;
use App\Models\Prize;
use App\Models\WinningMoment;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\Support\BuildsCampaigns;
use Tests\TestCase;
use Throwable;

/**
 * Concurrencia REAL en MySQL o PostgreSQL (CLAUDE.md › Fase 4): N procesos independientes
 * golpean el mismo cupo/código/factura en el mismo instante y se verifican las
 * invariantes en la base de datos.
 *
 * No corre con la suite normal (SQLite no tiene bloqueos de fila). Para correrlo:
 *   composer test:concurrency
 * (requiere MySQL o PostgreSQL; ver CONCURRENCY_DB_* en .env.example; CONCURRENCY_DB_CONNECTION=mysql|pgsql).
 */
class ConcurrencyTest extends TestCase
{
    use BuildsCampaigns;

    private array $db;

    protected function setUp(): void
    {
        parent::setUp();

        if (! env('CONCURRENCY_DB_DATABASE')) {
            $this->markTestSkipped('Configurá CONCURRENCY_DB_* (MySQL o PostgreSQL) y usá composer test:concurrency.');
        }

        $driver = env('CONCURRENCY_DB_CONNECTION', 'mysql');
        if (! in_array($driver, ['mysql', 'pgsql'], true)) {
            $this->fail('CONCURRENCY_DB_CONNECTION debe ser mysql o pgsql (SQLite no tiene bloqueos de fila).');
        }

        $this->db = [
            'DB_CONNECTION' => $driver,
            'DB_HOST' => env('CONCURRENCY_DB_HOST', '127.0.0.1'),
            'DB_PORT' => env('CONCURRENCY_DB_PORT', $driver === 'mysql' ? '3306' : '5432'),
            'DB_DATABASE' => env('CONCURRENCY_DB_DATABASE'),
            'DB_USERNAME' => env('CONCURRENCY_DB_USERNAME'),
            'DB_PASSWORD' => env('CONCURRENCY_DB_PASSWORD'),
        ];

        config([
            'database.default' => $driver,
            "database.connections.{$driver}.host" => $this->db['DB_HOST'],
            "database.connections.{$driver}.port" => $this->db['DB_PORT'],
            "database.connections.{$driver}.database" => $this->db['DB_DATABASE'],
            "database.connections.{$driver}.username" => $this->db['DB_USERNAME'],
            "database.connections.{$driver}.password" => $this->db['DB_PASSWORD'],
        ]);
        DB::purge($driver);

        try {
            DB::connection($driver)->getPdo();
        } catch (Throwable $e) {
            $this->markTestSkipped("Base {$driver} no disponible: ".$e->getMessage());
        }

        Artisan::call('migrate:fresh', ['--database' => $driver, '--force' => true]);
    }

    /**
     * Lanza un proceso por operación; todos esperan la misma largada.
     *
     * @param  array<int,array{0:string,1:array}>  $operations
     * @return array<int,array{ok:bool,won:bool,outcome:?string,error:?string}>
     */
    private function race(array $operations): array
    {
        $startAt = microtime(true) + 2.5; // tiempo para que todos terminen de arrancar Laravel
        $storage = sys_get_temp_dir().'/promos-concurrency';

        $processes = [];
        foreach ($operations as [$op, $args]) {
            $p = new Process(
                [PHP_BINARY, base_path('tests/Concurrency/worker.php'), sprintf('%.6f', $startAt), $op, json_encode($args)],
                base_path(),
                [
                    ...$this->db,
                    'APP_ENV' => 'testing',
                    'QUEUE_CONNECTION' => 'sync',
                    'MAIL_MAILER' => 'array',
                    'OCR_DRIVER' => 'none',
                    'TURNSTILE_SITE_KEY' => '',
                    'CACHE_STORE' => 'array',
                    'FILESYSTEM_DISK' => 'local',
                    'LOG_CHANNEL' => 'stderr',
                ],
                null,
                120,
            );
            $p->start();
            $processes[] = $p;
        }

        $results = [];
        try {
            foreach ($processes as $p) {
                $p->wait();
            }
        } finally {
            // Nunca dejar procesos vivos: retendrían conexiones y bloquearían el migrate:fresh siguiente.
            foreach ($processes as $p) {
                $p->stop(0);
            }
        }

        foreach ($processes as $p) {
            $line = trim(collect(explode("\n", trim($p->getOutput())))->last() ?? '');
            $results[] = json_decode($line, true) ?? ['ok' => false, 'won' => false, 'outcome' => null, 'error' => 'sin salida: '.$p->getErrorOutput()];
        }

        $this->assertLessThan(microtime(true), $startAt, 'La largada ocurrió antes de que terminaran los procesos');

        return $results;
    }

    private function assertNoServerErrors(array $results): void
    {
        $errors = array_values(array_filter(array_column($results, 'error')));
        $this->assertSame([], $errors, 'Errores que el participante vería como 500');
    }

    private function participants(Campaign $c, int $n): array
    {
        return collect(range(1, $n))->map(fn ($i) => $this->participant($c, (string) (700000000 + $i))->id)->all();
    }

    public function test_last_quota_of_the_day_is_never_exceeded(): void
    {
        $c = $this->campaign(['win_probability' => 1, 'max_wins_per_participant' => null]);
        $prize = $this->prize($c, total: 100, todayQuota: 3);
        $codes = $this->codes($c, 40);
        $people = $this->participants($c, 40);

        $results = $this->race(collect($codes)->map(fn ($code, $i) => ['redeem', ['campaign_id' => $c->id, 'participant_id' => $people[$i], 'code' => $code]])->all());

        $this->assertNoServerErrors($results);
        $this->assertSame(3, collect($results)->where('won', true)->count());
        $this->assertSame(3, $prize->fresh()->awarded_count);
        $this->assertSame(3, (int) $prize->quotas()->sum('awarded_count'));
        $this->assertSame(3, Award::count());
        $this->assertSame(40, Entry::count());
    }

    public function test_global_stock_is_never_exceeded(): void
    {
        $c = $this->campaign(['win_probability' => 1, 'max_wins_per_participant' => null]);
        $prize = $this->prize($c, total: 2, todayQuota: 50);
        $codes = $this->codes($c, 30);
        $people = $this->participants($c, 30);

        $results = $this->race(collect($codes)->map(fn ($code, $i) => ['redeem', ['campaign_id' => $c->id, 'participant_id' => $people[$i], 'code' => $code]])->all());

        $this->assertNoServerErrors($results);
        $this->assertSame(2, collect($results)->where('won', true)->count());
        $this->assertSame(2, $prize->fresh()->awarded_count);
        $this->assertSame(2, Award::count());
    }

    public function test_same_code_is_used_only_once(): void
    {
        $c = $this->campaign(['win_probability' => 0]);
        [$code] = $this->codes($c, 1);
        $people = $this->participants($c, 20);

        $results = $this->race(collect($people)->map(fn ($id) => ['redeem', ['campaign_id' => $c->id, 'participant_id' => $id, 'code' => $code]])->all());

        $this->assertNoServerErrors($results);
        $this->assertSame(1, collect($results)->where('outcome', 'accepted')->count());
        $this->assertSame(19, collect($results)->where('outcome', 'already_used')->count());
        $this->assertSame(1, Entry::count());
    }

    public function test_same_person_cannot_exceed_win_limit_with_parallel_codes(): void
    {
        $c = $this->campaign(['win_probability' => 1, 'max_wins_per_participant' => 1]);
        $this->prize($c, total: 100, todayQuota: 100);
        $codes = $this->codes($c, 20);
        [$person] = $this->participants($c, 1);

        $results = $this->race(collect($codes)->map(fn ($code) => ['redeem', ['campaign_id' => $c->id, 'participant_id' => $person, 'code' => $code]])->all());

        $this->assertNoServerErrors($results);
        $this->assertSame(1, collect($results)->where('won', true)->count());
        $this->assertSame(1, Award::count());
        $this->assertSame(1, Prize::first()->awarded_count);
    }

    public function test_one_open_winning_moment_has_one_winner(): void
    {
        $c = $this->campaign(['mode' => CampaignMode::WinningMoments, 'max_wins_per_participant' => null]);
        $prize = $this->prize($c, total: 10);
        WinningMoment::create(['campaign_id' => $c->id, 'prize_id' => $prize->id, 'moment_at' => now()->subMinute()]);
        $codes = $this->codes($c, 30);
        $people = $this->participants($c, 30);

        $results = $this->race(collect($codes)->map(fn ($code, $i) => ['redeem', ['campaign_id' => $c->id, 'participant_id' => $people[$i], 'code' => $code]])->all());

        $this->assertNoServerErrors($results);
        $this->assertSame(1, collect($results)->where('won', true)->count());
        $this->assertSame(1, WinningMoment::whereNotNull('claimed_at')->count());
        $this->assertSame(1, $prize->fresh()->awarded_count);
    }

    public function test_same_invoice_number_registers_once(): void
    {
        $c = $this->campaign(['activation_method' => ActivationMethod::Invoice, 'win_probability' => 0]);
        $people = $this->participants($c, 15);

        $results = $this->race(collect($people)->map(fn ($id, $i) => ['invoice', [
            'campaign_id' => $c->id, 'participant_id' => $id, 'number' => '001-0000123', 'photo' => $this->photo("n{$i}"),
        ]])->all());

        $this->assertNoServerErrors($results);
        $this->assertSame(1, Invoice::count());
        $this->assertSame(1, collect($results)->where('outcome', 'accepted')->count());
        $this->assertSame(14, collect($results)->where('outcome', 'duplicate_invoice')->count());
    }

    public function test_same_photo_with_different_numbers_registers_once(): void
    {
        $c = $this->campaign(['activation_method' => ActivationMethod::Invoice, 'win_probability' => 0]);
        $people = $this->participants($c, 15);
        $photo = $this->photo('misma');

        $results = $this->race(collect($people)->map(fn ($id, $i) => ['invoice', [
            'campaign_id' => $c->id, 'participant_id' => $id, 'number' => "F-{$i}", 'photo' => $this->photo("copia{$i}", from: $photo),
        ]])->all());

        $this->assertNoServerErrors($results);
        $this->assertSame(1, Invoice::count());
        $this->assertSame(14, collect($results)->where('outcome', 'duplicate_invoice')->count());
    }

    /** Imagen distinta por semilla, o copia byte a byte de $from (mismo hash). */
    private function photo(string $seed, ?string $from = null): string
    {
        $path = sys_get_temp_dir()."/promos-factura-{$seed}-".getmypid().'.jpg';
        if ($from) {
            copy($from, $path);
        } else {
            $img = imagecreatetruecolor(64, 64);
            imagefill($img, 0, 0, crc32($seed) & 0xFFFFFF);
            imagejpeg($img, $path);
        }

        return $path;
    }
}
