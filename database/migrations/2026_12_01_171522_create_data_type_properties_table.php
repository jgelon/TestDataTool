<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('data_type_properties', function (Blueprint $table) {
            $table->id();

            $table->foreignId('data_type_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('name');
            $table->string('display_name');

            $table->string('storage_type');
            $table->string('control_type');

            $table->boolean('required')->default(false);
            $table->boolean('searchable')->default(true);
            $table->boolean('sortable')->default(false);
            $table->boolean('unique_value')->default(false);

            $table->json('options')->nullable();

            $table->integer('sort_order')->default(0);

            $table->timestamps();

            $table->unique(['data_type_id', 'name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('data_type_properties');
    }
};
