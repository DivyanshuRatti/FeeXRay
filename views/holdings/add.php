<?php
$editing = $holdingId !== null;
$pageTitle = $editing ? 'Edit holding' : 'Add a holding';
require __DIR__ . '/../portfolios/header.php';
$portfolioId = (int) $portfolio['id'];
$formAction = '/holding-add.php?portfolio_id=' . $portfolioId;
if ($editing) {
    $formAction .= '&holding_id=' . $holdingId;
}
?>

<main id="main" class="portfolio-main portfolio-main-narrow">
    <a class="portfolio-back" href="/portfolio-view.php?id=<?= $portfolioId ?>">Back to portfolio</a>
    <div class="portfolio-heading">
        <h1><?= $pageTitle ?></h1>
    </div>

    <section class="portfolio-panel glass" aria-label="Holding details">
        <div class="holding-destination">
            <span><?= $editing ? 'Portfolio' : 'Adding to' ?></span>
            <strong><?= htmlspecialchars($portfolio['name']) ?></strong>
        </div>

        <?php if (!empty($errors)): ?>
            <ul class="portfolio-errors" role="alert">
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form class="portfolio-form" id="holding-form" method="POST"
            action="<?= htmlspecialchars($formAction) ?>" data-portfolio-id="<?= $portfolioId ?>">
            <?php csrfField(); ?>

            <div id="fund-picker" class="holding-picker" hidden>
                <label for="fund-search">Search funds
                    <input type="search" id="fund-search" placeholder="Fund name or ticker" autocomplete="off">
                </label>
                <div class="holding-picker-filters">
                    <label for="fund-provider">Provider
                        <select id="fund-provider"><option value="">All providers</option></select>
                    </label>
                    <label for="fund-category">Asset class
                        <select id="fund-category"><option value="">All asset classes</option></select>
                    </label>
                    <label for="fund-sort">Sort by
                        <select id="fund-sort">
                            <option value="name">Name (A–Z)</option>
                            <option value="mer-asc">MER (low to high)</option>
                            <option value="mer-desc">MER (high to low)</option>
                        </select>
                    </label>
                </div>
                <p id="fund-result-count" class="holding-picker-status" role="status"></p>
            </div>

            <label for="fund_id">
                Fund
                <select id="fund_id" name="fund_id" required>
                    <option value="">Choose a fund</option>
                    <?php foreach ($funds as $fund): ?>
                        <option value="<?= (int) $fund['id'] ?>"
                            data-fund-name="<?= htmlspecialchars($fund['name']) ?>"
                            data-code="<?= htmlspecialchars($fund['fund_code']) ?>"
                            data-provider="<?= htmlspecialchars($fund['provider']) ?>"
                            data-category="<?= htmlspecialchars($fund['asset_class'] ?? '') ?>"
                            data-mer="<?= htmlspecialchars((string) $fund['mer']) ?>"
                            <?= (string) $choice === (string) $fund['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($fund['fund_code']) ?> · <?= htmlspecialchars($fund['name']) ?> · <?= number_format($fund['mer'] * 100, 2) ?>% MER
                        </option>
                    <?php endforeach; ?>
                    <option value="custom" <?= $choice === 'custom' ? 'selected' : '' ?>>My fund isn’t listed</option>
                </select>
            </label>

            <div id="custom-fields" class="holding-custom-fields" <?= $choice === 'custom' ? '' : 'hidden' ?>>
                <label for="custom_name">
                    Fund name
                    <input type="text" id="custom_name" name="custom_name" value="<?= htmlspecialchars($customName) ?>">
                </label>
                <label for="custom_mer">
                    MER (%)
                    <input type="text" id="custom_mer" name="custom_mer" inputmode="decimal" placeholder="2.25"
                        value="<?= htmlspecialchars($customMer ?? '') ?>">
                </label>
            </div>

            <label for="amount">
                Amount invested
                <span class="holding-amount">
                    <span aria-hidden="true">$</span>
                    <input type="text" id="amount" name="amount" inputmode="decimal" placeholder="10,000.00"
                        value="<?= htmlspecialchars($amount) ?>" aria-label="Amount invested in dollars" required>
                </span>
            </label>

            <div class="portfolio-form-actions">
                <button class="button" type="submit"><?= $editing ? 'Save changes' : 'Add holding' ?></button>
                <a class="portfolio-link" href="/portfolio-view.php?id=<?= $portfolioId ?>">Cancel</a>
            </div>
        </form>
    </section>
</main>

<script src="assets/js/holdings.js" defer></script>
</body>
</html>
