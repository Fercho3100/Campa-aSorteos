<?php

namespace Tests\Feature;

use App\Actions\Participation\RedeemCode;
use App\Actions\RegisterParticipant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Support\BuildsCampaigns;
use Tests\TestCase;

class CustomFieldsTest extends TestCase
{
    use BuildsCampaigns, RefreshDatabase;

    private function fields(): array
    {
        return [
            ['key' => 'frecuencia', 'label' => '¿Cada cuánto consumís?', 'type' => 'radio', 'options' => ['Diario', 'Semanal'], 'required' => true, 'scope' => 'registration'],
            ['key' => 'comercio', 'label' => '¿Dónde compraste?', 'type' => 'select', 'options' => ['Súper A', 'Súper B'], 'required' => true, 'scope' => 'entry'],
        ];
    }

    public function test_registration_answers_are_validated_and_stored(): void
    {
        $c = $this->campaign(['custom_fields' => $this->fields()]);

        $p = app(RegisterParticipant::class)->handle($c, [
            'full_name' => 'Ana', 'id_number' => '1-1111-1111', 'email' => 'ANA@x.com',
            'answers' => ['frecuencia' => 'Diario', 'inventada' => 'x'],
        ]);

        $this->assertSame(['frecuencia' => 'Diario'], $p->answers); // descarta claves no definidas
        $this->assertSame('111111111', $p->id_number);
        $this->assertSame('ana@x.com', $p->email);
    }

    public function test_invalid_registration_answer_fails(): void
    {
        $c = $this->campaign(['custom_fields' => $this->fields()]);

        $this->expectException(ValidationException::class);
        app(RegisterParticipant::class)->handle($c, [
            'full_name' => 'Ana', 'id_number' => '1', 'email' => 'a@x.com',
            'answers' => ['frecuencia' => 'Nunca'],
        ]);
    }

    public function test_per_entry_answers_required_and_stored_on_entry(): void
    {
        $c = $this->campaign(['custom_fields' => $this->fields(), 'win_probability' => 0]);
        [$a, $b] = $this->codes($c, 2);
        $p = $this->participant($c);

        $entry = app(RedeemCode::class)->handle($c, $p, $a, ['comercio' => 'Súper B'])->entry;
        $this->assertSame(['comercio' => 'Súper B'], $entry->answers);

        $this->expectException(ValidationException::class);
        app(RedeemCode::class)->handle($c, $p, $b, []);
    }
}
