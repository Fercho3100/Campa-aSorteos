<?php

namespace Tests\Feature;

use App\Landing\ExtraBlocks;
use App\Landing\TemplateRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Support\BuildsCampaigns;
use Tests\TestCase;

class LandingExtraBlocksTest extends TestCase
{
    use BuildsCampaigns, RefreshDatabase;

    private function blocks(): array
    {
        return [
            ['type' => 'gallery', 'data' => ['title' => 'Nuestra galería', 'layout' => 'carousel', 'ratio' => 'landscape', 'items' => [
                ['image' => 'content/foto-1.jpg', 'alt' => 'Tarro de maní', 'caption' => 'Recién tostado'],
                ['image' => null, 'alt' => 'Sin foto'],
            ]]],
            ['type' => 'logos', 'data' => ['title' => 'Encontranos en', 'grayscale' => true, 'items' => [
                ['image' => 'content/logo-super.png', 'name' => 'Súper Uno', 'url' => 'https://super.example'],
                ['name' => 'Pulpería La Esquina', 'url' => 'javascript:alert(1)'],
            ]]],
            ['type' => 'social', 'data' => ['title' => 'Seguinos', 'style' => 'buttons', 'links' => [
                ['network' => 'instagram', 'url' => 'https://instagram.com/marca'],
                ['network' => 'whatsapp', 'url' => '8759 4008'],
                ['network' => 'myspace', 'url' => 'https://myspace.com/x'],
                ['network' => 'facebook', 'url' => 'javascript:alert(1)'],
            ]]],
        ];
    }

    public function test_new_blocks_render_in_every_template(): void
    {
        Storage::fake('public');

        foreach (array_keys(TemplateRegistry::all()) as $key) {
            $c = $this->campaign(['template' => $key, 'content' => $this->blocks()]);

            $html = $this->get(route('campaign.show', $c))
                ->assertOk()
                ->assertSee('Nuestra galería')
                ->assertSee('alt="Tarro de maní"', false)
                ->assertSee('Recién tostado')
                ->assertSee('lp-gallery-carousel', false)
                ->assertSee('--gallery-ratio: 4 / 3', false)
                ->assertDontSee('Sin foto') // ítem sin imagen: se descarta
                ->assertSee('href="https://super.example"', false)
                ->assertSee('Pulpería La Esquina') // sin logo: se muestra el nombre
                ->assertSee('lp-logos-gray', false)
                ->assertSee('href="https://instagram.com/marca"', false)
                ->assertSee('href="https://wa.me/50687594008"', false)
                ->getContent();

            $this->assertStringNotContainsString('javascript:', $html, $key);
            $this->assertStringNotContainsString('myspace', $html, $key);
        }
    }

    public function test_empty_blocks_are_not_rendered(): void
    {
        $c = $this->campaign(['content' => [
            ['type' => 'gallery', 'data' => ['title' => 'Galería vacía', 'items' => []]],
            ['type' => 'social', 'data' => ['title' => 'Redes vacías', 'links' => [['network' => 'x', 'url' => '']]]],
        ]]);

        $this->get(route('campaign.show', $c))->assertOk()->assertDontSee('Galería vacía')->assertDontSee('Redes vacías');
    }

    public function test_links_are_validated_and_normalized(): void
    {
        $this->assertSame('https://www.marca.com', ExtraBlocks::url('www.marca.com'));
        $this->assertSame('http://marca.com/x?y=1', ExtraBlocks::url('http://marca.com/x?y=1'));
        $this->assertNull(ExtraBlocks::url('javascript:alert(1)'));
        $this->assertNull(ExtraBlocks::url('ftp://marca.com'));
        $this->assertNull(ExtraBlocks::url('https://marca.com/"><script>'));

        $this->assertSame('https://wa.me/50688887777', ExtraBlocks::whatsapp('8888-7777'));
        $this->assertSame('https://wa.me/50688887777', ExtraBlocks::whatsapp('+506 8888 7777'));
        $this->assertSame('https://wa.me/50688887777', ExtraBlocks::whatsapp('https://wa.me/50688887777'));
        $this->assertNull(ExtraBlocks::whatsapp('hola'));
    }

    public function test_gallery_options_fall_back_to_safe_defaults(): void
    {
        $g = ExtraBlocks::gallery(['layout' => 'mosaic', 'columns' => '9', 'ratio' => '1/0;x', 'items' => 'no']);

        $this->assertSame('grid', $g['layout']);
        $this->assertSame(3, $g['columns']);
        $this->assertSame('1 / 1', $g['ratio']);
        $this->assertSame([], $g['items']);
    }
}
