<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->string('semester', 20)->nullable()->after('subdomain')->index();
        });

        // Isi semester proyek yang sudah ada dari tanggal pengajuannya (termasuk yang soft-deleted).
        DB::table('projects')->orderBy('id')->chunkById(200, function ($rows) {
            foreach ($rows as $row) {
                $date = $row->created_at ? Carbon::parse($row->created_at) : Carbon::now();

                // Ganjil: Agu-Jan (Januari ikut Ganjil tahun sebelumnya). Genap: Feb-Jul.
                $label = match (true) {
                    $date->month >= 8 => 'Ganjil '.$date->year,
                    $date->month === 1 => 'Ganjil '.($date->year - 1),
                    default => 'Genap '.$date->year,
                };

                DB::table('projects')->where('id', $row->id)->update(['semester' => $label]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropIndex(['semester']);
            $table->dropColumn('semester');
        });
    }
};
