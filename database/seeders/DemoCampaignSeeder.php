<?php

namespace Database\Seeders;

use App\Actions\PlanWeeklyQuotas;
use App\Enums\ActivationMethod;
use App\Enums\CampaignMode;
use App\Enums\CampaignStatus;
use App\Models\Brand;
use App\Models\Campaign;
use App\Models\Code;
use App\Models\CodeBatch;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Datos de desarrollo: admin + marca + dos campañas (código y factura).
 *   Panel:   /admin  →  admin@promos.test / password
 *   Landing: /c/tortillas-demo   y   /c/tortillas-factura
 *   Códigos de prueba: DEMO000001 … DEMO000050
 */
class DemoCampaignSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@promos.test'],
            ['name' => 'Admin', 'password' => Hash::make('password'), 'is_super_admin' => true],
        );

        $brand = Brand::updateOrCreate(['slug' => 'tortillas-demo'], ['name' => 'Tortillas Demo']);
        $brand->users()->syncWithoutDetaching([$admin->id]);

        $fields = [
            ['key' => 'comercio', 'label' => '¿Dónde compraste el producto?', 'type' => 'select',
                'options' => ['Supermercado', 'Pulpería', 'Mini súper', 'Otro'], 'required' => true, 'scope' => 'entry'],
            ['key' => 'frecuencia', 'label' => '¿Cada cuánto comprás tortillas?', 'type' => 'radio',
                'options' => ['Todos los días', 'Cada semana', 'De vez en cuando'], 'required' => false, 'scope' => 'registration'],
        ];

        foreach ([
            ['slug' => 'tortillas-demo', 'name' => 'Destapá y ganá', 'activation_method' => ActivationMethod::PrintedCode],
            ['slug' => 'tortillas-factura', 'name' => 'Tu factura te premia', 'activation_method' => ActivationMethod::Invoice],
        ] as $def) {
            $campaign = Campaign::updateOrCreate(['slug' => $def['slug']], [
                'brand_id' => $brand->id,
                'name' => $def['name'],
                'status' => CampaignStatus::Active,
                'mode' => CampaignMode::InstantWin,
                'activation_method' => $def['activation_method'],
                // Día local de la campaña, guardado en UTC (Invariante 6). Eloquent no convierte
                // zonas al guardar, por eso el ->utc() explícito.
                'starts_at' => now('America/Costa_Rica')->startOfDay()->utc(),
                'ends_at' => now('America/Costa_Rica')->addWeeks(6)->endOfDay()->utc(),
                'win_probability' => 0.25,
                'max_wins_per_participant' => 1,
                'branding' => ['primary_color' => '#b45309', 'secondary_color' => '#fde68a'],
                'faq' => [
                    ['question' => '¿Quién puede participar?', 'answer' => 'Personas mayores de 18 años residentes en Costa Rica.'],
                    ['question' => '¿Cómo reclamo mi premio?', 'answer' => 'Con tu comprobante y tu identificación, según las bases.'],
                ],
                'custom_fields' => $fields,
                'claim_instructions' => 'Presentá tu comprobante y tu cédula en cualquier sucursal dentro de los 30 días siguientes.',
            ]);

            $campaign->terms()->firstOrCreate(['version' => 1], [
                'body' => '<p>Bases de la promoción de prueba.</p>',
                'published_at' => now(),
            ]);

            $prize = $campaign->prizes()->firstOrCreate(['name' => 'Canasta de productos'], ['total_quantity' => 60]);

            // Propuesta: hasta 15 por semana → lunes 3, miércoles 5, viernes 7. En dev, todos los días para poder probar.
            app(PlanWeeklyQuotas::class)->handle($campaign, $prize, [1 => 3, 2 => 3, 3 => 5, 4 => 3, 5 => 7, 6 => 3, 7 => 3]);

            if ($campaign->activation_method === ActivationMethod::PrintedCode && ! $campaign->codes()->exists()) {
                $batch = CodeBatch::create(['campaign_id' => $campaign->id, 'name' => 'Lote demo', 'quantity' => 50, 'status' => 'ready', 'generated_at' => now()]);
                foreach (range(1, 50) as $i) {
                    Code::create(['campaign_id' => $campaign->id, 'code_batch_id' => $batch->id, 'code' => sprintf('DEMO%06d', $i)]);
                }
            }
        }
    }
}
