<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            if (! Schema::hasColumn('plans', 'allowed_stacks')) {
                $table->json('allowed_stacks')->nullable();
            }
            if (! Schema::hasColumn('plans', 'allowed_php_versions')) {
                $table->json('allowed_php_versions')->nullable();
            }
            if (! Schema::hasColumn('plans', 'allow_database')) {
                $table->boolean('allow_database')->default(false);
            }
            if (! Schema::hasColumn('plans', 'max_databases')) {
                $table->unsignedSmallInteger('max_databases')->default(0);
            }
        });

        Schema::table('projects', function (Blueprint $table) {
            if (! Schema::hasColumn('projects', 'allowed_stacks')) {
                $table->json('allowed_stacks')->nullable();
            }
            if (! Schema::hasColumn('projects', 'allowed_php_versions')) {
                $table->json('allowed_php_versions')->nullable();
            }
            if (! Schema::hasColumn('projects', 'allow_database')) {
                $table->boolean('allow_database')->default(false);
            }
            if (! Schema::hasColumn('projects', 'max_databases')) {
                $table->unsignedSmallInteger('max_databases')->default(0);
            }
        });
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            foreach (['allowed_stacks', 'allowed_php_versions', 'allow_database', 'max_databases'] as $column) {
                if (Schema::hasColumn('plans', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('projects', function (Blueprint $table) {
            foreach (['allowed_stacks', 'allowed_php_versions', 'allow_database', 'max_databases'] as $column) {
                if (Schema::hasColumn('projects', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
