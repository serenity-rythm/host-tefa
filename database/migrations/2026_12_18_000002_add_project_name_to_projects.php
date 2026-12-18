<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('projects')) {
            return;
        }

        Schema::table('projects', function (Blueprint $table) {
            if (! Schema::hasColumn('projects', 'project_name')) {
                $table->string('project_name', 180)->nullable();
            }
            if (Schema::hasColumn('projects', 'group_name')) {
                $table->string('group_name', 120)->nullable()->change();
            }
            if (Schema::hasColumn('projects', 'project_title')) {
                $table->string('project_title', 180)->nullable()->change();
            }
        });

        DB::table('projects')
            ->whereNull('project_name')
            ->update(['project_name' => DB::raw('project_title')]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('projects') || ! Schema::hasColumn('projects', 'project_name')) {
            return;
        }

        DB::table('projects')
            ->whereNull('project_name')
            ->update(['project_name' => 'Nama Proyek']);
        DB::table('projects')
            ->whereNull('group_name')
            ->update(['group_name' => 'Perorangan']);
        DB::table('projects')
            ->whereNull('project_title')
            ->update(['project_title' => DB::raw('project_name')]);

        Schema::table('projects', function (Blueprint $table) {
            $table->string('group_name', 120)->nullable(false)->change();
            $table->string('project_title', 180)->nullable(false)->change();
            $table->dropColumn('project_name');
        });
    }
};
