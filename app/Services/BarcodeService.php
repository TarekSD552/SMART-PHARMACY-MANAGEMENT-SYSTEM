<?php

namespace App\Services;

use App\Models\Medicine;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class BarcodeService
{
    /**
     * Generate a unique 12-digit internal barcode for a medicine.
     * Starts with '200' (standard internal store prefix) followed by 9 digits.
     */
    public static function generateInternalBarcode(?int $medicineId = null): string
    {
        return DB::transaction(function () use ($medicineId) {
            $baseId = $medicineId ?? ((Medicine::max('id') ?? 0) + 1);
            $suffix = str_pad((string) $baseId, 9, '0', STR_PAD_LEFT);
            $barcode = '200' . substr($suffix, -9);

            // Ensure uniqueness
            $counter = 1;
            while (Medicine::where('barcode', $barcode)->exists()) {
                $uniqueNum = $baseId + $counter;
                $suffix = str_pad((string) $uniqueNum, 9, '0', STR_PAD_LEFT);
                $barcode = '200' . substr($suffix, -9);
                $counter++;
            }

            return $barcode;
        });
    }

    /**
     * Validate whether a barcode is available for a medicine.
     */
    public static function isBarcodeAvailable(string $barcode, ?int $excludeMedicineId = null): bool
    {
        return !Medicine::where('barcode', $barcode)
            ->when($excludeMedicineId, fn($q) => $q->where('id', '!=', $excludeMedicineId))
            ->exists();
    }

    /**
     * Generate an SVG Code 128 (subset B) visual representation.
     * Pure PHP implementation requiring no external libraries or internet APIs.
     */
    public static function generateCode128Svg(string $text, int $barHeight = 45, int $barWidth = 2): string
    {
        // Code 128 B encoding patterns
        $patterns = [
            '212222', '222122', '222221', '121223', '121322', '131222', '122213', '122312', '132212', '221213',
            '221312', '231212', '112232', '122132', '122231', '113222', '123122', '123221', '223211', '221132',
            '221231', '213212', '223112', '312131', '311222', '321122', '321221', '312212', '322112', '322211',
            '212123', '212321', '232121', '111323', '131123', '131321', '112313', '132113', '132311', '211313',
            '231113', '231311', '112133', '112331', '132131', '113123', '113321', '133121', '313121', '211331',
            '231131', '213113', '213311', '213131', '311123', '311321', '331121', '312113', '312311', '332111',
            '314111', '221411', '431111', '111224', '111422', '121124', '121421', '141122', '141221', '112214',
            '112412', '122114', '122411', '142112', '142211', '241211', '221114', '413111', '241112', '134111',
            '111242', '121142', '121241', '114212', '124112', '124211', '411212', '421112', '421211', '212141',
            '214121', '412121', '111143', '111341', '131141', '114113', '114311', '411113', '411311', '113141',
            '114131', '311141', '411131', '211412', '211214', '211232', '2331112'
        ];

        // Start B = index 104
        $startB = 104;
        $checksum = $startB;
        $codes = [$startB];

        $len = strlen($text);
        for ($i = 0; $i < $len; $i++) {
            $charVal = ord($text[$i]) - 32;
            if ($charVal < 0 || $charVal > 95) {
                $charVal = 0;
            }
            $codes[] = $charVal;
            $checksum += $charVal * ($i + 1);
        }

        // Check digit
        $checkDigit = $checksum % 103;
        $codes[] = $checkDigit;
        // Stop code = 106
        $codes[] = 106;

        // Convert codes to bar pattern string
        $patternString = '';
        foreach ($codes as $c) {
            $patternString .= $patterns[$c] ?? '212222';
        }

        // Render bars
        $x = 10;
        $rects = [];
        $totalLen = strlen($patternString);
        for ($i = 0; $i < $totalLen; $i++) {
            $width = (int) $patternString[$i] * $barWidth;
            if ($i % 2 === 0) {
                // Bar (black)
                $rects[] = sprintf('<rect x="%d" y="5" width="%d" height="%d" fill="#111827"/>', $x, $width, $barHeight);
            }
            $x += $width;
        }

        $totalWidth = $x + 10;
        $totalHeight = $barHeight + 22;

        $svg = sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="%d" height="%d" viewBox="0 0 %d %d" style="display:inline-block; max-width:100%%; height:auto;">',
            $totalWidth,
            $totalHeight,
            $totalWidth,
            $totalHeight
        );
        $svg .= implode('', $rects);
        $svg .= sprintf(
            '<text x="%d" y="%d" text-anchor="middle" font-family="monospace, monospace" font-size="11" font-weight="600" fill="#1f2937" letter-spacing="2">%s</text>',
            $totalWidth / 2,
            $barHeight + 17,
            htmlspecialchars($text)
        );
        $svg .= '</svg>';

        return $svg;
    }
}
