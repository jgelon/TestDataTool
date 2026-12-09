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
        Schema::table('data_type_properties', function (Blueprint $table) {
            $table->boolean('masked')->default(false)->after('unique_value');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('data_type_properties', function (Blueprint $table) {
            $table->dropColumn('masked');
        });
    }
};
