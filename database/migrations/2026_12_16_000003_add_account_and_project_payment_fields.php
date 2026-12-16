<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (! Schema::hasColumn('users', 'account_type')) {
                    $table->string('account_type', 20)->default('umum');
                }
                if (! Schema::hasColumn('users', 'mock_verified_email')) {
                    $table->boolean('mock_verified_email')->default(false);
                }
            });
        }

        if (Schema::hasTable('projects')) {
            Schema::table('projects', function (Blueprint $table) {
                if (! Schema::hasColumn('projects', 'plan_id')) {
                    $table->foreignId('plan_id')->nullable()->constrained('plans')->nullOnDelete();
                }
                if (! Schema::hasColumn('projects', 'price')) {
                    $table->unsignedInteger('price')->default(0);
                }
                if (! Schema::hasColumn('projects', 'billing_period')) {
                    $table->string('billing_period', 20)->nullable();
                }
                if (! Schema::hasColumn('projects', 'payment_status')) {
                    $table->string('payment_status', 30)->default('gratis');
                }
                if (! Schema::hasColumn('projects', 'account_type')) {
                    $table->string('account_type', 20)->default('umum');
                }
                if (! Schema::hasColumn('projects', 'paid_at')) {
                    $table->timestamp('paid_at')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('projects')) {
            Schema::table('projects', function (Blueprint $table) {
                if (Schema::hasColumn('projects', 'plan_id')) {
                    $table->dropConstrainedForeignId('plan_id');
                }
                foreach (['price', 'billing_period', 'payment_status', 'account_type', 'paid_at'] as $column) {
                    if (Schema::hasColumn('projects', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                foreach (['account_type', 'mock_verified_email'] as $column) {
                    if (Schema::hasColumn('users', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
