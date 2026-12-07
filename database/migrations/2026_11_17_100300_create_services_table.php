<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('services')) {
            return;
        }

        Schema::create('services', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->index();
            $t->unsignedBigInteger('plan_id')->index();
            $t->unsignedBigInteger('order_id')->index();
            $t->string('type', 20);                                   // vps | shared
            $t->string('label', 100);
            $t->string('status', 20)->default('pending')->index();    // pending|provisioning|active|suspended|terminated|failed
            $t->string('ip_address', 45)->nullable();
            $t->unsignedInteger('proxmox_vmid')->nullable();
            $t->unsignedInteger('aapanel_site_id')->nullable();
            $t->text('credentials')->nullable();                      // terenkripsi oleh Laravel
            $t->text('provision_error')->nullable();
            $t->dateTime('activated_at')->nullable();
            $t->dateTime('expires_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
