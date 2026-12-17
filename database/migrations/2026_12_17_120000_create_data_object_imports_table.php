<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_object_imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('data_type_id')->constrained()->cascadeOnDelete();
            $table->string('original_name');
            // Null once the import has finished: the file is removed then.
            $table->string('file_path')->nullable();
            $table->boolean('has_header');
            $table->string('delimiter', 1);
            $table->json('headers')->nullable();
            $table->json('preview')->nullable();
            $table->unsignedInteger('column_count');
            $table->json('mapping')->nullable();
            // uploaded (waiting for the mapping), running, completed
            $table->string('status')->default('uploaded');
            $table->unsignedInteger('total_rows');
            $table->unsignedInteger('processed_rows')->default(0);
            $table->unsignedInteger('created_rows')->default(0);
            $table->unsignedInteger('failed_rows')->default(0);
            // Where the next row starts in the file, and how many records (header included) were read.
            $table->unsignedBigInteger('file_offset')->default(0);
            $table->unsignedInteger('record_number')->default(0);
            $table->json('errors')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_object_imports');
    }
};
