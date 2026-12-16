<?php
// ============================================================
// CancerHallmarkRx v2 — analyze.php
// Core Precision Oncology Analysis Engine
// Data Sources:
//   Genes    : MSigDB Hallmark Gene Sets (Broad Institute)
//   Drugs    : FDA Oncology Approvals + NCI Drug Database
//   Hallmarks: Hanahan & Weinberg 2000, 2011; Hanahan 2022
// ============================================================

session_start();
require_once __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed. POST required.']);
    exit;
}

$input = trim($_POST['genes'] ?? '');
if (!$input) {
    echo json_encode(['error' => 'No gene symbols provided. Please input at least one gene symbol.']);
    exit;
}

// 1. Parse input genes (handles newlines, spaces, commas, tabs, semicolons)
$inputGenes = array_values(array_unique(array_filter(
    array_map(function($g) {
        return strtoupper(trim(preg_replace('/[^a-zA-Z0-9_\-]/', '', $g)));
    }, preg_split('/[\s,;|\n\r]+/', $input))
)));

if (empty($inputGenes)) {
    echo json_encode(['error' => 'Could not parse any valid gene symbols from your input.']);
    exit;
}

$db = getDB();

// 2. Load all hallmarks from DB
$hallmarksStmt = $db->query('SELECT * FROM hallmarks ORDER BY id ASC');
$hallmarks = $hallmarksStmt->fetchAll();

// 3. Match genes and drugs for each hallmark
$results = [];
$matched = [];
$unmatchedSet = array_flip($inputGenes);
$allDrugsCollected = [];

foreach ($hallmarks as $hm) {
    // Genes for this hallmark
    $stGenes = $db->prepare(
        'SELECT g.symbol, g.full_name, g.source FROM genes g
         JOIN gene_hallmark gh ON gh.gene_id = g.id
         WHERE gh.hallmark_id = ?
         ORDER BY g.symbol ASC'
    );
    $stGenes->execute([$hm['id']]);
    $hmGeneRecords = $stGenes->fetchAll();
    $hmGenes = array_column($hmGeneRecords, 'symbol');

    // Drugs for this hallmark
    $stDrugs = $db->prepare(
        'SELECT d.id, d.name, d.target, d.status, d.cancers, d.source
         FROM drugs d
         JOIN drug_hallmark dh ON dh.drug_id = d.id
         WHERE dh.hallmark_id = ?
         ORDER BY d.status ASC, d.name ASC'
    );
    $stDrugs->execute([$hm['id']]);
    $hmDrugs = $stDrugs->fetchAll();

    // Match input genes against hallmark genes
    $hits = array_values(array_intersect($hmGenes, $inputGenes));
    $score = count($hmGenes) > 0 ? count($hits) / count($hmGenes) : 0;
    $pct = round($score * 100, 1);

    foreach ($hits as $g) {
        $matched[$g] = true;
        unset($unmatchedSet[$g]);
    }

    foreach ($hmDrugs as $d) {
        if (!empty($hits)) {
            $allDrugsCollected[$d['name']] = $d;
        }
    }

    $results[] = [
        'id'          => $hm['hallmark_key'],
        'db_id'       => (int)$hm['id'],
        'name'        => $hm['name'],
        'short'       => $hm['short_name'],
        'icon'        => $hm['icon'],
        'color'       => $hm['color'] ?: '#2d7dff',
        'description' => $hm['description'],
        'year'        => (int)($hm['year_added'] ?? 2000),
        'source'      => $hm['source_ref'],
        'genes'       => $hmGenes,
        'drugs'       => $hmDrugs,
        'hits'        => $hits,
        'hit_count'   => count($hits),
        'total_genes' => count($hmGenes),
        'score'       => round($score, 4),
        'pct'         => $pct,
    ];
}

$matchedList   = array_values(array_keys($matched));
$unmatchedList = array_values(array_keys($unmatchedSet));

// 4. Summary metrics
$activeHallmarks = array_filter($results, fn($r) => count($r['hits']) > 0);
$totalApproved   = 0;
$totalTrial      = 0;

foreach ($allDrugsCollected as $d) {
    if ($d['status'] === 'approved') {
        $totalApproved++;
    } else {
        $totalTrial++;
    }
}

// Predict likely cancer profiles based on driver constellations
$cancerPrediction = 'Custom Genomic Profile';
$inputGeneStr = implode(' ', $inputGenes);
if (preg_match('/\b(BRCA1|BRCA2|ERBB2)\b/', $inputGeneStr) && preg_match('/\b(TP53|PIK3CA|PTEN)\b/', $inputGeneStr)) {
    $cancerPrediction = 'Breast / Ovarian (HRD / HER2 Associated)';
} elseif (preg_match('/\b(EGFR|ALK|ROS1|MET|KRAS)\b/', $inputGeneStr) && preg_match('/\b(TP53|CDKN2A)\b/', $inputGeneStr)) {
    $cancerPrediction = 'Non-Small Cell Lung Cancer (NSCLC)';
} elseif (preg_match('/\b(APC|KRAS|BRAF|MLH1|MSH2|SMAD4)\b/', $inputGeneStr)) {
    $cancerPrediction = 'Colorectal Carcinoma (CRC / MSI-H Pathway)';
} elseif (preg_match('/\b(KRAS|SMAD4|CDKN2A)\b/', $inputGeneStr)) {
    $cancerPrediction = 'Pancreatic Ductal Adenocarcinoma (PDAC)';
} elseif (preg_match('/\b(BRAF|NRAS|KIT)\b/', $inputGeneStr) && preg_match('/\b(CDKN2A|PTEN)\b/', $inputGeneStr)) {
    $cancerPrediction = 'Cutaneous Melanoma (MAPK Active)';
}

// 5. Handle Save Request (if user is logged in)
$savedId = null;
if (isset($_POST['save']) && $_POST['save'] === '1' && isset($_SESSION['user_id'])) {
    $cancerType = trim($_POST['cancer_type'] ?? $cancerPrediction);
    $aiReportText = trim($_POST['ai_report'] ?? '');
    
    $stSave = $db->prepare(
        'INSERT INTO analyses (user_id, genes_input, hallmarks_hit, drugs_found, cancer_type, ai_report)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stSave->execute([
        $_SESSION['user_id'],
        implode(', ', $inputGenes),
        count($activeHallmarks),
        count($allDrugsCollected),
        $cancerType,
        $aiReportText
    ]);
    $savedId = $db->lastInsertId();
}

echo json_encode([
    'success'           => true,
    'inputGenes'        => $inputGenes,
    'matched'           => $matchedList,
    'unmatched'         => $unmatchedList,
    'hallmarks'         => $results,
    'activeCount'       => count($activeHallmarks),
    'totalHallmarks'    => count($results),
    'totalDrugs'        => count($allDrugsCollected),
    'totalApproved'     => $totalApproved,
    'totalTrial'        => $totalTrial,
    'predictedCancer'   => $cancerPrediction,
    'savedId'           => $savedId,
    'timestamp'         => date('Y-m-d H:i:s')
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
