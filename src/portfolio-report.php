<?php

const REPORT_YEARS = 30;
const REPORT_GROSS_RETURN = 0.05;

function listReportPortfolios(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare('SELECT id, name, account_type FROM portfolios WHERE user_id = ? ORDER BY name, id');
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function loadPortfolioReport(PDO $pdo, int $userId, ?int $portfolioId): array
{
    // The left join keeps an owned portfolio visible even when it has no holdings.
    $sql = 'SELECT p.id AS portfolio_id, p.name AS portfolio_name, p.account_type,
                   h.id AS holding_id, h.amount, h.fund_id,
                   COALESCE(f.name, h.custom_name) AS holding_name,
                   COALESCE(f.mer, h.custom_mer) AS mer, f.fund_code, f.asset_class
            FROM portfolios p
            LEFT JOIN holdings h ON h.portfolio_id = p.id
            LEFT JOIN funds f ON f.id = h.fund_id
            WHERE p.user_id = ?';
    $params = [$userId];
    if ($portfolioId !== null) {
        $sql .= ' AND p.id = ?';
        $params[] = $portfolioId;
    }

    $stmt = $pdo->prepare($sql . ' ORDER BY p.id, h.id');
    $stmt->execute($params);

    $portfolios = [];
    $holdings = [];
    foreach ($stmt as $row) {
        $portfolios[$row['portfolio_id']] = $row['portfolio_name'] . ' (' . $row['account_type'] . ')';
        if ($row['holding_id'] !== null) {
            $holdings[] = $row;
        }
    }
    return [$portfolios, $holdings];
}

function loadReportAlternatives(PDO $pdo): array
{
    $cheapest = [];
    $funds = $pdo->query('SELECT name, fund_code, asset_class, mer, mer_as_of FROM funds
                         WHERE asset_class IS NOT NULL ORDER BY mer, id');
    foreach ($funds as $fund) {
        $cheapest[$fund['asset_class']] ??= $fund;
    }
    return $cheapest;
}

function reportFeeSeries(float $balance, float $mer): array
{
    $fees = [0.0];
    for ($year = 1; $year <= REPORT_YEARS; $year++) {
        $annualFee = $balance * $mer;
        $balance = $balance * (1 + REPORT_GROSS_RETURN) - $annualFee;
        $fees[] = $fees[$year - 1] + $annualFee;
    }
    return $fees;
}

function summarizePortfolioReport(array $holdings, array $cheapest): array
{
    $invested = 0.0;
    $annualFees = 0.0;
    $fees = array_fill(0, REPORT_YEARS + 1, 0.0);
    $allocation = [];
    $alternatives = [];

    foreach ($holdings as $holding) {
        $amount = (float) $holding['amount'];
        $mer = (float) $holding['mer'];
        $name = $holding['holding_name'];
        $key = $holding['fund_id'] === null ? 'custom:' . trim($name) : 'fund:' . $holding['fund_id'];
        $label = $holding['fund_code'] === null ? $name : $name . ' (' . $holding['fund_code'] . ')';
        $annual = $amount * $mer;
        $invested += $amount;
        $annualFees += $annual;
        $allocation[$key] ??= ['label' => $label, 'legend' => $holding['fund_code'] ?? $name,
            'amount' => 0.0, 'annualFees' => 0.0];
        $allocation[$key]['amount'] += $amount;
        $allocation[$key]['annualFees'] += $annual;

        $series = reportFeeSeries($amount, $mer);
        foreach ($series as $year => $fee) {
            $fees[$year] += $fee;
        }

        $category = $holding['asset_class'];
        $option = $category === null ? null : ($cheapest[$category] ?? null);
        if ($option !== null && (float) $option['mer'] < $mer) {
            $optionMer = (float) $option['mer'];
            $optionSeries = reportFeeSeries($amount, $optionMer);
            $alternatives[$key] ??= [
                'holding' => $label, 'mer' => $mer, 'option' => $option,
                'annualSavings' => 0.0, 'projectedSavings' => 0.0,
            ];
            $alternatives[$key]['annualSavings'] += $amount * ($mer - $optionMer);
            $alternatives[$key]['projectedSavings'] += $series[REPORT_YEARS] - $optionSeries[REPORT_YEARS];
        }
    }

    usort($allocation, static fn ($a, $b) => $b['amount'] <=> $a['amount'] ?: strcasecmp($a['label'], $b['label']));
    usort($alternatives, static fn ($a, $b) => $b['projectedSavings'] <=> $a['projectedSavings']);

    return [
        'invested' => $invested, 'annualFees' => $annualFees,
        'weightedMer' => $invested > 0 ? $annualFees / $invested : 0.0,
        'fees' => $fees, 'allocation' => $allocation, 'alternatives' => $alternatives,
    ];
}

function reportEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
