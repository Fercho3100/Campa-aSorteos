<?php

namespace App\Landing;

use App\Enums\ActivationMethod;
use App\Enums\CampaignMode;
use App\Enums\CampaignStatus;
use App\Models\Brand;
use App\Models\Campaign;
use App\Models\CampaignTerm;
use App\Models\Prize;
use Illuminate\Support\Facades\Storage;

/**
 * Campaña de ejemplo EN MEMORIA (nunca se guarda) para mostrar una plantilla con
 * contenido realista: vista previa del panel, miniaturas y trabajo de diseño.
 */
final class SampleCampaign
{
    /** Imágenes de ejemplo (resources/landing-sample) copiadas al disco public para la vista previa con ?imagenes=1. */
    public static function withImages(Campaign $campaign): Campaign
    {
        $disk = Storage::disk('public');
        foreach (['hero.jpg', 'logo.svg', 'prize-1.jpg', 'prize-2.jpg', 'prize-3.jpg'] as $file) {
            if (! $disk->exists("landing-sample/{$file}")) {
                $disk->put("landing-sample/{$file}", file_get_contents(resource_path("landing-sample/{$file}")));
            }
        }

        $campaign->branding = [...($campaign->branding ?? []), 'hero_image' => 'landing-sample/hero.jpg', 'logo' => 'landing-sample/logo.svg'];
        $campaign->prizes->each(fn (Prize $p, int $i) => $p->image_path = 'landing-sample/prize-'.($i + 1).'.jpg');

        return $campaign;
    }

    public static function make(string $templateKey, ActivationMethod $method = ActivationMethod::PrintedCode): Campaign
    {
        $template = TemplateRegistry::get($templateKey);
        $brand = new Brand(['name' => 'Tortillería La Abuela', 'slug' => 'ejemplo']);

        $campaign = new Campaign([
            'name' => 'Destapá y ganá',
            'slug' => 'ejemplo',
            'template' => $template->key,
            'status' => CampaignStatus::Active,
            'mode' => CampaignMode::InstantWin,
            'activation_method' => $method,
            'game_type' => $template->game,
            'timezone' => 'America/Costa_Rica',
            'starts_at' => now()->subDays(3),
            'ends_at' => now()->addDays(40),
            'claim_window_days' => 30,
            'branding' => [],
            'faq' => [
                ['question' => '¿Quién puede participar?', 'answer' => 'Personas mayores de 18 años con residencia en Costa Rica.'],
                ['question' => '¿Cuántas veces puedo participar?', 'answer' => 'Cada código es una participación. Podés ingresar todos los códigos que tengas.'],
                ['question' => '¿Cómo reclamo mi premio?', 'answer' => 'Te enviamos el comprobante por correo. Presentalo con tu cédula en cualquier punto de venta.'],
            ],
            'custom_fields' => [
                ['key' => 'comercio', 'label' => '¿Dónde compraste?', 'type' => 'select', 'options' => ['Supermercado', 'Pulpería', 'Mini súper'], 'required' => true, 'scope' => 'entry'],
            ],
            'claim_instructions' => 'Presentá tu comprobante y tu cédula en cualquier punto de venta en los próximos 30 días.',
        ]);
        $campaign->content = TemplateRegistry::sampleContent($template->key, $campaign->name, $brand->name, $method);

        $campaign->setRelation('brand', $brand);
        $campaign->setRelation('prizes', collect([
            new Prize(['name' => 'Canasta de productos', 'description' => 'Todo para la semana', 'total_quantity' => 60]),
            new Prize(['name' => 'Bicicleta de montaña', 'description' => 'Rodado 29', 'total_quantity' => 5]),
            new Prize(['name' => 'Gran premio: ₡1.000.000', 'description' => 'En efectivo', 'total_quantity' => 1]),
        ]));
        $campaign->setRelation('currentTerms', new CampaignTerm([
            'version' => 1,
            'published_at' => now()->subDays(3),
            'body' => '<h2>1. Organizador</h2><p>Promoción organizada por Tortillería La Abuela S.A.</p><h2>2. Vigencia</h2><p>Del inicio al cierre indicados en la página.</p><h2>3. Mecánica</h2><p>Cada código impreso en el empaque otorga una participación.</p>',
        ]));

        return $campaign;
    }
}
