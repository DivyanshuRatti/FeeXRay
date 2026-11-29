<?php
$money = static fn (float $value): string => '$' . number_format($value, 2);
$percent = static fn (float $value): string => number_format($value * 100, 2) . '%';
$esc = 'reportEscape';
$invested = $report['invested'];
$year30Fee = $report['fees'][REPORT_YEARS];
$scopeTitle = $portfolioId === null ? 'All portfolios' : reset($portfolios);
$colors = ['#6240bc', '#007f72', '#b65013', '#225fc1', '#a63d76', '#717a18', '#277e99', '#53627a'];
$slices = array_slice($report['allocation'], 0, count($colors) - 1);
if (count($report['allocation']) > count($slices)) {
    $remaining = array_slice($report['allocation'], count($slices));
    $slices[] = ['legend' => count($remaining) === 1 ? $remaining[0]['legend'] : 'Other holdings',
        'amount' => array_sum(array_column($remaining, 'amount'))];
}
$slicePaths = [];
$angle = -M_PI / 2;
foreach ($slices as $slice) {
    $sweep = 2 * M_PI * $slice['amount'] / $invested;
    $end = $angle + $sweep;
    $slicePaths[] = sprintf('M50 50 L%.8F %.8F A50 50 0 %d 1 %.8F %.8F Z',
        50 + 50 * cos($angle), 50 + 50 * sin($angle), $sweep > M_PI ? 1 : 0,
        50 + 50 * cos($end), 50 + 50 * sin($end));
    $angle = $end;
}

$tickSize = $year30Fee > 0 ? 10 ** floor(log10($year30Fee / 4)) : 0;
if ($tickSize > 0) {
    $tickSize *= ceil($year30Fee / (4 * $tickSize));
}
$plotMaximum = $tickSize * 4;
$plotPoints = [];
foreach ($report['fees'] as $year => $fee) {
    $x = 114 + 334 * $year / REPORT_YEARS;
    $y = $plotMaximum > 0 ? 157 - 136 * $fee / $plotMaximum : 157;
    $plotPoints[] = sprintf('%.2F,%.2F', $x, $y);
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>FeeXRay Portfolio Report</title>
    <link rel="stylesheet" href="assets/css/portfolio-report.css">
    <script src="assets/js/portfolio-report.js" defer></script>
</head>
<body>
    <nav class="report-actions" aria-label="Report actions">
        <a href="dashboard.php">Back to dashboard</a>
        <button id="print-report" type="button" hidden>Print / Save PDF</button>
        <noscript>Use your browser's Print command to save a PDF.</noscript>
    </nav>

    <main class="report">
        <header class="report-header">
            <div>
                <p class="eyebrow">Investment fees</p>
                <h1>Portfolio report</h1>
                <p class="report-scope"><?= $esc($scopeTitle) ?><?php if ($portfolioId === null): ?> · <?= count($portfolios) ?> <?= count($portfolios) === 1 ? 'portfolio' : 'portfolios' ?><?php endif; ?></p>
            </div>
            <img class="logo" src="assets/images/Logo.png" width="1536" height="1024" alt="FeeXRay">
        </header>

        <section aria-labelledby="summary-title">
            <h2 id="summary-title">Investment and MER summary</h2>
            <dl class="metrics">
                <div><dt>Total invested</dt><dd><?= $money($invested) ?></dd></div>
                <div><dt>Estimated annual MER fees</dt><dd><?= $money($report['annualFees']) ?></dd></div>
                <div><dt>Weighted MER</dt><dd><?= $invested > 0 ? $percent($report['weightedMer']) : '—' ?></dd></div>
            </dl>
            <p class="note">MER is the management expense ratio. Dollar amounts are shown in CAD, as on the dashboard.</p>
        </section>

        <?php if (!$holdings): ?>
            <p class="empty">Add a holding to see portfolio weights, long-term fees and lower-cost alternatives.</p>
        <?php else: ?>
            <div class="charts">
                <section class="chart" aria-labelledby="allocation-title">
                    <h2 id="allocation-title">Holding weights</h2>
                    <p class="note">Share of invested value</p>
                    <svg class="pie" viewBox="0 0 100 100" role="img" aria-label="Pie chart of holding weights. The weights are listed below.">
                        <?php if (count($slices) === 1): ?>
                            <circle cx="50" cy="50" r="50" fill="<?= $colors[0] ?>"/>
                        <?php else: ?>
                            <?php foreach ($slicePaths as $index => $path): ?>
                                <path d="<?= $path ?>" fill="<?= $colors[$index] ?>"/>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </svg>
                    <ul class="legend">
                        <?php foreach ($slices as $index => $slice): ?>
                            <li>
                                <svg width="10" height="10" aria-hidden="true"><circle cx="5" cy="5" r="5" fill="<?= $colors[$index] ?>"/></svg>
                                <span><?= $esc($slice['legend']) ?></span>
                                <strong><?= $percent($slice['amount'] / $invested) ?></strong>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>

                <section class="chart" aria-labelledby="fees-title">
                    <h2 id="fees-title">Cumulative MER fees over <?= REPORT_YEARS ?> years</h2>
                    <p class="projection-value"><?= $money($year30Fee) ?></p>
                    <p class="note">Estimated total fees by year <?= REPORT_YEARS ?></p>
                    <svg class="line-chart" viewBox="0 0 460 202" role="img" aria-label="Projected cumulative MER fees from year 0 to year <?= REPORT_YEARS ?>. At year <?= REPORT_YEARS ?> the total is <?= $money($year30Fee) ?>.">
                        <?php for ($tick = 0; $tick <= ($tickSize > 0 ? 4 : 0); $tick++): ?>
                            <?php $y = 157 - 34 * $tick; ?>
                            <path d="M114 <?= $y ?>H448" stroke="#d3dadf"/>
                            <text x="106" y="<?= $y + 4 ?>" text-anchor="end"><?= $money($tick * $tickSize) ?></text>
                        <?php endfor; ?>
                        <?php foreach ([0, 5, 10, 15, 20, 25, REPORT_YEARS] as $year): ?>
                            <text x="<?= sprintf('%.2F', 114 + 334 * $year / REPORT_YEARS) ?>" y="176" text-anchor="middle"><?= $year ?></text>
                        <?php endforeach; ?>
                        <text x="281" y="198" text-anchor="middle">Year</text>
                        <polyline points="<?= implode(' ', $plotPoints) ?>" fill="none" stroke="#6240bc" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <p class="note">Assumes a <?= $percent(REPORT_GROSS_RETURN) ?> annual return before fees, constant MERs and no deposits or withdrawals. Each year's fees are calculated from its opening balance.</p>
                </section>
            </div>

            <section aria-labelledby="options-title">
                <h2 id="options-title">Lower-cost funds to compare</h2>
                <?php if (!$report['alternatives']): ?>
                    <p class="note">The fund catalog has no lower-MER matches in the same asset class for these holdings. Custom holdings are excluded from comparisons because they have no catalog asset class.</p>
                <?php else: ?>
                    <p class="note">Each row compares a holding with the lowest-MER fund in its asset class in the FeeXRay catalog. Estimates assume the entire position switches and use the same projection assumptions. Funds can differ in strategy, exposure and risk. Savings exclude taxes and trading costs.</p>
                    <table>
                        <thead><tr><th scope="col">Current holding</th><th scope="col">Lower-MER option</th><th scope="col">First-year savings</th><th scope="col"><?= REPORT_YEARS ?>-year savings</th></tr></thead>
                        <tbody>
                            <?php foreach ($report['alternatives'] as $item): ?>
                                <?php $option = $item['option']; ?>
                                <tr>
                                    <th scope="row"><?= $esc($item['holding']) ?><small><?= $percent($item['mer']) ?> MER</small></th>
                                    <td><?= $esc($option['name'] . ' (' . $option['fund_code'] . ')') ?><small><?= $percent((float) $option['mer']) ?> MER as of <?= $esc($option['mer_as_of']) ?></small></td>
                                    <td class="number"><?= $money($item['annualSavings']) ?></td>
                                    <td class="number"><?= $money($item['projectedSavings']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </section>

            <section aria-labelledby="breakdown-title">
                <h2 id="breakdown-title">Holdings breakdown</h2>
                <table>
                    <thead><tr><th scope="col">Holding</th><th scope="col">Invested</th><th scope="col">Weight</th><th scope="col">Weighted MER</th><th scope="col">Annual fees</th></tr></thead>
                    <tbody>
                        <?php foreach ($report['allocation'] as $item): ?>
                            <tr>
                                <th scope="row"><?= $esc($item['label']) ?></th>
                                <td class="number"><?= $money($item['amount']) ?></td>
                                <td class="number"><?= $percent($item['amount'] / $invested) ?></td>
                                <td class="number"><?= $percent($item['annualFees'] / $item['amount']) ?></td>
                                <td class="number"><?= $money($item['annualFees']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>
        <?php endif; ?>
    </main>
</body>
</html>
