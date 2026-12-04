<?php

namespace Tests\Feature;

use App\Support\Turnstile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuildsCampaigns;
use Tests\TestCase;

class CaptchaTest extends TestCase
{
    use BuildsCampaigns, RefreshDatabase;

    private function registration(array $extra = []): array
    {
        return ['full_name' => 'Ana', 'id_number' => '111111111', 'email' => 'ana@example.com', 'accept_terms' => '1', ...$extra];
    }

    private function enable(bool $cloudflareSays): void
    {
        config(['services.turnstile.site_key' => 'site', 'services.turnstile.secret_key' => 'secret']);
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => $cloudflareSays])]);
    }

    public function test_disabled_without_keys(): void
    {
        $c = $this->campaign();
        Http::fake();

        $this->post(route('campaign.register', $c), $this->registration())->assertSessionHasNoErrors();
        $this->get(route('campaign.show', $c))->assertDontSee('cf-turnstile');
        Http::assertNothingSent();
    }

    public function test_registration_requires_a_valid_token(): void
    {
        $this->enable(true);
        $c = $this->campaign();

        $this->get(route('campaign.show', $c))->assertSee('cf-turnstile')->assertSee('data-sitekey="site"', false);

        $this->post(route('campaign.register', $c), $this->registration())
            ->assertSessionHasErrors([Turnstile::FIELD => 'Confirmá que no sos un robot.']);
        $this->assertSame(0, $c->participants()->count());

        $this->post(route('campaign.register', $c), $this->registration([Turnstile::FIELD => 'token-ok']))
            ->assertSessionHasNoErrors();
        $this->assertSame(1, $c->participants()->count());

        Http::assertSent(fn (Request $r) => $r['secret'] === 'secret' && $r['response'] === 'token-ok');
    }

    public function test_rejected_token_blocks_participation_before_touching_codes(): void
    {
        $this->enable(false);
        $c = $this->campaign(['win_probability' => 1]);
        [$code] = $this->codes($c, 1);
        $p = $this->participant($c);

        $this->withSession(["campaign.{$c->id}.participant" => $p->id])
            ->post(route('campaign.participate', $c), ['code' => $code, Turnstile::FIELD => 'bot'])
            ->assertSessionHasErrors(Turnstile::FIELD);

        $this->assertSame(0, $c->entries()->count());
        $this->assertNull($c->codes()->first()->redeemed_at);
    }

    public function test_fails_closed_when_cloudflare_is_down(): void
    {
        config(['services.turnstile.site_key' => 'site', 'services.turnstile.secret_key' => 'secret']);
        Http::fake(fn () => throw new ConnectionException('timeout'));

        $this->assertFalse(Turnstile::verify('token', '1.2.3.4'));
    }
}
