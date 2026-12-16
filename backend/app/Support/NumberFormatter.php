<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class NumberFormatter
{
    /**
     * Ambil nomor urut berikutnya dari tabel counters (transaksional, FOR UPDATE).
     */
    public static function next(string $key): int
    {
        return DB::transaction(function () use ($key) {
            DB::table('counters')->insertOrIgnore([
                'name' => $key,
                'value' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $row = DB::table('counters')->where('name', $key)->lockForUpdate()->first();

            $value = (int) $row->value + 1;
            DB::table('counters')->where('name', $key)->update([
                'value' => $value,
                'updated_at' => now(),
            ]);

            return $value;
        });
    }

    /**
     * Format nomor bisnis: BK-2026-000001
     */
    public static function format(string $prefix, ?int $year = null): string
    {
        $year ??= (int) now()->format('Y');

        return sprintf('%s-%d-%06d', $prefix, $year, self::next(strtolower($prefix)));
    }
}
