<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsCampaigns;
use Tests\TestCase;

class LandingContentTest extends TestCase
{
    use BuildsCampaigns, RefreshDatabase;

    public function test_renders_builder_blocks_in_order_and_escaped(): void
    {
        $c = $this->campaign(['name' => 'Nombre por defecto', 'content' => [
            ['type' => 'hero', 'data' => ['title' => 'Destapá y ganá <script>x</script>', 'subtitle' => 'Miles de premios']],
            ['type' => 'how_it_works', 'data' => ['title' => 'Así de fácil', 'steps' => ['Comprá', 'Ingresá el código']]],
            ['type' => 'prizes', 'data' => ['title' => 'Lo que podés ganar', 'text' => 'Premios todos los días']],
            ['type' => 'cta', 'data' => ['text' => '¿Qué esperás?', 'button_label' => 'Quiero participar']],
            ['type' => 'inventado', 'data' => ['text' => 'NO DEBE SALIR']],
        ]]);
        $this->prize($c);

        $this->get("/c/{$c->slug}")
            ->assertOk()
            ->assertSeeInOrder(['Destapá y ganá', 'Miles de premios', 'Así de fácil', 'Comprá', 'Ingresá el código', 'Lo que podés ganar', 'Premio', '¿Qué esperás?', 'Quiero participar'])
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee('<script>x</script>', false)
            ->assertDontSee('NO DEBE SALIR')
            ->assertDontSee('<h1 class="text-3xl font-bold text-brand">Nombre por defecto</h1>', false);
    }

    public function test_without_blocks_shows_default_sections(): void
    {
        $c = $this->campaign(['name' => 'Campaña simple']);
        $this->prize($c);

        $this->get("/c/{$c->slug}")->assertOk()->assertSeeInOrder(['Campaña simple', 'Registrate', 'Premios']); // el formulario va después de la portada
    }
}
