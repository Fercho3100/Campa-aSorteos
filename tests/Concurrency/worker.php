<?php

/*
 * Proceso trabajador para ConcurrencyTest. Arranca Laravel contra PostgreSQL, espera
 * la "largada" común (para que todos choquen a la vez) y ejecuta UNA operación real
 * del dominio. Imprime una línea JSON con el resultado.
 *
 * Uso: php worker.php <largada_unix_float> <operación> <json_args>
 */

use App\Actions\Participation\RedeemCode;
use App\Actions\Participation\SubmitInvoice;
use App\Exceptions\RedemptionException;
use App\Models\Campaign;
use App\Models\Participant;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\UploadedFile;

[, $startAt, $operation, $json] = $argv;
$args = json_decode($json, true);

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$campaign = Campaign::findOrFail($args['campaign_id']);
$participant = Participant::findOrFail($args['participant_id']);

// Todo listo: esperar la largada para maximizar la contención.
while (microtime(true) < (float) $startAt) {
    usleep(200);
}

$t0 = microtime(true);
$out = ['ok' => true, 'won' => false, 'outcome' => 'accepted', 'error' => null];

try {
    $result = match ($operation) {
        'redeem' => app(RedeemCode::class)->handle($campaign, $participant, $args['code']),
        'invoice' => app(SubmitInvoice::class)->handle(
            $campaign,
            $participant,
            ['invoice_number' => $args['number']],
            new UploadedFile($args['photo'], 'factura.jpg', 'image/jpeg', null, true),
        ),
    };
    $out['won'] = $result->won();
} catch (RedemptionException $e) {
    $out['outcome'] = $e->outcome->value;
} catch (Throwable $e) {
    // Cualquier otra excepción es un error que el participante vería como 500.
    $out = ['ok' => false, 'won' => false, 'outcome' => null, 'error' => $e::class.': '.mb_substr($e->getMessage(), 0, 300)];
}

$out['ms'] = (int) ((microtime(true) - $t0) * 1000);
echo json_encode($out), "\n";
