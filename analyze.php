<?php
// ============================================================
// CancerHallmarkRx — analyze.php (Clinical Precision Engine)
// Advanced Genomic Analysis & Over-Representation Statistics
//
// Key Methodologies:
//   1. Clinical Variant & VCF / NGS Diagnostic Parsing
//   2. Over-Representation Analysis (ORA): Right-tailed Hypergeometric Test
//   3. Multiple Testing Correction: Benjamini-Hochberg FDR (q-value)
//   4. Tumor Aggressiveness Index (TAI) - exploratory heuristic
//   5. Mechanistic Companion Therapeutics Matching (FDA/NCCN)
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

$rawInput = trim($_POST['genes'] ?? '');
if (!$rawInput) {
    echo json_encode(['error' => 'No genomic inputs provided. Please provide gene symbols or NGS variant calls.']);
    exit;
}

// ─────────────────────────────────────────────────────────────
// 1. ADVANCED CLINICAL VARIANT & NGS / VCF PARSER
// ─────────────────────────────────────────────────────────────
function parseGenomicInput($input) {
    // First, split into chunks by newlines, semicolons, or commas (unless inside parentheses)
    // To be clean, split by newlines, semicolons, or commas
    $chunks = preg_split('/[\r\n;]+/', $input);
    $genes = [];
    $variants = []; // [ 'GENE' => ['V600E', ...] ]

    foreach ($chunks as $chunk) {
        $chunk = trim($chunk);
        if (!$chunk || str_starts_with($chunk, '##')) continue; // VCF metadata header

        // Check if header row
        if (preg_match('/^(#?CHROM|GENE\b|SAMPLE\b)/i', $chunk)) continue;

        // VCF line: CHROM POS ID REF ALT QUAL FILTER INFO...
        if (str_starts_with($chunk, '#CHROM') || preg_match('/^(chr[0-9xy]+|[0-9xy]+)\s+\d+/i', $chunk)) {
            $cols = preg_split('/\s+/', $chunk);
            // Search INFO or ID column for gene symbol
            if (isset($cols[7]) && preg_match('/(?:GENE|ANN|CSQ|SYMBOL)=([A-Z0-9_\-]+)/i', $cols[7], $m)) {
                $g = strtoupper($m[1]);
                $genes[] = $g;
                if (preg_match('/(?:VAR|HGVSP|PROTEIN)=([A-Z0-9_\.\>\*]+)/i', $cols[7], $vm)) {
                    $variants[$g][] = $vm[1];
                }
                continue;
            }
            if (isset($cols[2]) && preg_match('/^[A-Z0-9_\-]+$/i', $cols[2]) && !str_starts_with($cols[2], 'rs')) {
                $genes[] = strtoupper($cols[2]);
                continue;
            }
        }

        // Within this chunk, split by comma if not handled yet
        $items = preg_split('/[,]+/', $chunk);
        foreach ($items as $item) {
            $item = trim($item);
            if (!$item) continue;

            // Protein variant format: "BRAF V600E", "KRAS:p.G12C", "EGFR_L858R", "PIK3CA(E545K)"
            if (preg_match('/^([A-Z0-9_\-]+)[\s_:\t\(\)]+(?:p\.)?([A-Z][0-9]+[A-Z\*fs]+)\)?$/i', $item, $vm)) {
                $g = strtoupper($vm[1]);
                $v = strtoupper($vm[2]);
                $genes[] = $g;
                $variants[$g][] = $v;
                continue;
            }

            // Standard whitespace tokens
            $tokens = preg_split('/[\s|\t]+/', $item);
            foreach ($tokens as $tok) {
                $clean = strtoupper(trim(preg_replace('/[^a-zA-Z0-9_\-]/', '', $tok)));
                if ($clean && strlen($clean) >= 2 && strlen($clean) <= 15) {
                    $genes[] = $clean;
                }
            }
        }
    }

    $uniqueGenes = array_values(array_unique(array_filter($genes)));
    return [$uniqueGenes, $variants];
}

list($inputGenes, $detectedVariants) = parseGenomicInput($rawInput);

if (empty($inputGenes)) {
    echo json_encode(['error' => 'No valid cancer gene symbols recognized in the input.']);
    exit;
}

$db = getDB();

// ─────────────────────────────────────────────────────────────
// 2. STATISTICAL OVER-REPRESENTATION CALCULATION FUNCTIONS
// ─────────────────────────────────────────────────────────────
// Ramanujan's high-precision factorial approximation ln(n!)
function logFactorial($n) {
    if ($n <= 1) return 0.0;
    if ($n <= 20) {
        $res = 0.0;
        for ($i = 2; $i <= $n; $i++) $res += log($i);
        return $res;
    }
    // Ramanujan's approximation with Stirling asymptotic correction
    return $n * log($n) - $n + (1/6) * log($n * (1 + 4 * $n * (1 + 2 * $n))) + 0.5 * log(M_PI);
}

// Log-Combination ln(n choose k)
function logCombination($n, $k) {
    if ($k < 0 || $k > $n) return -INF;
    if ($k == 0 || $k == $n) return 0.0;
    return logFactorial($n) - logFactorial($k) - logFactorial($n - $k);
}

// Right-tailed Hypergeometric Test: P(X >= k)
function calculateHypergeometricPValue($k, $K, $n, $N = 3000) {
    if ($k <= 0) return 1.0;
    $p = 0.0;
    $max_i = min($n, $K);
    $logTotal = logCombination($N, $n);

    for ($i = $k; $i <= $max_i; $i++) {
        $logP = logCombination($K, $i) + logCombination($N - $K, $n - $i) - $logTotal;
        $p += exp($logP);
    }
    return min(1.0, max(0.0, $p));
}

// Format p-value for scientific display
function formatPValue($p) {
    if ($p < 0.0001) {
        return sprintf('%.2e', $p);
    }
    return sprintf('%.4f', $p);
}

// ─────────────────────────────────────────────────────────────
// 3. RETRIEVE HALLMARKS & MATCH GENOMICS
// ─────────────────────────────────────────────────────────────
$hallmarks = $db->query('SELECT * FROM hallmarks ORDER BY id ASC')->fetchAll();

$results = [];
$matched = [];
$unmatchedSet = array_flip($inputGenes);
$allDrugsCollected = [];

// Background universe = every distinct gene in the curated database (not a hard-coded number)
$universeSymbols = array_map('strtoupper', $db->query('SELECT DISTINCT symbol FROM genes')->fetchAll(PDO::FETCH_COLUMN));
$N_universe = count($universeSymbols);
// n = input genes that exist inside the universe (unknown genes cannot be tested)
$n_input = count(array_intersect(array_map('strtoupper', $inputGenes), $universeSymbols));

foreach ($hallmarks as $hm) {
    // Genes mapped to this hallmark
    $stGenes = $db->prepare(
        'SELECT g.symbol, g.full_name, g.source 
         FROM genes g
         JOIN gene_hallmark gh ON gh.gene_id = g.id
         WHERE gh.hallmark_id = ?
         ORDER BY g.symbol ASC'
    );
    $stGenes->execute([$hm['id']]);
    $hmGeneRecords = $stGenes->fetchAll();
    $hmGenes = array_column($hmGeneRecords, 'symbol');

    // Drugs mapped to this hallmark
    $stDrugs = $db->prepare(
        'SELECT d.id, d.name, d.target, d.status, d.cancers, d.source
         FROM drugs d
         JOIN drug_hallmark dh ON dh.drug_id = d.id
         WHERE dh.hallmark_id = ?
         ORDER BY d.status ASC, d.name ASC'
    );
    $stDrugs->execute([$hm['id']]);
    $hmDrugs = $stDrugs->fetchAll();

    // Flag drugs whose listed target names an input gene. If the drug is variant-specific
    // (e.g. 'KRAS G12C', 'BRAF V600E'), the same variant must also be detected in the input.
    foreach ($hmDrugs as $di => $dr) {
        $tokens = preg_split('/[^A-Z0-9]+/', strtoupper($dr['target'] ?? ''), -1, PREG_SPLIT_NO_EMPTY);
        $variantTokens = array_values(array_filter($tokens, function ($t) { return preg_match('/^[A-Z][0-9]{1,4}[A-Z]$/', $t); }));
        $geneMatch = false;
        $variantOk = false;
        foreach ($tokens as $tk) {
            if (strlen($tk) < 3 || in_array($tk, $variantTokens, true)) continue;
            foreach ($inputGenes as $ig) {
                $igU = strtoupper($ig);
                if ($igU === $tk || (strlen($tk) >= 4 && strpos($igU, $tk) === 0)) {
                    $geneMatch = true;
                    $have = isset($detectedVariants[$igU]) ? $detectedVariants[$igU] : [];
                    if (count(array_intersect($variantTokens, $have)) > 0) $variantOk = true;
                    break 2;
                }
            }
        }
        $needsVariant = count($variantTokens) > 0;
        $hmDrugs[$di]['gene_match']       = $geneMatch;
        $hmDrugs[$di]['variant_specific'] = $needsVariant;
        $hmDrugs[$di]['target_match']     = $geneMatch && (!$needsVariant || $variantOk);
    }

    // Compute matches
    $hits = array_values(array_intersect($hmGenes, $inputGenes));
    $k = count($hits);
    $K = count($hmGenes);

    $rawScore = $K > 0 ? $k / $K : 0;
    $pct = round($rawScore * 100, 1);

    // Compute statistical significance p-value
    $pValue = calculateHypergeometricPValue($k, $K, $n_input, $N_universe);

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
        'hit_count'   => $k,
        'total_genes' => $K,
        'score'       => round($rawScore, 4),
        'pct'         => $pct,
        'p_value'     => $pValue,
        'p_display'   => formatPValue($pValue),
        'q_value'     => 1.0, // calculated below
        'sig_badge'   => 'ns',
    ];
}

// ─────────────────────────────────────────────────────────────
// 4. BENJAMINI-HOCHBERG FDR CORRECTION
// ─────────────────────────────────────────────────────────────
$m = count($results);
// Sort copy by p_value ascending to calculate BH rank
$indices = array_keys($results);
usort($indices, function($a, $b) use ($results) {
    return $results[$a]['p_value'] <=> $results[$b]['p_value'];
});

$minQ = 1.0;
for ($r = $m - 1; $r >= 0; $r--) {
    $idx = $indices[$r];
    $rank = $r + 1;
    $q = ($results[$idx]['p_value'] * $m) / $rank;
    $minQ = min($minQ, $q);
    $qVal = min(1.0, max(0.0, $minQ)); // keep full precision so tiny q-values do not display as 0
    $results[$idx]['q_value'] = $qVal;
    $results[$idx]['q_display'] = formatPValue($qVal);

    $p = $qVal; // significance badges use the FDR-adjusted q-value
    if ($p < 0.001) {
        $results[$idx]['sig_badge'] = '***';
        $results[$idx]['sig_label'] = 'Enriched (FDR q < 0.001)';
        $results[$idx]['sig_class'] = 'sig-extreme';
    } elseif ($p < 0.01) {
        $results[$idx]['sig_badge'] = '**';
        $results[$idx]['sig_label'] = 'Enriched (FDR q < 0.01)';
        $results[$idx]['sig_class'] = 'sig-high';
    } elseif ($p < 0.05) {
        $results[$idx]['sig_badge'] = '*';
        $results[$idx]['sig_label'] = 'Enriched (FDR q < 0.05)';
        $results[$idx]['sig_class'] = 'sig-mod';
    } else {
        $results[$idx]['sig_badge'] = 'ns';
        $results[$idx]['sig_label'] = 'Not Significant';
        $results[$idx]['sig_class'] = 'sig-none';
    }
}

$matchedList   = array_values(array_keys($matched));
$unmatchedList = array_values(array_keys($unmatchedSet));
$activeHallmarks = array_filter($results, fn($r) => count($r['hits']) > 0);

// ─────────────────────────────────────────────────────────────
// 5. TUMOR AGGRESSIVENESS INDEX (TAI) - exploratory heuristic
// ─────────────────────────────────────────────────────────────
// Author-chosen heuristic weights (NOT fitted to TCGA or any cohort; not clinically validated):
// - Proliferation (Hallmark 1): 1.2
// - Growth Suppressor Evasion (Hallmark 2): 1.0
// - Invasion & Metastasis (Hallmark 6): 1.5
// - Immune Evasion (Hallmark 8): 1.3
// - Genome Instability (Hallmark 9): 1.4
// - Metabolic Shift (Hallmark 7): 1.1
$hallmarkScoreMap = [];
foreach ($results as $res) {
    $hallmarkScoreMap[$res['db_id']] = $res['pct'];
}

$prolifScore = $hallmarkScoreMap[1] ?? 0;
$evadeScore  = $hallmarkScoreMap[2] ?? 0;
$invasScore  = $hallmarkScoreMap[6] ?? 0;
$immScore    = $hallmarkScoreMap[8] ?? 0;
$giScore     = $hallmarkScoreMap[9] ?? 0;
$metScore    = $hallmarkScoreMap[7] ?? 0;

$rawTai = ($prolifScore * 1.2) + ($evadeScore * 1.0) + ($invasScore * 1.5) + ($immScore * 1.3) + ($giScore * 1.4) + ($metScore * 1.1);
$maxPossible = 750; // normalization scalar
$taiScore = round(min(100, max(5, ($rawTai / $maxPossible) * 100)), 1);

if ($taiScore >= 60) {
    $prognosticTier = 'High TAI (multi-hallmark co-activation)';
    $prognosticColor = 'var(--rose)';
    $prognosticSummary = 'Co-activation of genome instability, proliferation and invasion-related hallmarks in the input gene set. Exploratory index only; not a validated prognostic score.';
} elseif ($taiScore >= 30) {
    $prognosticTier = 'Intermediate TAI (driver-dominant profile)';
    $prognosticColor = 'var(--amber)';
    $prognosticSummary = 'Profile with distinct oncogenic pathway activity and candidate targeted therapies to explore. Exploratory index only; not a treatment recommendation.';
} else {
    $prognosticTier = 'Low TAI (limited hallmark co-activation)';
    $prognosticColor = 'var(--emerald)';
    $prognosticSummary = 'Limited co-activation of the weighted hallmarks in the input gene set. Exploratory index only; not a clinical risk assessment.';
}

// ─────────────────────────────────────────────────────────────
// 6. CLINICAL COHORT & ARCHETYPE PREDICTION
// ─────────────────────────────────────────────────────────────
$cancerPrediction = 'Custom Genomic Profile';
// Rule-based heuristic: count how many signature genes of each archetype appear in the input.
// The archetype with the most matches wins; fewer than 3 matches -> 'Custom Genomic Profile'.
$archetypeSignatures = [
    'Breast / Ovarian (HRD / PARP-Sensitive Archetype)' => ['BRCA1','BRCA2','PALB2','RAD51C','RAD51','ATM','ATR','CHEK1','CHEK2','CDK12','ERBB2','PIK3CA','AKT1','CDH1'],
    'Non-Small Cell Lung Cancer (NSCLC Driver-Positive)' => ['EGFR','ALK','ROS1','MET','RET','KRAS','STK11','KEAP1'],
    'Colorectal Carcinoma (CRC / MSI-H / MAPK Pathway)' => ['APC','MLH1','MSH2','MSH6','PMS2','SMAD4','TGFBR2','KRAS','BRAF','CTNNB1'],
    'Pancreatic Ductal Adenocarcinoma (PDAC Aggressive)' => ['KRAS','SMAD4','CDKN2A','TP53','ARID1A','TGFBR2','BRCA2','TGFB1'],
    'Cutaneous Melanoma (MAPK Active / Immunogenic)' => ['BRAF','NRAS','KIT','MITF','CDKN2A','PTEN','NF1','TERT','CTLA4','PDCD1','RAC1'],
    'Diffuse Glioma / Glioblastoma (IDH-Associated)' => ['IDH1','IDH2','ATRX','TP53','EGFR','PTEN','CDKN2A','NF1','PDGFRA'],
    'Prostate Adenocarcinoma (Androgen / Lineage Active)' => ['AR','FOXA1','PTEN','TP53','RB1','BRCA2','SPOP'],
];
$upperInput = array_map('strtoupper', $inputGenes);
$bestScore = 0;
foreach ($archetypeSignatures as $archLabel => $sigGenes) {
    $archScore = count(array_intersect($sigGenes, $upperInput));
    if ($archScore > $bestScore) {
        $bestScore = $archScore;
        $cancerPrediction = $archLabel;
    }
}
if ($bestScore < 3) {
    $cancerPrediction = 'Custom Genomic Profile';
}

// Separate approved vs trial drugs
$totalApproved = 0;
$totalTrial = 0;
foreach ($allDrugsCollected as $d) {
    if ($d['status'] === 'approved') {
        $totalApproved++;
    } else {
        $totalTrial++;
    }
}

// ─────────────────────────────────────────────────────────────
// 7. SAVE TO PATIENT HISTORY (IF LOGGED IN)
// ─────────────────────────────────────────────────────────────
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

// ─────────────────────────────────────────────────────────────
// 8. COMPOSE SCIENTIFIC JSON RESPONSE
// ─────────────────────────────────────────────────────────────
echo json_encode([
    'success'           => true,
    'inputGenes'        => $inputGenes,
    'detectedVariants'  => $detectedVariants,
    'matched'           => $matchedList,
    'unmatched'         => $unmatchedList,
    'hallmarks'         => $results,
    'activeCount'       => count($activeHallmarks),
    'totalHallmarks'    => count($results),
    'totalDrugs'        => count($allDrugsCollected),
    'totalApproved'     => $totalApproved,
    'totalTrial'        => $totalTrial,
    'predictedCancer'   => $cancerPrediction,
    'tai'               => [
        'score'           => $taiScore,
        'tier'            => $prognosticTier,
        'color'           => $prognosticColor,
        'summary'         => $prognosticSummary,
    ],
    'methodology'       => [
        'enrichment_model'=> 'Right-Tailed Hypergeometric Distribution P(X >= k)',
        'fdr_correction'  => 'Benjamini-Hochberg (1995) False Discovery Rate',
        'background_size' => $N_universe,
        'universe_definition' => 'Distinct genes in the curated CancerHallmarkRx database',
        'tai_note'        => 'TAI is an exploratory weighted average of six hallmark scores with author-chosen weights; it is not calibrated on TCGA data or clinically validated.',
        'citations'       => [
            'Hanahan D. Hallmarks of cancer: new dimensions. Cancer Discov. 2022;12(1):31-46.',
            'Liberzon A, et al. The Molecular Signatures Database (MSigDB) hallmark gene set collection. Cell Syst. 2015;1(6):417-425.',
            'Benjamini Y, Hochberg Y. Controlling the false discovery rate. J R Stat Soc B. 1995;57(1):289-300.'
        ]
    ],
    'savedId'           => $savedId,
    'timestamp'         => date('Y-m-d H:i:s')
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
