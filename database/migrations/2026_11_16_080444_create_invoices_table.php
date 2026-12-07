<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $t) {
            $t->id();
            $t->string('number', 40)->nullable()->unique();
            $t->unsignedBigInteger('user_id')->index();
            $t->unsignedBigInteger('order_id')->index();
            $t->unsignedBigInteger('service_id')->nullable()->index();   // terisi = invoice perpanjangan
            $t->unsignedBigInteger('amount');
            $t->string('status', 30)->default('unpaid')->index();        // unpaid | pending_verification | paid | cancelled
            $t->string('proof_path')->nullable();
            $t->text('admin_note')->nullable();
            $t->dateTime('due_at');
            $t->dateTime('paid_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
