<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_update_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Sumber kode baru yang diajukan mahasiswa (belum menyentuh situs yang sedang aktif)
            $table->string('source_type', 10); // zip, git
            $table->string('zip_path', 255)->nullable();
            $table->string('git_url', 500)->nullable();
            $table->string('git_branch', 80)->nullable();
            $table->string('start_command', 255)->nullable();
            $table->text('note')->nullable();

            // Keputusan admin
            $table->string('status', 20)->default('pending')->index(); // pending, approved, rejected, cancelled
            $table->text('rejection_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_update_requests');
    }
};
