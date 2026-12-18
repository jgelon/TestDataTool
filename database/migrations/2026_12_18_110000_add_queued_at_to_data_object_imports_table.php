<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('data_object_imports', function (Blueprint $table) {
            // Set when the import was handed to a queue worker instead of being driven by the browser.
            $table->timestamp('queued_at')->nullable()->after('completed_at');
        });
    }

    public function down(): void
    {
        Schema::table('data_object_imports', function (Blueprint $table) {
            $table->dropColumn('queued_at');
        });
    }
};
