<?php
// ============================================================
// CancerHallmarkRx v2 — Database Connection Manager
// Data Sources:
//   Genes    : MSigDB Hallmark Gene Sets (Broad Institute)
//   Drugs    : FDA Oncology Drug Approvals + NCI Drug Database
//   Hallmarks: Hanahan & Weinberg 2000, 2011; Hanahan 2022
// ============================================================

// Report unexpected errors as JSON, so the browser never receives an HTML error page
set_exception_handler(function (Throwable $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
});

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        $cfg = require __DIR__ . '/config.php';
        $dbCfg = $cfg['db'] ?? [
            'host'    => '',
            'name'    => 'cancerhallmarkrx',
            'user'    => 'root',
            'pass'    => '',
            'charset' => 'utf8mb4'
        ];

        $dsn = "mysql:host={$dbCfg['host']};dbname={$dbCfg['name']};charset={$dbCfg['charset']}";
        try {
            $pdo = new PDO($dsn, $dbCfg['user'], $dbCfg['pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            header('Content-Type: application/json');
            http_response_code(500);
            echo json_encode([
                'error' => 'Database connection failed: ' . $e->getMessage(),
                'hint'  => 'Ensure XAMPP MySQL is running and cancerhallmarkrx database is imported using setup.sql'
            ]);
            exit;
        }
    }
    return $pdo;
}
