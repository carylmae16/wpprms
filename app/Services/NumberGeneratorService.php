<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class NumberGeneratorService
{
    /**
     * Generate a clean sequential document number such as PPMP-2026-0001.
     */
    public function generate(string $table, string $column, string $prefix, ?int $year = null, int $padLength = 4): string
    {
        $year = $year ?? (int) now()->format('Y');
        $pattern = sprintf('%s-%d-', strtoupper($prefix), $year);

        $latest = DB::table($table)
            ->where($column, 'like', $pattern.'%')
            ->orderByDesc($column)
            ->value($column);

        $nextNumber = 1;

        if ($latest && preg_match('/(\d+)$/', $latest, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        }

        return $pattern.str_pad((string) $nextNumber, $padLength, '0', STR_PAD_LEFT);
    }
}
