<?php

namespace Tests\Feature\Admin;

use App\Actions\Brands\AddBrandUser;
use App\Actions\Brands\CreateBrand;
use App\Actions\Brands\RemoveBrandUser;
use App\Actions\Brands\UpdateBrandUser;
use App\Enums\BrandRole;
use App\Filament\Resources\BrandUsers\Pages\ListBrandUsers;
use App\Filament\Tenancy\EditBrandProfile;
use App\Filament\Tenancy\RegisterBrand;
use App\Models\Brand;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

/** Marcas y usuarios desde el panel: roles, límites entre marcas y el último administrador. */
class BrandUsersTest extends TestCase
{
    use RefreshDatabase;

    private Brand $brandA;

    private Brand $brandB;

    private User $adminA;

    private User $memberA;

    private User $adminB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->brandA = Brand::create(['name' => 'Marca A', 'slug' => 'marca-a']);
        $this->brandB = Brand::create(['name' => 'Marca B', 'slug' => 'marca-b']);
        $this->adminA = $this->userIn($this->brandA, BrandRole::Admin, 'admin-a@x.com');
        $this->memberA = $this->userIn($this->brandA, BrandRole::Member, 'member-a@x.com');
        $this->adminB = $this->userIn($this->brandB, BrandRole::Admin, 'admin-b@x.com');
    }

    private function userIn(Brand $brand, BrandRole $role, string $email): User
    {
        $user = User::factory()->create(['email' => $email]);
        $brand->users()->attach($user->id, ['role' => $role->value]);

        return $user;
    }

    private function inPanel(User $user, Brand $tenant): void
    {
        $this->actingAs($user);
        Filament::setCurrentPanel('admin');
        Filament::setTenant($tenant);
        Filament::bootCurrentPanel();
    }

    public function test_only_super_admin_creates_brands_and_slug_is_safe(): void
    {
        $root = User::factory()->create(['is_super_admin' => true]);

        $brand = app(CreateBrand::class)->handle($root, ['name' => 'Café Ñandú', 'legal_name' => 'Café S.A.']);
        $this->assertSame('cafe-nandu', $brand->slug);

        $this->expectException(AuthorizationException::class);
        app(CreateBrand::class)->handle($this->adminA, ['name' => 'Otra']);
    }

    public function test_reserved_or_taken_slugs_are_rejected(): void
    {
        $root = User::factory()->create(['is_super_admin' => true]);

        foreach (['new', 'profile', 'marca-a'] as $slug) {
            try {
                app(CreateBrand::class)->handle($root, ['name' => 'X', 'slug' => $slug]);
                $this->fail("Aceptó el slug $slug");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('slug', $e->errors());
            }
        }
    }

    public function test_admin_adds_new_and_existing_users_without_touching_existing_accounts(): void
    {
        $add = app(AddBrandUser::class);

        $new = $add->handle($this->adminA, $this->brandA, ['email' => ' Nueva@X.com ', 'name' => 'Nueva', 'password' => 'una-clave-larga', 'role' => 'member']);
        $this->assertSame('nueva@x.com', $new->email);
        $this->assertTrue(Hash::check('una-clave-larga', $new->password));
        $this->assertSame(BrandRole::Member, $new->brandRole($this->brandA->id));

        // Cuenta existente de la marca B: solo recibe acceso; nombre y contraseña no cambian.
        $hash = $this->adminB->password;
        $add->handle($this->adminA, $this->brandA, ['email' => 'admin-b@x.com', 'name' => 'Hackeado', 'password' => 'otra-clave-larga', 'role' => BrandRole::Admin]);
        $this->adminB->refresh();
        $this->assertNotSame('Hackeado', $this->adminB->name);
        $this->assertSame($hash, $this->adminB->password);
        $this->assertSame(BrandRole::Admin, $this->adminB->brandRole($this->brandA->id));
        $this->assertSame(BrandRole::Admin, $this->adminB->brandRole($this->brandB->id));
    }

    public function test_add_rejects_duplicates_and_new_accounts_without_password(): void
    {
        $add = app(AddBrandUser::class);

        try {
            $add->handle($this->adminA, $this->brandA, ['email' => 'member-a@x.com', 'role' => 'member']);
            $this->fail('Agregó dos veces al mismo usuario');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('ya pertenece', $e->getMessage());
        }

        $this->expectException(InvalidArgumentException::class);
        $add->handle($this->adminA, $this->brandA, ['email' => 'sin-clave@x.com', 'name' => 'Sin clave', 'role' => 'member']);
    }

    public function test_members_and_other_brand_admins_cannot_manage_users(): void
    {
        foreach ([[$this->memberA, $this->brandA], [$this->adminB, $this->brandA], [$this->adminA, $this->brandB]] as [$by, $brand]) {
            try {
                app(AddBrandUser::class)->handle($by, $brand, ['email' => 'z@x.com', 'name' => 'Z', 'password' => 'una-clave-larga', 'role' => 'admin']);
                $this->fail("{$by->email} administró {$brand->slug}");
            } catch (AuthorizationException) {
                $this->assertDatabaseMissing('users', ['email' => 'z@x.com']);
            }
        }
    }

    public function test_brand_always_keeps_one_admin(): void
    {
        try {
            app(UpdateBrandUser::class)->handle($this->adminA, $this->brandA, $this->adminA, ['role' => 'member']);
            $this->fail('Dejó la marca sin administrador');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('al menos un administrador', $e->getMessage());
        }

        $root = User::factory()->create(['is_super_admin' => true]);
        $this->expectException(InvalidArgumentException::class);
        app(RemoveBrandUser::class)->handle($root, $this->brandA, $this->adminA);
    }

    public function test_role_change_and_account_edits_respect_other_brands(): void
    {
        $update = app(UpdateBrandUser::class);

        // Cuenta solo de esta marca: el admin cambia rol, nombre y contraseña.
        $update->handle($this->adminA, $this->brandA, $this->memberA, ['role' => 'admin', 'name' => 'Nuevo nombre', 'password' => 'clave-nueva-123']);
        $this->memberA->refresh();
        $this->assertSame(BrandRole::Admin, $this->memberA->brandRole($this->brandA->id));
        $this->assertSame('Nuevo nombre', $this->memberA->name);
        $this->assertTrue(Hash::check('clave-nueva-123', $this->memberA->password));

        // Cuenta que también es de la marca B: solo el rol.
        $this->brandA->users()->attach($this->adminB->id, ['role' => 'member']);
        $update->handle($this->adminA, $this->brandA, $this->adminB, ['role' => 'admin', 'name' => $this->adminB->name]);
        $this->assertSame(BrandRole::Admin, $this->adminB->brandRole($this->brandA->id));

        $this->expectException(InvalidArgumentException::class);
        $update->handle($this->adminA, $this->brandA, $this->adminB, ['role' => 'admin', 'password' => 'tomar-la-cuenta']);
    }

    public function test_remove_detaches_without_deleting_and_not_yourself(): void
    {
        app(RemoveBrandUser::class)->handle($this->adminA, $this->brandA, $this->memberA);
        $this->assertNull($this->memberA->brandRole($this->brandA->id));
        $this->assertDatabaseHas('users', ['id' => $this->memberA->id]);

        $this->expectException(InvalidArgumentException::class);
        app(RemoveBrandUser::class)->handle($this->adminA, $this->brandA, $this->adminA);
    }

    public function test_users_page_is_only_for_brand_admins_and_lists_own_brand(): void
    {
        $this->actingAs($this->adminA)->get('/admin/marca-a/usuarios')->assertOk()->assertSee('member-a@x.com')->assertDontSee('admin-b@x.com');
        $this->actingAs($this->memberA)->get('/admin/marca-a/usuarios')->assertForbidden();
        $this->actingAs($this->adminA)->get('/admin/marca-b/usuarios')->assertNotFound();
    }

    public function test_panel_actions_add_edit_and_remove_users(): void
    {
        $this->inPanel($this->adminA, $this->brandA);

        Livewire::test(ListBrandUsers::class)
            ->assertCanSeeTableRecords([$this->adminA, $this->memberA])
            ->assertCanNotSeeTableRecords([$this->adminB])
            ->callAction('addUser', ['email' => 'panel@x.com', 'name' => 'Panel', 'password' => 'una-clave-larga', 'role' => 'admin'])
            ->assertHasNoActionErrors()
            // Cuenta de otra marca: dentro del panel también se encuentra por correo (sin scope de tenancy).
            ->callAction('addUser', ['email' => 'admin-b@x.com', 'role' => 'member'])
            ->assertHasNoActionErrors()
            ->callAction(TestAction::make('editUser')->table($this->memberA), ['role' => 'admin', 'name' => 'Ascendido'])
            ->assertHasNoActionErrors()
            ->callAction(TestAction::make('removeUser')->table($this->memberA))
            ->assertActionHidden(TestAction::make('removeUser')->table($this->adminA));

        $this->assertSame(BrandRole::Admin, User::where('email', 'panel@x.com')->firstOrFail()->brandRole($this->brandA->id));
        $this->assertSame('Ascendido', $this->memberA->fresh()->name);
        $this->assertSame(BrandRole::Member, $this->adminB->brandRole($this->brandA->id));
        $this->assertSame(1, User::where('email', 'admin-b@x.com')->count());
        $this->assertNull($this->memberA->brandRole($this->brandA->id));
    }

    public function test_brand_profile_and_registration_pages(): void
    {
        $this->actingAs($this->adminA)->get('/admin/marca-a/profile')->assertOk();
        $this->actingAs($this->memberA)->get('/admin/marca-a/profile')->assertNotFound();
        $this->actingAs($this->adminA)->get('/admin/new')->assertNotFound();

        $this->inPanel($this->adminA, $this->brandA);
        Livewire::test(EditBrandProfile::class)
            ->fillForm(['name' => 'Marca A renombrada', 'legal_name' => 'A S.A.'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('Marca A renombrada', $this->brandA->fresh()->name);
        $this->assertSame('marca-a', $this->brandA->fresh()->slug);

        $root = User::factory()->create(['is_super_admin' => true]);
        $this->inPanel($root, $this->brandA);
        Livewire::test(RegisterBrand::class)
            ->fillForm(['name' => 'Marca C', 'slug' => 'marca-c'])
            ->call('register')
            ->assertHasNoFormErrors();
        $this->assertDatabaseHas('brands', ['slug' => 'marca-c']);
    }

    public function test_super_admin_without_brands_can_reach_registration(): void
    {
        $root = User::factory()->create(['is_super_admin' => true]);
        Brand::query()->delete();

        $this->actingAs($root)->get('/admin/new')->assertOk()->assertSee('Nueva marca');
    }
}
