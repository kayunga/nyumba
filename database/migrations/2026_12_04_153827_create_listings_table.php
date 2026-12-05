<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description');
            $table->string('property_type', 30);
            $table->string('status', 30)->default('draft');
            $table->unsignedInteger('rent_amount');
            $table->unsignedInteger('deposit_amount')->nullable();
            $table->char('currency', 3)->default('ZMW');
            $table->unsignedTinyInteger('bedrooms');
            $table->unsignedTinyInteger('bathrooms')->default(1);
            $table->boolean('is_furnished')->default(false);
            $table->boolean('utilities_included')->default(false);
            $table->string('gender_preference', 20)->nullable();
            $table->string('campus_note')->nullable();
            $table->string('city', 50);
            $table->string('neighbourhood', 100);
            $table->string('address_line')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->date('available_from')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('views_count')->default(0);
            $table->timestamps();

            $table->index(['status', 'city', 'rent_amount']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listings');
    }
};
