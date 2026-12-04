<?php

namespace App\Actions\Brands;

use App\Models\Brand;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

/** Datos de la marca. El slug no se cambia: es la URL del panel y de los enlaces guardados. */
class UpdateBrand
{
    /** @param array{name: string, legal_name?: ?string, logo_path?: ?string} $data */
    public function handle(User $by, Brand $brand, array $data): Brand
    {
        Gate::forUser($by)->authorize('update', $brand);

        $data = Validator::make(Arr::only($data, ['name', 'legal_name', 'logo_path']), [
            'name' => ['required', 'string', 'max:150'],
            'legal_name' => ['nullable', 'string', 'max:150'],
            'logo_path' => ['nullable', 'string', 'max:255'],
        ], [], ['name' => 'nombre', 'legal_name' => 'razón social'])->validate();

        $brand->update($data);

        return $brand;
    }
}
