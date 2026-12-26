<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Converts percentage difficulty weights into whole-number question counts
 * using the deterministic largest-remainder method.
 */
final class DifficultyDistributionService
{
    /**
     * @param array<string,float> $percentages e.g. ['easy'=>30,'medium'=>50,'hard'=>20]
     * @return array<string,int> exact counts, always summing to $total
     */
    public static function allocate(array $percentages, int $total): array
    {
        $keys = ['easy', 'medium', 'hard'];
        $sum = 0.0;
        foreach ($keys as $k) $sum += (float) ($percentages[$k] ?? 0);
        if ($total <= 0) return array_fill_keys($keys, 0);
        if ($sum <= 0) return ['easy' => 0, 'medium' => $total, 'hard' => 0];

        $raw = [];
        $floorSum = 0;
        foreach ($keys as $k) {
            $exact = $total * ((float) ($percentages[$k] ?? 0)) / $sum;
            $raw[$k] = ['exact' => $exact, 'floor' => (int) floor($exact), 'frac' => $exact - floor($exact)];
            $floorSum += $raw[$k]['floor'];
        }
        $remaining = $total - $floorSum;
        if ($remaining > 0) {
            usort($keys, fn($a, $b) => $raw[$b]['frac'] <=> $raw[$a]['frac'] ?: array_search($a, ['easy','medium','hard']) <=> array_search($b, ['easy','medium','hard']));
            for ($i = 0; $i < $remaining; $i++) $raw[$keys[$i % count($keys)]]['floor']++;
        }
        return [
            'easy'   => $raw['easy']['floor'],
            'medium' => $raw['medium']['floor'],
            'hard'   => $raw['hard']['floor'],
        ];
    }

    /** Validate that the percentages total 100 (allowing small float drift). */
    public static function validatePercentages(array $percentages): bool
    {
        $sum = (float) ($percentages['easy'] ?? 0) + (float) ($percentages['medium'] ?? 0) + (float) ($percentages['hard'] ?? 0);
        return abs($sum - 100.0) < 0.51;
    }
}
