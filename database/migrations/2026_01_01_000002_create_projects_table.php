<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Identitas kelompok & proyek
            $table->string('group_name', 120);
            $table->string('team_members', 500)->nullable();
            $table->string('project_title', 180);
            $table->text('description')->nullable();

            // Konfigurasi hosting
            $table->string('subdomain', 63)->unique();
            $table->string('stack', 20); // static, php, laravel, nodejs, python
            $table->string('php_version', 10)->default('83');
            $table->boolean('needs_database')->default(false);
            $table->string('source_type', 10); // zip, git
            $table->string('zip_path', 255)->nullable();
            $table->string('git_url', 500)->nullable();
            $table->string('git_branch', 80)->default('main');
            $table->string('start_command', 255)->nullable();

            // Status & approval
            $table->string('status', 30)->default('pending_approval')->index();
            $table->text('rejection_reason')->nullable();
            $table->text('last_error')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('deployed_at')->nullable();

            // Resource hasil provisioning di VM 2 (aaPanel)
            $table->string('aapanel_site_id', 64)->nullable();
            $table->string('remote_path', 255)->nullable();
            $table->unsignedInteger('app_port')->nullable()->unique();
            $table->string('db_name', 64)->nullable();
            $table->string('db_username', 64)->nullable();
            $table->text('db_password')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
