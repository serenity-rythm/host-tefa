<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('plans')) {
            return;
        }

        Schema::create('plans', function (Blueprint $t) {
            $t->id();
            $t->string('type', 20);                                   // vps | shared
            $t->string('name', 100);
            $t->string('description')->nullable();
            $t->unsignedSmallInteger('cpu_cores')->default(1);
            $t->unsignedInteger('ram_mb')->default(1024);
            $t->unsignedInteger('disk_gb')->default(10);
            $t->unsignedInteger('price_monthly');
            $t->unsignedInteger('internal_price_monthly')->nullable();
            $t->unsignedInteger('proxmox_template_id')->nullable();
            $t->string('php_version', 10)->default('82');
            $t->boolean('is_active')->default(true);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
