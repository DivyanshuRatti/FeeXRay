<?php

function calculateProjection(array $holdings, array $cheapest, int $years, float $assumedReturn): array
{
    $withFees = 0.0;
    $lowCost = 0.0;

    foreach ($holdings as $holding) {
        $amount = (float) $holding['amount'];
        $mer = (float) $holding['mer'];
        $alternative = $cheapest[$holding['asset_class'] ?? ''] ?? null;
        $lowerMer = $alternative === null ? $mer : min($mer, (float) $alternative['mer']);

        // Apply the same opening-balance fee convention used by the portfolio report.
        $withFees += $amount * (1 + $assumedReturn - $mer) ** $years;
        $lowCost += $amount * (1 + $assumedReturn - $lowerMer) ** $years;
    }

    return [round($withFees, 2), round($lowCost, 2)];
}
