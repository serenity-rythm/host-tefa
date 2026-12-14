<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

class Search
{
    /**
     * Cari $term (LIKE, karakter khusus di-escape) pada kolom-kolom internal $columns.
     * $columns harus konstanta dari kode, bukan input pengguna.
     *
     * @param  array<int, string>  $columns
     */
    public static function apply(Builder $query, string $term, array $columns): Builder
    {
        $needle = self::needle($term);

        return $query->where(function (Builder $q) use ($columns, $needle) {
            foreach ($columns as $column) {
                $q->orWhereRaw("{$column} LIKE ? ESCAPE '!'", [$needle]);
            }
        });
    }

    public static function needle(string $term): string
    {
        return '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';
    }

    public static function clean(mixed $value): string
    {
        return is_string($value) ? mb_substr(trim($value), 0, 100) : '';
    }
}
