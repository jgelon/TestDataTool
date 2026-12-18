<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('data_object_imports', function (Blueprint $table) {
            // The rows that were skipped, kept as a CSV file to fix and import again.
            $table->string('failed_file_path')->nullable()->after('file_path');
            // Why the import stopped, when a chunk could not be handled.
            $table->text('failure')->nullable()->after('errors');
        });
    }

    public function down(): void
    {
        Schema::table('data_object_imports', function (Blueprint $table) {
            $table->dropColumn(['failed_file_path', 'failure']);
        });
    }
};
