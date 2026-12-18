<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                if (! Schema::hasColumn('orders', 'project_id')) {
                    $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
                }
                if (! Schema::hasColumn('orders', 'gateway_order_id')) {
                    $table->string('gateway_order_id', 64)->nullable()->unique();
                }
                if (! Schema::hasColumn('orders', 'amount')) {
                    $table->unsignedBigInteger('amount')->nullable();
                }
                if (! Schema::hasColumn('orders', 'expires_at')) {
                    $table->timestamp('expires_at')->nullable();
                }
            });
        }

        if (! Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->nullable()->constrained()->cascadeOnDelete();
                $table->unsignedBigInteger('invoice_id')->nullable()->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('transaction_code')->nullable();
                $table->string('transaction_id', 100)->nullable()->unique();
                $table->unsignedBigInteger('amount');
                $table->string('payment_method')->nullable();
                $table->string('payment_type', 60)->nullable();
                $table->string('status', 30)->default('pending')->index();
                $table->string('payment_proof')->nullable();
                $table->text('snap_token')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');

        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                if (Schema::hasColumn('orders', 'project_id')) {
                    $table->dropConstrainedForeignId('project_id');
                }
                foreach (['gateway_order_id', 'amount', 'expires_at'] as $column) {
                    if (Schema::hasColumn('orders', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
