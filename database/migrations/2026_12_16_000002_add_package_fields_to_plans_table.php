<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('plans')) {
            return;
        }

        Schema::table('plans', function (Blueprint $table) {
            if (! Schema::hasColumn('plans', 'bandwidth_gb')) {
                $table->unsignedInteger('bandwidth_gb')->nullable();
            }
            if (! Schema::hasColumn('plans', 'websites_count')) {
                $table->unsignedSmallInteger('websites_count')->nullable();
            }
            if (! Schema::hasColumn('plans', 'databases_count')) {
                $table->unsignedSmallInteger('databases_count')->nullable();
            }
            if (! Schema::hasColumn('plans', 'billing_period')) {
                $table->string('billing_period', 20)->default('monthly');
            }
            if (! Schema::hasColumn('plans', 'internal_note')) {
                $table->text('internal_note')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('plans')) {
            return;
        }

        Schema::table('plans', function (Blueprint $table) {
            foreach (['bandwidth_gb', 'websites_count', 'databases_count', 'billing_period', 'internal_note'] as $column) {
                if (Schema::hasColumn('plans', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
