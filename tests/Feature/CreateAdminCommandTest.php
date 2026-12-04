<?php

namespace Tests\Feature;

use App\Enums\BrandRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_super_admin_with_brand_and_hashed_password(): void
    {
        $this->artisan('promos:admin', ['--email' => 'Ana@Marca.cr', '--name' => 'Ana', '--brand' => 'Tortillería La Abuela'])
            ->expectsQuestion('Contraseña (mínimo 10 caracteres)', 'una-clave-larga')
            ->assertSuccessful();

        $user = User::where('email', 'ana@marca.cr')->firstOrFail();
        $this->assertTrue($user->is_super_admin);
        $this->assertTrue(Hash::check('una-clave-larga', $user->password));
        $this->assertSame('tortilleria-la-abuela', $user->brands()->first()->slug);
        $this->actingAs($user)->get('/admin/tortilleria-la-abuela')->assertOk();
    }

    public function test_brand_user_and_short_password_is_rejected(): void
    {
        $this->artisan('promos:admin', ['--email' => 'b@x.cr', '--name' => 'B', '--brand' => 'Marca B', '--brand-user' => true])
            ->expectsQuestion('Contraseña (mínimo 10 caracteres)', 'corta')
            ->assertFailed();
        $this->assertDatabaseMissing('users', ['email' => 'b@x.cr']);

        $this->artisan('promos:admin', ['--email' => 'b@x.cr', '--name' => 'B', '--brand' => 'Marca B', '--brand-user' => true])
            ->expectsQuestion('Contraseña (mínimo 10 caracteres)', 'clave-suficiente')
            ->assertSuccessful();
        $user = User::where('email', 'b@x.cr')->first();
        $this->assertFalse($user->is_super_admin);
        // El primer usuario de la marca la administra (puede agregar a los demás desde el panel).
        $this->assertSame(BrandRole::Admin, $user->brandRole($user->brands()->first()->id));
    }
}
