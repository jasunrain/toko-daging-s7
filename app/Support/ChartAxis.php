<?php

namespace App\Support;

/**
 * Sumbu nilai grafik: batas atas bulat dan garis bantu yang jatuh di angka rapi.
 */
class ChartAxis
{
    /**
     * Angka depan yang boleh jadi batas atas, beserta jumlah pembagian garis bantunya.
     * Langkahnya rapat supaya puncak data mengisi ±80–100% tinggi grafik (bukan separuh).
     */
    private const STEPS = [
        '1' => 4,    // per 0,25
        '1.2' => 4,  // per 0,3
        '1.5' => 3,  // per 0,5
        '2' => 4,    // per 0,5
        '2.5' => 5,  // per 0,5
        '3' => 3,    // per 1
        '4' => 4,    // per 1
        '5' => 5,    // per 1
        '6' => 3,    // per 2
        '8' => 4,    // per 2
    ];

    /** Batas atas: angka rapi dari STEPS × 10^n yang ≥ $max. */
    public static function ceiling(float $max): float
    {
        if ($max <= 0) {
            return 1;
        }

        $magnitude = 10 ** floor(log10($max));
        foreach (array_keys(self::STEPS) as $step) {
            if ((float) $step * $magnitude >= $max - 1e-9) {
                return (float) $step * $magnitude;
            }
        }

        return 10 * $magnitude;
    }

    /**
     * Nilai garis bantu dari 0 sampai $ceiling, dibagi sesuai STEPS supaya tiap langkah bulat.
     *
     * @return list<float>
     */
    public static function ticks(float $ceiling): array
    {
        $lead = (string) round($ceiling / 10 ** floor(log10($ceiling)), 2);
        $divisions = self::STEPS[$lead] ?? 4;

        return array_map(fn ($i) => $ceiling * $i / $divisions, range(0, $divisions));
    }
}
