<?php

namespace Tests\Feature;

use App\Landing\SectionStyle;
use App\Landing\TemplateRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Support\BuildsCampaigns;
use Tests\TestCase;

class LandingSectionStyleTest extends TestCase
{
    use BuildsCampaigns, RefreshDatabase;

    public function test_section_without_style_is_rendered_as_the_template_draws_it(): void
    {
        $c = $this->campaign(['content' => [
            ['type' => 'text', 'data' => ['title' => 'Sin estilo', 'body' => 'Hola', 'style' => ['background' => 'none', 'padding' => 'auto']]],
        ]]);

        $this->get(route('campaign.show', $c))->assertOk()->assertSee('Sin estilo')->assertDontSee('lp-styled', false);
    }

    public function test_color_background_wraps_the_section_in_every_template(): void
    {
        foreach (array_keys(TemplateRegistry::all()) as $key) {
            $c = $this->campaign(['template' => $key, 'content' => [
                ['type' => 'text', 'data' => ['title' => 'Con fondo', 'body' => 'Hola', 'style' => [
                    'background' => 'color', 'bg_color' => '#0B3D2E', 'width' => 'boxed', 'padding' => 'lg',
                ]]],
            ]]);

            $this->get(route('campaign.show', $c))
                ->assertOk()
                ->assertSee('Con fondo')
                ->assertSee('class="lp-main lp-styled lp-styled-has-bg lp-styled-boxed lp-styled-tone-light"', false)
                ->assertSee('--styled-padding: 80px; --styled-bg: #0b3d2e', false);
        }
    }

    public function test_image_background_uses_overlay_and_light_text(): void
    {
        Storage::fake('public')->put('content/fondo.jpg', 'jpg');
        $style = SectionStyle::of('hero', ['style' => ['background' => 'image', 'bg_image' => 'content/fondo.jpg', 'overlay' => 200]]);

        $this->assertSame('image', $style->background());
        $this->assertSame(85, $style->overlay()); // tope
        $this->assertSame('light', $style->tone());
        $this->assertSame('48px', $style->padding()); // con fondo, espacio mediano por defecto
        $this->assertStringContainsString('--styled-overlay: 0.85', $style->style());
        $this->assertStringContainsString('lp-styled-full', $style->classes());
    }

    public function test_invalid_values_are_ignored(): void
    {
        $style = SectionStyle::of('text', ['style' => [
            'background' => 'color', 'bg_color' => 'red; background: url(x)', 'padding' => 'enorme', 'hide_on' => 'tv',
        ]]);

        $this->assertSame('none', $style->background());
        $this->assertNull($style->padding());
        $this->assertNull($style->hideOn());
        $this->assertFalse($style->isActive());
    }

    public function test_sections_can_be_hidden_per_screen_but_not_the_form(): void
    {
        $c = $this->campaign(['content' => [
            ['type' => 'text', 'data' => ['title' => 'Solo compu', 'body' => 'Hola', 'style' => ['hide_on' => 'mobile']]],
            ['type' => 'participate', 'data' => ['style' => ['hide_on' => 'desktop']]],
        ]]);

        $html = $this->get(route('campaign.show', $c))->assertOk()->assertSee('id="participar"', false)->getContent();

        $this->assertStringContainsString('lp-styled lp-hide-mobile', $html);
        $this->assertStringNotContainsString('lp-hide-desktop', $html);
    }

    public function test_hero_button_texts_are_editable_with_template_defaults(): void
    {
        foreach (array_keys(TemplateRegistry::all()) as $key) {
            $c = $this->campaign(['template' => $key, 'content' => [
                ['type' => 'hero', 'data' => ['title' => 'Hola', 'button' => 'Subí tu factura', 'terms_button' => 'Reglamento']],
            ]]);
            $this->get(route('campaign.show', $c))->assertOk()->assertSee('Subí tu factura');
        }

        $c = $this->campaign(['template' => 'semillas', 'content' => [
            ['type' => 'hero', 'data' => ['title' => 'Hola', 'terms_button' => 'Reglamento']],
        ]]);
        $this->get(route('campaign.show', $c))->assertSee('Reglamento')->assertSee('¡Quiero participar!')->assertDontSee('Ver bases');
    }
}
