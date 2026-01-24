<?php

namespace App\Helpers;

/**
 * Helper class untuk pembulatan volume berdasarkan strategi yang berbeda
 * Digunakan dalam perhitungan trade untuk membulatkan volume sesuai aturan bisnis
 */
class Rounding
{
    // Konstanta untuk jenis pembulatan
    public const ROUNDING_THOUSANDS = 'thousands';
    public const ROUNDING_HUNDREDS = 'hundreds';
    public const ROUNDING_TWENTY = 'twenty';
    public const ROUNDING_TENS = 'tens';
    public const ROUNDING_UNIT = 'unit';

    /**
     * Mendapatkan semua nilai rounding yang tersedia
     * 
     * @return array - Array berisi semua jenis rounding
     */
    public static function values(): array
    {
        return [
            self::ROUNDING_UNIT,
            self::ROUNDING_TENS,
            self::ROUNDING_TWENTY,
            self::ROUNDING_HUNDREDS,
            self::ROUNDING_THOUSANDS,
        ];
    }

    /**
     * Membulatkan nilai berdasarkan tipe rounding yang dipilih
     * 
     * @param float $value - Nilai yang akan dibulatkan
     * @param string $type - Jenis pembulatan (thousands, hundreds, twenty, tens, unit)
     * @return int - Nilai yang sudah dibulatkan
     */
    public static function round(float $value, string $type): int
    {
        $absValue = abs($value);
        
        switch ($type) {
            case self::ROUNDING_THOUSANDS:
                // Bulatkan ke kelipatan 1000 terdekat
                return (int) (round($absValue / 1000) * 1000);
                
            case self::ROUNDING_HUNDREDS:
                // Bulatkan ke kelipatan 100 terdekat
                return (int) (round($absValue / 100) * 100);
                
            case self::ROUNDING_TWENTY:
                // Aturan khusus untuk twenty rounding:
                // - Jika sisa bagi > 11 -> bulatkan ke atas
                // - Jika sisa bagi <= 10 -> bulatkan ke bawah
                $remainder = $absValue % 20;
                if ($remainder > 11) {
                    return (int) (ceil($absValue / 20) * 20);
                } else {
                    return (int) (floor($absValue / 20) * 20);
                }
                
            case self::ROUNDING_TENS:
                // Bulatkan ke kelipatan 10 terdekat
                return (int) (round($absValue / 10) * 10);
                
            case self::ROUNDING_UNIT:
            default:
                // Tidak ada pembulatan, return nilai integer
                return (int) $absValue;
        }
    }
}
