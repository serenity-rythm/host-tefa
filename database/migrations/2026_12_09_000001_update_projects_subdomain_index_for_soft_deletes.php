<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('projects')) {
            return;
        }

        try {
            Schema::table('projects', function (Blueprint $table) {
                $table->dropUnique(['subdomain']);
            });
        } catch (\Throwable) {
            // Indeks unik sudah dihapus atau menggunakan nama berbeda.
        }

        try {
            Schema::table('projects', function (Blueprint $table) {
                $table->index('subdomain');
            });
        } catch (\Throwable) {
            // Indeks biasa sudah ada.
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('projects')) {
            return;
        }

        try {
            Schema::table('projects', function (Blueprint $table) {
                $table->dropIndex(['subdomain']);
            });
        } catch (\Throwable) {
        }

        try {
            Schema::table('projects', function (Blueprint $table) {
                $table->unique('subdomain');
            });
        } catch (\Throwable) {
        }
    }
};
