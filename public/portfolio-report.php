<?php

require __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/portfolio-report.php';
requireLogin('login.php');

$userId = (int) $_SESSION['user_id'];
session_write_close();

header('Cache-Control: no-store, private');
header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; img-src 'self'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'");

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    exit('Use the dashboard to open a portfolio report.');
}

$scope = $_GET['portfolio'] ?? 'all';
$portfolioId = null;
if ($scope !== 'all') {
    $portfolioId = is_string($scope) && preg_match('/\A[1-9][0-9]{0,9}\z/', $scope)
        ? filter_var($scope, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]])
        : false;
    if ($portfolioId === false) {
        http_response_code(400);
        exit('Choose a valid portfolio from the dashboard.');
    }
}

try {
    $pdo = getConnection();
    [$portfolios, $holdings] = loadPortfolioReport($pdo, $userId, $portfolioId);
    if ($portfolioId !== null && !$portfolios) {
        http_response_code(404);
        exit('Portfolio not found.');
    }
    $report = summarizePortfolioReport($holdings, $holdings ? loadReportAlternatives($pdo) : []);
} catch (PDOException $error) {
    error_log('FeeXRay portfolio report database error (SQLSTATE ' . $error->getCode() . ').');
    http_response_code(500);
    exit('The portfolio report is temporarily unavailable.');
}

require __DIR__ . '/../views/portfolio-report.php';
