<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('tenant')->after('password')->index();
            $table->string('phone', 20)->nullable()->after('role')->index();
            $table->timestamp('phone_verified_at')->nullable()->after('phone');
            $table->string('provider')->nullable()->after('phone_verified_at');
            $table->string('provider_id')->nullable()->after('provider');
            $table->string('avatar')->nullable()->after('provider_id');
            $table->timestamp('consented_at')->nullable()->after('avatar');

            $table->unique(['provider', 'provider_id']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['provider', 'provider_id']);
            $table->dropColumn(['role', 'phone', 'phone_verified_at', 'provider', 'provider_id', 'avatar', 'consented_at']);
        });
    }
};
