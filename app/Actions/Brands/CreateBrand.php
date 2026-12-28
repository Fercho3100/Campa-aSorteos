<?php

namespace App\Actions\Brands;

use App\Models\Brand;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Crea una marca (tenant). Solo el super admin (BrandPolicy::create). */
class CreateBrand
{
    /** @param array{name: string, slug?: ?string, legal_name?: ?string, logo_path?: ?string} $data */
    public function handle(User $by, array $data): Brand
    {
        Gate::forUser($by)->authorize('create', Brand::class);

        $data['slug'] = Str::slug(filled($data['slug'] ?? null) ? $data['slug'] : ($data['name'] ?? ''));

        $data = Validator::make($data, [
            'name' => ['required', 'string', 'max:150'],
            'slug' => self::slugRules(),
            'legal_name' => ['nullable', 'string', 'max:150'],
            'logo_path' => ['nullable', 'string', 'max:255'],
        ], [], ['name' => 'nombre', 'slug' => 'dirección', 'legal_name' => 'razón social'])->validate();

        return Brand::create($data);
    }

    /** El slug es la URL del panel de la marca (/admin/{slug}): no se cambia después. */
    public static function slugRules(): array
    {
        return ['required', 'string', 'max:60', 'alpha_dash', Rule::notIn(Brand::RESERVED_SLUGS), Rule::unique('brands', 'slug')];
    }
}
