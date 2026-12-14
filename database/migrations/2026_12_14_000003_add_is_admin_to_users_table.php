<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Solo los administradores pueden ver y cambiar la sección Usuarios.
            $table->boolean('is_admin')->default(false)->after('password');
        });

        // Los usuarios que ya existían no deben quedarse sin administrador:
        // se marca el de ADMIN_EMAIL y, si no está, el más antiguo.
        DB::table('users')->where('email', env('ADMIN_EMAIL', 'admin@cancunmood.test'))->update(['is_admin' => true]);

        if (! DB::table('users')->where('is_admin', true)->exists()) {
            DB::table('users')->orderBy('id')->limit(1)->update(['is_admin' => true]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_admin');
        });
    }
};
