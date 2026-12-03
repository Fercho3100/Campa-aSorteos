<?php

namespace App\Console\Commands;

use App\Enums\BrandRole;
use App\Models\Brand;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Crea (o actualiza) un usuario del panel y su marca. Pensado para producción: la
 * contraseña se pide oculta y nunca queda en el historial de la terminal.
 *
 *   php artisan promos:admin                      (super admin: ve todas las marcas)
 *   php artisan promos:admin --brand-user         (usuario de una sola marca)
 */
class CreateAdmin extends Command
{
    protected $signature = 'promos:admin
        {--email= : Correo del usuario}
        {--name= : Nombre del usuario}
        {--brand= : Nombre de la marca (se crea si no existe)}
        {--brand-user : Usuario de marca en lugar de super admin}';

    protected $description = 'Crea o actualiza un usuario del panel y su marca';

    public function handle(): int
    {
        $email = mb_strtolower(trim($this->option('email') ?: text('Correo', required: true)));
        $name = $this->option('name') ?: text('Nombre', default: Str::before($email, '@'), required: true);
        $brandName = $this->option('brand') ?: text('Marca', placeholder: 'Ej.: Tortillería La Abuela', required: true);
        $password = password('Contraseña (mínimo 10 caracteres)', required: true);

        $validator = Validator::make(
            ['email' => $email, 'name' => $name, 'brand' => $brandName, 'password' => $password],
            ['email' => ['required', 'email', 'max:150'], 'name' => ['required', 'max:150'], 'brand' => ['required', 'max:150'], 'password' => ['required', 'min:10']],
        );
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        [$user, $brand, $created] = DB::transaction(function () use ($email, $name, $brandName, $password) {
            $slug = Str::slug($brandName) ?: 'marca';
            $brand = Brand::firstOrCreate(['slug' => $slug], ['name' => $brandName]);

            $user = User::firstOrNew(['email' => $email]);
            $created = ! $user->exists;
            $user->fill(['name' => $name, 'password' => $password, 'is_super_admin' => ! $this->option('brand-user')])->save();
            $user->brands()->syncWithoutDetaching([$brand->id => ['role' => BrandRole::Admin->value]]);

            return [$user, $brand, $created];
        });

        $this->info(($created ? 'Usuario creado' : 'Usuario actualizado').": {$user->email}".($user->is_super_admin ? ' (super admin)' : ''));
        $this->info("Marca: {$brand->name} → ".url("/admin/{$brand->slug}"));

        return self::SUCCESS;
    }
}
