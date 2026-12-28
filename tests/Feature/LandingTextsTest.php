<?php

namespace Tests\Feature;

use App\Landing\TemplateRegistry;
use App\Landing\Texts;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsCampaigns;
use Tests\TestCase;

/** Todo texto fijo de las plantillas se puede cambiar; vacío = el de la plantilla. */
class LandingTextsTest extends TestCase
{
    use BuildsCampaigns, RefreshDatabase;

    public function test_section_texts_override_the_template_in_every_template(): void
    {
        $texts = ['eyebrow' => 'Etiqueta {marca}', 'button' => 'Subí tu factura', 'terms_button' => 'Reglamento', 'badge' => 'Insignia', 'top_prize' => 'Gordo'];

        foreach (array_keys(TemplateRegistry::all()) as $key) {
            $c = $this->campaign(['template' => $key, 'branding' => ['texts' => ['float_cta' => 'Flotante']], 'content' => [
                ['type' => 'hero', 'data' => ['title' => 'Hola', 'texts' => $texts]],
                ['type' => 'prizes', 'data' => ['title' => 'Premios', 'texts' => ['kicker' => 'Lo que te llevás', 'top_prize' => 'El más grande']]],
                ['type' => 'faq', 'data' => ['texts' => ['kicker' => '¿Preguntas?']]],
            ], 'faq' => [['question' => 'Q', 'answer' => 'A']]]);
            $this->prize($c, total: 3, todayQuota: 3);

            $html = $this->get(route('campaign.show', $c))->assertOk()->assertSee('Subí tu factura')->getContent();
            $this->assertStringNotContainsString('¡Quiero participar!', $html, $key);
            $this->assertStringNotContainsString('Ver bases', $html, $key);
            if ($key !== 'libre') {
                $this->assertStringContainsString('Lo que te llevás', $html, $key);
            }
            if (in_array($key, ['fiesta', 'fresco', 'semillas'], true)) {
                $this->assertStringContainsString('Etiqueta '.$c->brand->name, $html, $key);
            }
        }
    }

    public function test_page_texts_change_form_footer_terms_and_result(): void
    {
        $c = $this->campaign(['template' => 'semillas', 'win_probability' => 1, 'branding' => ['texts' => [
            'header_cta' => 'Jugá',
            'footer_terms' => 'Reglamento oficial',
            'register_title' => 'Inscribite, {marca}',
            'label_name' => 'Tu nombre',
            'register_button' => 'Seguir',
            'won_title' => '¡Sos ganador!',
            'terms_title' => 'Reglamento',
            'cd_days' => 'jornadas',
        ]], 'content' => [['type' => 'countdown', 'data' => ['title' => 'Faltan']]]]);
        $this->prize($c, total: 5, todayQuota: 5);
        [$code] = $this->codes($c, 1);

        $this->get(route('campaign.show', $c))->assertOk()
            ->assertSee('Jugá')->assertSee('Reglamento oficial')->assertSee('Inscribite, '.$c->brand->name)
            ->assertSee('Tu nombre')->assertSee('Seguir')->assertSee('jornadas')
            ->assertDontSee('Registrate para participar');
        $this->get(route('campaign.terms', $c))->assertSee('Reglamento');

        $this->post(route('campaign.register', $c), ['full_name' => 'Ana', 'id_number' => '111', 'email' => 'a@x.com', 'accept_terms' => '1']);
        $this->post(route('campaign.participate', $c), ['code' => $code]);
        $this->get(route('campaign.result', [$c, $c->entries()->firstOrFail()]))->assertSee('¡Sos ganador!')->assertDontSee('¡Ganaste!');
    }

    public function test_empty_texts_keep_the_template_and_texts_are_escaped(): void
    {
        $c = $this->campaign(['branding' => ['texts' => ['register_title' => '   ', 'register_button' => '<script>alert(1)</script>']]]);

        $this->get(route('campaign.show', $c))->assertOk()
            ->assertSee('Registrate para participar')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }

    public function test_tips_are_one_per_line_and_length_is_capped(): void
    {
        $c = $this->campaign(['template' => 'fresco', 'branding' => ['texts' => ['footer_note' => str_repeat('a', 1000)]], 'content' => [
            ['type' => 'participate', 'data' => ['texts' => ['tips' => "Primero esto\n\nDespués aquello"]]],
        ]]);

        $html = $this->get(route('campaign.show', $c))->assertOk()->getContent();
        $this->assertStringContainsString('<li>Primero esto</li>', $html);
        $this->assertStringContainsString('<li>Después aquello</li>', $html);
        $this->assertStringNotContainsString('El resultado se define al instante', $html);

        $this->assertSame(Texts::MAX_LENGTH, mb_strlen(Texts::for($c)('footer_note')));
    }

    /** El catálogo no repite claves entre grupos (una clave = un texto). */
    public function test_catalog_keys_are_unique(): void
    {
        $keys = collect(Texts::GLOBAL)->flatMap(fn ($g) => array_keys($g));
        $this->assertSame($keys->count(), $keys->unique()->count());
    }

    /** En el diseñador cada texto lleva su marca invisible (para resaltarlo/abrir su campo); en lo público, nunca. */
    public function test_designer_preview_marks_texts_and_public_page_does_not(): void
    {
        $c = $this->campaign(['template' => 'semillas', 'content' => [['type' => 'hero', 'data' => ['title' => 'Hola']]]]);
        $user = User::factory()->create();
        $user->brands()->attach($c->brand_id);

        $this->get(route('campaign.show', $c))->assertOk()->assertDontSee("\u{2063}", false);

        $html = $this->actingAs($user)->get(route('landing.campaign-preview', [$c, 'inicio']).'?embed=1')->assertOk()->getContent();
        $this->assertStringContainsString('¡Quiero participar!'.Texts::marker('b:button'), $html);
        $this->assertStringContainsString(Texts::marker('p:header_cta'), $html);
        $this->assertArrayHasKey('b:kicker', Texts::labels());
    }

    public function test_marker_is_invisible_and_decodable(): void
    {
        $marker = Texts::marker('p:register_title');

        $this->assertMatchesRegularExpression('/^\x{2063}[\x{200B}\x{200C}\x{200D}\x{2060}]+\x{2064}$/u', $marker);
        $digits = ["\u{200B}" => 0, "\u{200C}" => 1, "\u{200D}" => 2, "\u{2060}" => 3];
        $chars = mb_str_split(mb_substr($marker, 1, -1));
        $decoded = implode('', array_map(fn ($q) => chr(($digits[$q[0]] << 6) | ($digits[$q[1]] << 4) | ($digits[$q[2]] << 2) | $digits[$q[3]]), array_chunk($chars, 4)));
        $this->assertSame('p:register_title', $decoded);
    }
}
