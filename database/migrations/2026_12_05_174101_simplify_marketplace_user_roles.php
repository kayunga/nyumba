<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_verifier')->default(false)->after('role');
            $table->string('role', 20)->default('user')->change();
        });

        DB::table('users')->where('role', 'verifier')->update([
            'role' => 'user',
            'is_verifier' => true,
        ]);

        DB::table('users')->whereIn('role', ['tenant', 'landlord'])->update([
            'role' => 'user',
        ]);
    }

    /**
     * Reverse the migrations.
     *
     * Users that were previously landlords cannot be distinguished from tenants
     * after roles are unified, so marketplace users roll back as tenants.
     */
    public function down(): void
    {
        DB::table('users')->where('is_verifier', true)->update([
            'role' => 'verifier',
        ]);

        DB::table('users')->where('role', 'user')->update([
            'role' => 'tenant',
        ]);

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_verifier');
            $table->string('role', 20)->default('tenant')->change();
        });
    }
};
