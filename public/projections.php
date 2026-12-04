<?php

require __DIR__ . '/../src/auth.php';
require __DIR__ . '/../src/csrf.php';
require __DIR__ . '/../src/Database.php';
require __DIR__ . '/../src/portfolio-report.php';
require __DIR__ . '/../src/projections.php';
requireLogin();

header('Cache-Control: no-store, private');
$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'GET' && $method !== 'POST') {
    header('Allow: GET, POST');
    http_response_code(405);
    exit;
}

$userId = (int) $_SESSION['user_id'];
$pdo = getConnection();
$portfolios = array_column(listReportPortfolios($pdo, $userId), null, 'id');
$idOptions = ['options' => ['min_range' => 1, 'max_range' => 2147483647]];
$portfolioId = isset($_GET['portfolio_id'])
    ? filter_var($_GET['portfolio_id'], FILTER_VALIDATE_INT, $idOptions)
    : array_key_first($portfolios);
$projectionId = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT, $idOptions) : null;

if ($portfolioId === false || ($portfolioId !== null && !isset($portfolios[$portfolioId]))) {
    http_response_code(404);
    exit('Portfolio not found.');
}
if ($method === 'POST') {
    if (isset($_POST['csrf_token']) && !is_string($_POST['csrf_token'])) {
        http_response_code(403);
        exit('Invalid form token.');
    }
    verifyCsrf();
    if (!isset($_GET['portfolio_id'])) {
        http_response_code(400);
        exit('Choose a portfolio.');
    }
}

$projections = [];
if ($portfolioId !== null) {
    $stmt = $pdo->prepare('SELECT s.id, s.years, s.assumed_return, s.projected_with_fees, s.projected_low_cost
        FROM projections s JOIN portfolios p ON p.id = s.portfolio_id
        WHERE p.id = ? AND p.user_id = ? ORDER BY s.years, s.assumed_return, s.id');
    $stmt->execute([$portfolioId, $userId]);
    $projections = array_column($stmt->fetchAll(), null, 'id');
}
if ($projectionId !== null && ($projectionId === false || !isset($projections[$projectionId]))) {
    http_response_code(404);
    exit('Projection not found.');
}

$listUrl = '/projections.php' . ($portfolioId === null ? '' : '?portfolio_id=' . $portfolioId);
$editUrl = $projectionId === null ? $listUrl : $listUrl . '&id=' . $projectionId;
$editing = $projectionId !== null;
$projection = $editing ? $projections[$projectionId] : null;
$years = (string) ($projection['years'] ?? REPORT_YEARS);
$returnPercent = number_format(($projection['assumed_return'] ?? REPORT_GROSS_RETURN) * 100, 2, '.', '');
$errors = [];

if ($method === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'delete' && $editing) {
        $stmt = $pdo->prepare('DELETE s FROM projections s JOIN portfolios p ON p.id = s.portfolio_id
            WHERE s.id = ? AND p.id = ? AND p.user_id = ?');
        $stmt->execute([$projectionId, $portfolioId, $userId]);
        header('Location: ' . $listUrl, true, 303);
        exit;
    }
    if ($action !== 'save') {
        http_response_code(400);
        exit('Choose a valid projection action.');
    }

    $years = is_string($_POST['years'] ?? null) ? trim($_POST['years']) : '';
    $returnPercent = is_string($_POST['return_percent'] ?? null) ? trim($_POST['return_percent']) : '';
    if (!preg_match('/\A[0-9]{1,2}\z/', $years) || (int) $years < 1 || (int) $years > 50) {
        $errors[] = 'Enter a whole number of years from 1 to 50.';
    }
    if (!preg_match('/\A(?:[0-9]{1,2}(?:\.[0-9]{1,2})?|\.[0-9]{1,2})\z/', $returnPercent)
        || (float) $returnPercent > 15) {
        $errors[] = 'Enter an assumed return between 0% and 15%, with up to two decimal places.';
    }
    if (!$errors) {
        [$ownedPortfolio, $holdings] = loadPortfolioReport($pdo, $userId, $portfolioId);
        if (!$ownedPortfolio) {
            http_response_code(404);
            exit('Portfolio not found.');
        }
        if (!$holdings) {
            $errors[] = 'Add a holding to this portfolio before saving a projection.';
        } else {
            $assumedReturn = number_format((float) $returnPercent / 100, 4, '.', '');
            [$withFees, $lowCost] = calculateProjection($holdings, loadReportAlternatives($pdo), (int) $years, (float) $assumedReturn);
            if (max($withFees, $lowCost) > 999999999999.99) {
                $errors[] = 'The projected balance is too large to save. Try a shorter horizon or lower return.';
            }
        }
    }

    if (!$errors) {
        $values = [(int) $years, $assumedReturn, $withFees, $lowCost];
        try {
            if ($editing) {
                $stmt = $pdo->prepare('UPDATE projections s JOIN portfolios p ON p.id = s.portfolio_id
                    SET s.years = ?, s.assumed_return = ?, s.projected_with_fees = ?, s.projected_low_cost = ?
                    WHERE s.id = ? AND p.id = ? AND p.user_id = ?');
                $stmt->execute([...$values, $projectionId, $portfolioId, $userId]);
            } else {
                $stmt = $pdo->prepare('INSERT INTO projections
                    (years, assumed_return, projected_with_fees, projected_low_cost, portfolio_id)
                    SELECT ?, ?, ?, ?, p.id FROM portfolios p WHERE p.id = ? AND p.user_id = ?');
                $stmt->execute([...$values, $portfolioId, $userId]);
            }
            header('Location: ' . $listUrl, true, 303);
            exit;
        } catch (PDOException $error) {
            if ((int) ($error->errorInfo[1] ?? 0) !== 1062) {
                error_log('FeeXRay projection save failed (SQLSTATE ' . $error->getCode() . ').');
                http_response_code(500);
                exit('The projection could not be saved.');
            }
            $errors[] = 'This portfolio already has a projection with those assumptions.';
        }
    }
    http_response_code(422);
}

require __DIR__ . '/../views/portfolios/projections.php';
