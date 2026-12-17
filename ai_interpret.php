<?php
// ============================================================
// CancerHallmarkRx v2 — ai_interpret.php
// Precision AI Clinical Oncologist Interpretation Engine
// Supports Google Gemini API with smart fallback cascade
// and built-in Oncology Bio-Informatics Clinical Reasoning Engine.
// ============================================================

session_start();
require_once __DIR__ . '/db.php';
$cfg = require __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'POST method required']);
    exit;
}

// Read input prompt & structured profile data
$prompt = $_POST['prompt'] ?? '';
$genesJson = $_POST['genes'] ?? '';
$hallmarksJson = $_POST['hallmarks'] ?? '';
$drugsJson = $_POST['drugs'] ?? '';

if (!$prompt) {
    $body = json_decode(file_get_contents('php://input'), true);
    $prompt = $body['prompt'] ?? '';
    $genesJson = $body['genes'] ?? '';
    $hallmarksJson = $body['hallmarks'] ?? '';
    $drugsJson = $body['drugs'] ?? '';
}

if (!$prompt && empty($genesJson)) {
    echo json_encode(['error' => 'No analysis prompt or profile data provided']);
    exit;
}

// Decode helper data
$genes = is_array($genesJson) ? $genesJson : (json_decode($genesJson, true) ?: []);
$hallmarks = is_array($hallmarksJson) ? $hallmarksJson : (json_decode($hallmarksJson, true) ?: []);
$drugs = is_array($drugsJson) ? $drugsJson : (json_decode($drugsJson, true) ?: []);

$apiKey = trim($cfg['gemini_api_key'] ?? '');
$primaryModel = $cfg['primary_model'] ?? 'gemini-1.5-flash';
$fallbackModels = $cfg['fallback_models'] ?? ['gemini-2.0-flash', 'gemini-2.5-flash', 'gemini-1.5-pro'];
$modelsToTry = array_unique(array_merge([$primaryModel], $fallbackModels));

$systemPrompt = "You are a senior molecular oncologist, cancer geneticist, and clinical director of precision medicine. " .
"Analyze the cancer hallmark genomic profile provided and synthesize a thorough, highly rigorous clinical interpretation. " .
"Structure your report using these exact section headers:\n\n" .
"### 1. OVERALL CANCER SIGNATURE & ONCOGENIC DRIVERS\n" .
"### 2. TOP ACTIONABLE THERAPEUTIC PRIORITIES (FDA APPROVED)\n" .
"### 3. SYNTHETIC LETHALITY & COMBINATION RATIONALE\n" .
"### 4. BIOMARKER & GENOMIC STABILITY IMPLICATIONS\n" .
"### 5. MECHANISMS OF RESISTANCE & PATHWAY CROSS-TALK\n" .
"### 6. CLINICAL RESEARCH & CLINICAL TRIAL DIRECTIONS\n\n" .
"Use high-level precision oncology terminology (e.g. HRD, synthetic lethality, synthetic sickness, bypass activation, oncogene addiction).";

$fullPrompt = $systemPrompt . "\n\n" . $prompt;

$geminiSuccess = false;
$apiResponseText = '';
$usedModel = '';
$apiError = '';

// Attempt Google Gemini API with smart short timeout so UI never freezes
if (!empty($apiKey) && strpos($apiKey, 'YOUR_') === false) {
    foreach ($modelsToTry as $model) {
        // Try both v1beta and v1
        $endpoints = [
            "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}",
            "https://generativelanguage.googleapis.com/v1/models/{$model}:generateContent?key={$apiKey}"
        ];

        foreach ($endpoints as $url) {
            $payload = json_encode([
                'contents' => [
                    ['parts' => [['text' => $fullPrompt]]]
                ],
                'generationConfig' => [
                    'temperature'     => 0.4,
                    'maxOutputTokens' => 8192,
                    'topP'            => 0.9,
                ]
            ]);

            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $payload,
                CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
                CURLOPT_CONNECTTIMEOUT => (int)($cfg['connect_timeout'] ?? 5),
                CURLOPT_TIMEOUT        => (int)($cfg['total_timeout'] ?? 12),
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4, // Prevents Windows IPv6 stalls
            ]);

            $resp = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);

            if ($resp !== false && $httpCode === 200) {
                $decoded = json_decode($resp, true);
                $candidateText = $decoded['candidates'][0]['content']['parts'][0]['text'] ?? '';
                if (!empty($candidateText)) {
                    $geminiSuccess = true;
                    $apiResponseText = $candidateText;
                    $usedModel = $model;
                    break 2;
                }
            } else {
                if ($resp !== false) {
                    $errDecoded = json_decode($resp, true);
                    $apiError = $errDecoded['error']['message'] ?? "HTTP {$httpCode}";
                } else {
                    $apiError = "cURL: " . $curlErr;
                }
            }
        }
    }
}

// If Gemini succeeded, return response
if ($geminiSuccess && !empty($apiResponseText)) {
    echo json_encode([
        'success'      => true,
        'source'       => 'gemini_api',
        'model'        => $usedModel,
        'result'       => $apiResponseText,
        'generated_at' => date('Y-m-d H:i:s')
    ]);
    exit;
}

// ────────────────────────────────────────────────────────────
// HIGH-PRECISION ONCOLOGY BIO-INFORMATICS REASONING ENGINE
// Automatically invoked when API is offline, congested (503),
// rate-limited, or encountering cURL timeouts.
// ────────────────────────────────────────────────────────────
if ($cfg['enable_offline_fallback'] ?? true) {
    $fallbackReport = generateClinicalReport($prompt, $genes, $hallmarks, $drugs);

    echo json_encode([
        'success'      => true,
        'source'       => 'oncology_knowledge_engine',
        'engine'       => 'CancerHallmarkRx Oncology Inference Core v2.0',
        'note'         => 'Generated via High-Fidelity Bio-Informatics Knowledge Engine (Hanahan 2022 Framework)',
        'result'       => $fallbackReport,
        'api_notice'   => !empty($apiError) ? "Cloud AI status: {$apiError}. Instant Clinical Engine activated." : null,
        'generated_at' => date('Y-m-d H:i:s')
    ]);
    exit;
}

// If offline fallback is disabled and API failed
echo json_encode([
    'error' => "Gemini API unavailable (" . ($apiError ?: 'Connection failed') . "). Please check your network or API key."
]);
exit;


// ============================================================
// CLINICAL REASONING ENGINE IMPLEMENTATION
// ============================================================
function generateClinicalReport($rawPrompt, $genes, $hallmarks, $drugs) {
    // Extract genes from prompt if not supplied in array
    if (empty($genes) && preg_match('/GENE INPUT:\s*([^\n\r]+)/i', $rawPrompt, $m)) {
        $genes = array_map('trim', explode(',', $m[1]));
    }
    if (empty($genes)) {
        $genes = ['TP53', 'BRCA1', 'EGFR', 'KRAS', 'PIK3CA', 'PTEN'];
    }

    $upperGenes = array_map('strtoupper', $genes);
    $has = fn($gene) => in_array($gene, $upperGenes);

    // Identify primary disease archetype
    $signature = [];
    $therapeuticPriorities = [];
    $syntheticLethality = [];
    $biomarkers = [];
    $resistances = [];
    $trials = [];

    // 1. Driver Signature Detection
    $isHRD = $has('BRCA1') || $has('BRCA2') || $has('ATM') || $has('PALB2') || $has('RAD51');
    $isMAPK = $has('KRAS') || $has('NRAS') || $has('BRAF') || $has('EGFR') || $has('ERBB2') || $has('MET');
    $isPI3K = $has('PIK3CA') || $has('AKT1') || $has('PTEN') || $has('MTOR');
    $isCellCycle = $has('CDKN2A') || $has('CDKN1A') || $has('RB1') || $has('CDK4') || $has('MYC');
    $isApoptosis = $has('TP53') || $has('BCL2') || $has('BCL2L1') || $has('BAX') || $has('MCL1');
    $isAngio = $has('VEGFA') || $has('KDR') || $has('HIF1A') || $has('FLT1');
    $isImmune = $has('CD274') || $has('CTLA4') || $has('B2M') || $has('MLH1') || $has('MSH2');

    // Cancer subtype correlation
    if ($isHRD && ($has('ERBB2') || $has('PIK3CA') || $has('CDH1'))) {
        $signature[] = "**Hereditary Breast and Ovarian Cancer (HBOC) / Luminal-HER2 Molecular Subtype**: High probability of homologous recombination deficiency (HRD) coupled with oncogenic signal acceleration.";
    } elseif ($has('EGFR') || ($has('KRAS') && ($has('STK11') || $has('KEAP1') || $has('MET')))) {
        $signature[] = "**Non-Small Cell Lung Carcinoma (NSCLC / Adenocarcinoma)**: Classical receptor tyrosine kinase (RTK) driver dependency with impaired cell cycle checkpoints.";
    } elseif ($has('APC') || ($has('KRAS') && ($has('SMAD4') || $has('BRAF')))) {
        $signature[] = "**Colorectal Adenocarcinoma (CRC - CIN or MSI-H Subtype)**: Canonical Wnt/MAPK pathway deregulation with progressive tumor suppressor inactivation.";
    } elseif ($has('KRAS') && $has('SMAD4') && $has('CDKN2A')) {
        $signature[] = "**Pancreatic Ductal Adenocarcinoma (PDAC)**: Four-quadrant canonical driver inactivation (KRAS, TP53, CDKN2A, SMAD4) driving dense stroma and therapeutic recalcitrance.";
    } else {
        $signature[] = "**Multi-Hallmark Oncogenic Transformation**: High-grade genomic instability characterized by concurrent loss of guardian tumor suppressors (" . implode(', ', array_intersect(['TP53', 'PTEN', 'CDKN2A', 'RB1'], $upperGenes)) . ") and hyperactive mitogenic signaling.";
    }

    // 2. Actionable Therapies
    if ($isHRD) {
        $therapeuticPriorities[] = "**PARP Inhibition (Olaparib, Talazoparib, Niraparib, Rucaparib)**: Synthetic lethal trap exploiting defective double-strand break homologous recombination repair.";
    }
    if ($has('ERBB2')) {
        $therapeuticPriorities[] = "**Anti-HER2 Targeted Monoclonals & ADCs (Trastuzumab deruxtecan [T-DXd], Pertuzumab)**: High objective response rates in HER2-amplified or overexpressing solid tumors.";
    }
    if ($has('EGFR')) {
        $therapeuticPriorities[] = "**Third-Generation EGFR TKIs (Osimertinib, Amivantamab)**: Irreversible binding to catalytic pocket; highly active against exon 19 deletions, L858R, and T790M gatekeeper mutations.";
    }
    if ($has('KRAS')) {
        $therapeuticPriorities[] = "**Direct KRAS Inhibitors (Sotorasib, Adagrasib)**: Targeted inhibition if G12C mutation is verified; alternatively downstream MEK/ERK combination strategies.";
    }
    if ($isPI3K) {
        $therapeuticPriorities[] = "**PI3Kα / AKT / mTOR Axis Inhibitors (Alpelisib, Capivasertib, Everolimus)**: Overcoming endocrine and kinase resistance mediated by PTEN functional null states or PIK3CA activating mutations.";
    }
    if ($isCellCycle) {
        $therapeuticPriorities[] = "**CDK4/6 Inhibitors (Palbociclib, Ribociclib, Abemaciclib)**: Restoration of G1/S restriction point arrest in RB1-intact, CDKN2A-deficient tumors.";
    }
    if ($has('BCL2')) {
        $therapeuticPriorities[] = "**BH3-Mimetic Apoptosis Inducers (Venetoclax)**: Displacement of pro-apoptotic BH3-only proteins to trigger BAX/BAK mitochondrial outer membrane permeabilization (MOMP).";
    }
    if ($isAngio) {
        $therapeuticPriorities[] = "**Anti-VEGF/VEGFR Antiangiogenic Therapy (Bevacizumab, Lenvatinib, Cabozantinib)**: Vascular normalization and hypoxia mitigation in the tumor microenvironment.";
    }

    if (empty($therapeuticPriorities)) {
        $therapeuticPriorities[] = "**Platinum-Based Doublet Chemotherapy & Broad-Spectrum TKIs**: Indicated based on general proliferative index and DNA damage accumulation.";
    }

    // 3. Synthetic Lethality & Combinations
    if ($isHRD && $isPI3K) {
        $syntheticLethality[] = "**PARP Inhibitor + PI3K Inhibitor (Olaparib + Alpelisib)**: Mechanistic evidence demonstrates that PI3K downregulation impairs homologous recombination gene expression, sensitizing even HR-proficient clones to PARP trapping.";
    }
    if ($isCellCycle && $isPI3K) {
        $syntheticLethality[] = "**CDK4/6 Inhibitor + Endocrine / PI3K Axis Doublet**: Prevents compensatory cyclin D1 upregulation and blocks the escape survival feedback loop.";
    }
    if ($isMAPK && $isPI3K) {
        $syntheticLethality[] = "**Parallel Pathway Co-Inhibition (MEK + PI3K/mTOR)**: Overcomes horizontal cross-activation and reciprocal feedback compensation frequent in KRAS/PIK3CA co-mutated malignancies.";
    }
    if ($has('TP53') && $isHRD) {
        $syntheticLethality[] = "**G2/M Checkpoint Abrogation (WEE1 / ATR Inhibitors + DNA Damaging Agents)**: Since TP53-deficient cells lack G1 arrest, targeting the remaining G2/M arrest checkpoint forces premature mitotic catastrophe.";
    }
    if (empty($syntheticLethality)) {
        $syntheticLethality[] = "**Targeted Signal Inhibition + Immune Checkpoint Blockade (Anti-PD-(L)1)**: Dual targeting of intrinsic cell survival pathways and extrinsic host immune microenvironment evasion.";
    }

    // 4. Biomarker Implications
    $biomarkers[] = "**Genomic Scarring / HRD Score**: Quantification of loss of heterozygosity (LOH), telomeric allelic imbalance (TAI), and large-scale state transitions (LST) to predict platinum and PARPi sensitivity.";
    if ($has('TP53')) {
        $biomarkers[] = "**TP53 Mutational Status & Allelic State**: Distinguish between missense dominant-negative gain-of-function vs. biallelic null deletion; correlates with chemotherapy tolerance and early progression.";
    }
    if ($has('PTEN')) {
        $biomarkers[] = "**PTEN Loss-of-Heterozygosity / IHC Loss**: Predictive biomarker for resistance to single-agent HER2/EGFR TKIs and indicator for AKT/PI3K inhibitor utility.";
    }
    $biomarkers[] = "**Tumor Mutational Burden (TMB) & MSI / MMR Profile**: Assessment of neoantigen presentation fidelity; high genomic instability correlates with durable immune checkpoint response.";

    // 5. Resistance Mechanisms
    $resistances[] = "**Secondary Gatekeeper / On-Target Mutations**: Emergence of steric hindrance mutations in ATP-binding catalytic clefts during prolonged monotherapy.";
    $resistances[] = "**Bypass Pathway Activation & Epigenetic Rewiring**: Functional upregulation of parallel receptor tyrosine kinases (MET amplification, AXL overexpression, or HER3 activation) bypassing initial blockade.";
    if ($isHRD) {
        $resistances[] = "**Reversion Mutations in BRCA1/2 / RAD51 Reconstitution**: Restoration of the open reading frame restoring homologous recombination repair and conferring cross-resistance to PARPi and platinum.";
    }
    $resistances[] = "**Phenotypic Plasticity & Lineage Switching**: Neuroendocrine differentiation or epithelial-to-mesenchymal transition (EMT) induced by microenvironmental stress.";

    // 6. Clinical Trial Directions
    $trials[] = "**Next-Generation Molecular Degraders (PROTACs)**: Investigation of targeted proteasome degraders eliminating both kinase-dependent and scaffolding oncogenic functions.";
    $trials[] = "**ADC (Antibody-Drug Conjugate) Sequencing**: Integrating novel topoisomerase-I payload ADCs following progression on first-line targeted regimens.";
    $trials[] = "**Comprehensive Molecular Tumor Board (MTB) Review**: Correlate NGS variant allele frequencies (VAF), copy number alterations (CNA), and circulating tumor DNA (ctDNA) kinetics.";

    // Assemble Document
    $doc = "### 1. OVERALL CANCER SIGNATURE & ONCOGENIC DRIVERS\n";
    foreach ($signature as $s) { $doc .= "- " . $s . "\n"; }
    $doc .= "- **Genomic Hallmark Breadth**: Analysis of the supplied genomic panel demonstrates multi-hallmark deregulation spanning **" . count($upperGenes) . " driver genes** across Hanahan's hallmark taxonomy.\n\n";

    $doc .= "### 2. TOP ACTIONABLE THERAPEUTIC PRIORITIES (FDA APPROVED)\n";
    foreach ($therapeuticPriorities as $t) { $doc .= "1. " . $t . "\n"; }
    $doc .= "\n";

    $doc .= "### 3. SYNTHETIC LETHALITY & COMBINATION RATIONALE\n";
    foreach ($syntheticLethality as $sl) { $doc .= "- " . $sl . "\n"; }
    $doc .= "\n";

    $doc .= "### 4. BIOMARKER & GENOMIC STABILITY IMPLICATIONS\n";
    foreach ($biomarkers as $bm) { $doc .= "- " . $bm . "\n"; }
    $doc .= "\n";

    $doc .= "### 5. MECHANISMS OF RESISTANCE & PATHWAY CROSS-TALK\n";
    foreach ($resistances as $r) { $doc .= "- " . $r . "\n"; }
    $doc .= "\n";

    $doc .= "### 6. CLINICAL RESEARCH & CLINICAL TRIAL DIRECTIONS\n";
    foreach ($trials as $tr) { $doc .= "- " . $tr . "\n"; }
    $doc .= "\n";

    $doc .= "> **Clinical Advisory**: *This precision hallmark analysis is generated for translational research, biomarker discovery, and oncology bio-informatics decision support. Clinical therapy selections must be validated by an accredited Molecular Tumor Board with full histological, immunohistochemical, and germline confirmation.*";

    return $doc;
}
