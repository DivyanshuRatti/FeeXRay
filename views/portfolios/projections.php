<?php
$pageTitle = 'Saved projections';
require __DIR__ . '/header.php';
?>

<main id="main" class="portfolio-main">
    <a class="portfolio-back" href="/dashboard.php">Back to dashboard</a>
    <div class="portfolio-heading">
        <h1>Saved projections</h1>
        <p>Compare projected balances using current fees and lower-cost alternatives. Each estimate uses the holdings and fees at the time you save it.</p>
    </div>

    <?php if (!$portfolios): ?>
        <section class="portfolio-panel glass portfolio-empty" aria-label="No portfolios">
            <p>Create a portfolio before saving a projection.</p>
            <a class="portfolio-link" href="/portfolio-add.php">Add portfolio</a>
        </section>
    <?php else: ?>
        <section class="portfolio-panel glass portfolio-main-narrow" aria-labelledby="projection-form-title">
            <form class="portfolio-form" method="get" action="/projections.php">
                <label for="projection-portfolio">Portfolio
                    <select id="projection-portfolio" name="portfolio_id">
                        <?php foreach ($portfolios as $id => $portfolio): ?>
                            <option value="<?= (int) $id ?>" <?= (int) $id === $portfolioId ? 'selected' : '' ?>>
                                <?= reportEscape($portfolio['name'] . ' (' . $portfolio['account_type'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <div class="portfolio-form-actions">
                    <button class="portfolio-secondary" type="submit">View projections</button>
                    <a class="portfolio-link" href="/portfolio-view.php?id=<?= $portfolioId ?>">View portfolio</a>
                </div>
            </form>

            <h2 class="projection-form-title" id="projection-form-title"><?= $editing ? 'Edit projection' : 'New projection' ?></h2>
            <?php if ($errors): ?>
                <ul class="portfolio-errors" role="alert">
                    <?php foreach ($errors as $error): ?>
                        <li><?= reportEscape($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <form class="portfolio-form" method="post" action="<?= reportEscape($editUrl) ?>">
                <?php csrfField(); ?>
                <input type="hidden" name="action" value="save">
                <label for="projection-years">Years
                    <input type="number" id="projection-years" name="years" min="1" max="50" step="1"
                        value="<?= reportEscape($years) ?>" required>
                </label>
                <label for="projection-return">Assumed annual return before fees (%)
                    <input type="number" id="projection-return" name="return_percent" min="0" max="15" step="0.01"
                        value="<?= reportEscape($returnPercent) ?>" required>
                </label>
                <div class="portfolio-form-actions">
                    <button class="button" type="submit"><?= $editing ? 'Save changes' : 'Save projection' ?></button>
                    <?php if ($editing): ?>
                        <a class="portfolio-link" href="<?= reportEscape($listUrl) ?>">Cancel edit</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <section class="portfolio-panel glass projection-list" aria-labelledby="projection-list-title">
            <div class="portfolio-section-heading">
                <h2 id="projection-list-title">Saved for <?= reportEscape($portfolios[$portfolioId]['name']) ?></h2>
            </div>
            <?php if (!$projections): ?>
                <p class="portfolio-empty-holdings">No projections saved for this portfolio yet.</p>
            <?php else: ?>
                <div class="portfolio-table-wrap" tabindex="0" role="region" aria-label="Saved projections table">
                    <table class="portfolio-table">
                        <thead>
                            <tr>
                                <th scope="col">Years</th>
                                <th scope="col">Annual return</th>
                                <th scope="col">With current fees</th>
                                <th scope="col">With lower fees</th>
                                <th scope="col">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($projections as $id => $saved): ?>
                                <?php $savedUrl = reportEscape($listUrl . '&id=' . (int) $id); ?>
                                <tr>
                                    <th scope="row"><?= (int) $saved['years'] ?></th>
                                    <td><?= number_format($saved['assumed_return'] * 100, 2) ?>%</td>
                                    <td>$<?= number_format($saved['projected_with_fees'], 2) ?></td>
                                    <td>$<?= number_format($saved['projected_low_cost'], 2) ?></td>
                                    <td>
                                        <div class="portfolio-form-actions">
                                            <a class="portfolio-secondary" href="<?= $savedUrl ?>">Edit</a>
                                            <form method="post" action="<?= $savedUrl ?>" onsubmit="return confirm('Delete this projection?');">
                                                <?php csrfField(); ?>
                                                <button class="portfolio-delete" type="submit" name="action" value="delete">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</main>
</body>
</html>
