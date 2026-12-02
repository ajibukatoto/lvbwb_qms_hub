<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qms_backups', function (Blueprint $table) {
            $table->id();

            $table->string('backup_reference')->unique();
            $table->string('file_name');
            $table->string('file_path');
            $table->string('backup_type')->default('full');

            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('checksum', 64)->nullable();

            $table->string('status')->default('pending');
            $table->text('remarks')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('completed_at')->nullable();

            $table->timestamps();

            $table->index('status');
            $table->index('completed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qms_backups');
    }
};
