<?php

namespace Tests\Feature;

use App\Landing\ColumnsSection;
use App\Landing\TemplateRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsCampaigns;
use Tests\TestCase;

class LandingColumnsTest extends TestCase
{
    use BuildsCampaigns, RefreshDatabase;

    private function section(array $extra = []): array
    {
        return ['type' => 'columns', 'data' => [
            'layout' => '2-1',
            'position' => 'bottom-right',
            'height' => 'md',
            'columns' => [
                ['elements' => [
                    ['type' => 'heading', 'data' => ['text' => 'Título de columna', 'size' => 'xl']],
                    ['type' => 'text', 'data' => ['body' => "Línea 1\nLínea <b>2</b>"]],
                    ['type' => 'button', 'data' => ['label' => 'Ir al form', 'action' => 'participate', 'align' => 'right']],
                ]],
                ['elements' => [
                    ['type' => 'button', 'data' => ['label' => 'Ver bases', 'action' => 'terms']],
                    ['type' => 'video', 'data' => ['url' => 'https://youtu.be/dQw4w9WgXcQ', 'hide_on' => 'mobile']],
                    ['type' => 'icon', 'data' => ['icon' => '🎁']],
                ]],
                ['elements' => [['type' => 'heading', 'data' => ['text' => 'Columna de más']]]],
            ],
            ...$extra,
        ]];
    }

    public function test_renders_columns_with_elements_in_every_template(): void
    {
        foreach (array_keys(TemplateRegistry::all()) as $key) {
            $c = $this->campaign(['template' => $key, 'content' => [$this->section()]]);

            $this->get(route('campaign.show', $c))
                ->assertOk()
                ->assertSee('Título de columna')
                ->assertSee('Línea 1<br />', false)
                ->assertSee('Línea &lt;b&gt;2&lt;/b&gt;', false) // texto escapado
                ->assertSee('href="#participar"', false)
                ->assertSee('href="'.route('campaign.terms', $c).'"', false)
                ->assertSee('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', false)
                ->assertSee('lp-hide-mobile', false)
                ->assertSee('--cols-template: 2fr 1fr', false)
                ->assertDontSee('Columna de más'); // 2 columnas en la distribución → la tercera no se muestra
        }
    }

    public function test_nine_position_grid_sets_vertical_and_horizontal_alignment(): void
    {
        $style = ColumnsSection::make(['position' => 'bottom-right', 'height' => 'md'])->style();
        $this->assertStringContainsString('--cols-justify: end', $style);
        $this->assertStringContainsString('--cols-align: end', $style);
        $this->assertStringContainsString('--cols-text-align: right', $style);
        $this->assertStringContainsString('--cols-min-height: 60vh', $style);

        $style = ColumnsSection::make(['position' => 'top-left'])->style();
        $this->assertStringContainsString('--cols-justify: start', $style);
        $this->assertStringContainsString('--cols-text-align: left', $style);

        // Valor desconocido → centro.
        $this->assertStringContainsString('--cols-align: center', ColumnsSection::make(['position' => 'x; color: red'])->style());
    }

    public function test_rejects_unsafe_links_videos_and_styles(): void
    {
        $this->assertNull(ColumnsSection::element(['type' => 'button', 'data' => ['label' => 'x', 'action' => 'url', 'url' => 'javascript:alert(1)']]));
        $this->assertNull(ColumnsSection::element(['type' => 'button', 'data' => ['label' => 'x', 'action' => 'url', 'url' => 'https://a.com/" onmouseover="x']]));
        $this->assertSame('https://marca.cr/promo', ColumnsSection::element(['type' => 'button', 'data' => ['label' => 'x', 'action' => 'url', 'url' => 'https://marca.cr/promo']])['href']);

        $this->assertNull(ColumnsSection::videoEmbed('https://evil.com/embed/dQw4w9WgXcQ'));
        $this->assertSame('https://player.vimeo.com/video/76979871?dnt=1', ColumnsSection::videoEmbed('https://vimeo.com/76979871'));
        $this->assertNull(ColumnsSection::element(['type' => 'script', 'data' => []]));

        $section = ColumnsSection::make(['background' => 'color', 'bg_color' => 'red; background:url(x)']);
        $this->assertSame('none', $section->background());
        $this->assertStringNotContainsString('url(', $section->style());
    }

    public function test_text_tone_follows_background_contrast(): void
    {
        $this->assertSame('light', ColumnsSection::make(['background' => 'color', 'bg_color' => '#111111'])->tone());
        $this->assertSame('dark', ColumnsSection::make(['background' => 'color', 'bg_color' => '#fde047'])->tone());
        $this->assertSame('dark', ColumnsSection::make(['background' => 'color', 'bg_color' => '#111111', 'text_tone' => 'dark'])->tone());
        $this->assertSame('inherit', ColumnsSection::make([])->tone());
        $this->assertSame('light', ColumnsSection::make(['background' => 'image', 'bg_image' => 'content/x.jpg', 'overlay' => 50])->tone());
    }
}
