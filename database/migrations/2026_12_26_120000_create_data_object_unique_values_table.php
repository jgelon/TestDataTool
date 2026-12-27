<?php

use App\Models\DataType;
use App\Support\UniqueValueIndex;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_object_unique_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('data_type_property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('data_object_id')->constrained()->cascadeOnDelete();
            $table->char('value_hash', 64);
            // Only the database can settle two objects saving the same value at the same moment.
            $table->unique(['data_type_property_id', 'value_hash'], 'unique_property_value');
        });

        // Duplicates that already exist stay as they are: the first object holds the value.
        DataType::query()->each(fn (DataType $dataType) => app(UniqueValueIndex::class)->rebuild($dataType));
    }

    public function down(): void
    {
        Schema::dropIfExists('data_object_unique_values');
    }
};
