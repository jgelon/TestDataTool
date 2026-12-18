<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('data_objects', function (Blueprint $table) {
            // The CSV import an object was created by, so a whole import can be undone.
            $table->foreignId('data_object_import_id')
                ->nullable()
                ->after('created_by')
                ->constrained('data_object_imports')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('data_objects', function (Blueprint $table) {
            $table->dropConstrainedForeignId('data_object_import_id');
        });
    }
};
