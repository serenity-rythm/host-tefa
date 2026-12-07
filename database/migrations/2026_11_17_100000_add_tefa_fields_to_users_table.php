<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $t) {
                $t->string('role', 20)->default('customer');          // admin | customer
            });
        }

        if (! Schema::hasColumn('users', 'customer_type')) {
            Schema::table('users', function (Blueprint $t) {
                $t->string('customer_type', 20)->default('public');   // public | internal
            });
        }
    }

    public function down(): void
    {
        foreach (['role', 'customer_type'] as $col) {
            if (Schema::hasColumn('users', $col)) {
                Schema::table('users', fn (Blueprint $t) => $t->dropColumn($col));
            }
        }
    }
};
