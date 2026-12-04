<?php

require __DIR__ . '/../src/Database.php';
require __DIR__ . '/../src/auth.php';
require __DIR__ . '/../src/csrf.php';
requireLogin();

$portfolioId = filter_var($_GET['portfolio_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$holdingId = isset($_GET['holding_id'])
    ? filter_var($_GET['holding_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
    : null;
if ($portfolioId === false || $holdingId === false) {
    http_response_code(404);
    exit('Holding or portfolio not found.');
}

$pdo = getConnection();
$userId = (int) $_SESSION['user_id'];
$stmt = $pdo->prepare('SELECT id, name FROM portfolios WHERE id = ? AND user_id = ?');
$stmt->execute([$portfolioId, $userId]);
$portfolio = $stmt->fetch();
if (!$portfolio) {
    http_response_code(404);
    exit('Portfolio not found.');
}

$errors = [];
$choice = '';
$customName = '';
$customMer = '';
$amount = '';
if ($holdingId !== null) {
    $stmt = $pdo->prepare('SELECT fund_id, custom_name, custom_mer, amount
        FROM holdings WHERE id = ? AND portfolio_id = ?');
    $stmt->execute([$holdingId, $portfolioId]);
    $holding = $stmt->fetch();
    if (!$holding) {
        http_response_code(404);
        exit('Holding not found.');
    }
    $choice = $holding['fund_id'] ?? 'custom';
    $customName = $holding['custom_name'] ?? '';
    $customMer = $holding['custom_mer'] === null ? '' : number_format($holding['custom_mer'] * 100, 2, '.', '');
    $amount = $holding['amount'];
}

$funds = $pdo->query('SELECT id, name, fund_code, provider, asset_class, mer FROM funds ORDER BY name')->fetchAll();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['csrf_token']) && !is_string($_POST['csrf_token'])) {
        http_response_code(403);
        exit('Invalid form token.');
    }
    verifyCsrf();

    $input = static fn (string $key): string => is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
    $choice = $input('fund_id');
    $customName = $input('custom_name');
    $customMer = $input('custom_mer');
    $amount = str_replace(',', '', $input('amount')); // Allow 10,000.

    if (!is_numeric($amount) || round((float) $amount, 2) <= 0) {
        $errors[] = 'Please enter an amount of at least $0.01.';
    } elseif ($amount > 9999999999.99) {
        $errors[] = 'Amount is too large.';
    }

    $fundId = null;
    if ($choice === 'custom') {
        if ($customName === '') {
            $errors[] = 'Please enter a fund name.';
        } elseif (strlen($customName) > 150) {
            $errors[] = 'Fund name must be 150 characters or less.';
        }
        if (!is_numeric($customMer) || $customMer < 0 || $customMer > 5) {
            $errors[] = 'Please enter an MER between 0 and 5 (for example 2.25).';
        }
    } else {
        $fundId = filter_var($choice, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($fundId === false || !in_array($fundId, array_column($funds, 'id'))) {
            $errors[] = 'Please choose a fund.';
        }
        if ($customName !== '' || $customMer !== '') {
            $errors[] = 'You picked a fund from the list, so leave Fund name and MER empty.';
        }
    }

    if (!$errors) {
        // Switching fund types clears fields that do not apply to the new selection.
        $values = $fundId === null ? [null, $customName, $customMer / 100, $amount] : [$fundId, null, null, $amount];
        if ($holdingId === null) {
            $stmt = $pdo->prepare('INSERT INTO holdings (fund_id, custom_name, custom_mer, amount, portfolio_id)
                SELECT ?, ?, ?, ?, p.id FROM portfolios p WHERE p.id = ? AND p.user_id = ?');
            $stmt->execute([...$values, $portfolioId, $userId]);
        } else {
            $stmt = $pdo->prepare('UPDATE holdings h JOIN portfolios p ON p.id = h.portfolio_id
                SET h.fund_id = ?, h.custom_name = ?, h.custom_mer = ?, h.amount = ?
                WHERE h.id = ? AND p.id = ? AND p.user_id = ?');
            $stmt->execute([...$values, $holdingId, $portfolioId, $userId]);
        }

        header('Location: /portfolio-view.php?id=' . $portfolioId, true, 303);
        exit;
    }
}
require __DIR__ . '/../views/holdings/add.php';
