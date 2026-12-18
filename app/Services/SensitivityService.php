<?php

namespace App\Services;

class SensitivityService
{
    public function __construct(private SawService $saw, private RankingService $ranking) {}

    public function analyze(array $snapshot, string $target, int $change, bool $all = false, ?array $input = null): ?array
    {
        $weights = $snapshot['weights'] ?? [];
        if (count($weights) < 2 || empty($snapshot['rankings']) || min($weights) <= 0) {
            return null;
        }

        $criteria = array_column($snapshot['criteria'], null, 'code');
        $target = isset($weights[$target]) ? $target : array_key_first($weights);
        $change = max(-20, min(20, $change));
        $version = $snapshot['dataset_version']['version_code'];
        $result = null;
        $error = null;
        $next = null;
        // Use hundredths of a percent so the displayed inputs sum to exactly 100%.
        $units = array_map(fn ($weight) => (int) round($weight * 10000), $weights);
        $largest = array_search(max($units), $units, true);
        $units[$largest] += 10000 - array_sum($units);
        $percentages = array_map(fn ($value) => $value / 100, $units);

        if ($all && $input !== null) {
            $valid = count($input) === count($weights);
            foreach ($weights as $code => $weight) {
                $value = $input[$code] ?? null;
                if (! is_scalar($value) || ! preg_match('/^\d{1,3}(?:\.\d{1,2})?$/D', (string) $value) || $value > 100) {
                    $valid = false;
                    continue;
                }
                $units[$code] = (int) round($value * 100);
                $percentages[$code] = $units[$code] / 100;
            }
            if (! $valid || array_sum($units) !== 10000) {
                $error = 'Simulasi belum dijalankan. Isi semua bobot antara 0 dan 100 dengan maksimal dua desimal dan total 100%.';
            } else {
                $next = array_map(fn ($value) => $value / 10000, $units);
            }
        } elseif (! $all && $change !== 0) {
            $adjusted = $weights[$target] * (1 + $change / 100);
            if ($adjusted > 1) {
                $error = 'Bobot melebihi 100%. Pilih kenaikan yang lebih kecil.';
            } else {
                $next = [$target => $adjusted];
                $others = array_diff_key($weights, $next);
                $factor = (1 - $adjusted) / array_sum($others);
                foreach ($others as $key => $weight) {
                    $next[$key] = $weight * $factor;
                }
            }
        }

        if ($next !== null) {
            $products = array_map(fn ($row) => [
                'code' => $row['code'],
                'name' => $row['name'],
                'brand_name' => $row['brand_name'] ?? null,
                'numeric_order' => $row['numeric_order'],
                'scores' => $row['raw_scores'],
            ], $snapshot['rankings']);
            $scores = $this->saw->calculateArray($products, $criteria, $next);
            $rows = $this->ranking->rankAlternatives($scores, $criteria);
            $result = compact('next', 'rows');
        }

        return compact('version', 'criteria', 'weights', 'target', 'change', 'result', 'all', 'percentages', 'error');
    }
}
