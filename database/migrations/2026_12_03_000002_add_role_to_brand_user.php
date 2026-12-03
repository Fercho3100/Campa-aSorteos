<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Rol dentro de la marca: admin (edita la marca y sus usuarios) o member (opera campañas).
        Schema::table('brand_user', function (Blueprint $table) {
            $table->string('role', 20)->default('member')->after('user_id');
            $table->timestamps();
        });

        // Hasta ahora todo usuario de marca tenía acceso completo: se conservan como administradores.
        DB::table('brand_user')->update(['role' => 'admin']);
    }

    public function down(): void
    {
        Schema::table('brand_user', function (Blueprint $table) {
            $table->dropColumn(['role', 'created_at', 'updated_at']);
        });
    }
};
