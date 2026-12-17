<?php
// ============================================================
// CancerHallmarkRx v2 — index.php
// Precision Oncology Hallmark Profiler & FDA Drug Mapper
// Data Sources:
//   Genes    : Curated gene-hallmark map (MSigDB-informed)
//   Drugs    : FDA Oncology Approvals + NCI Drug Database
//   Hallmarks: Hanahan & Weinberg 2000, 2011; Hanahan 2022
// ============================================================

session_start();
$loggedIn = isset($_SESSION['user_id']);
$username = $loggedIn ? $_SESSION['username'] : '';

$preloadGenes = '';
if (isset($_GET['load'])) {
    $preloadGenes = htmlspecialchars($_GET['load']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CancerHallmarkRx — Precision Oncogenomics & Clinical Drug Mapper</title>
  <!-- Chart.js 4 -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
  <!-- Custom Modern Bio-Informatics Stylesheet -->
  <link rel="stylesheet" href="styles.css">
</head>
<body>

<!-- ── APP HEADER ── -->
<header class="app-header">
  <a href="index.php" class="brand-wrapper">
    <div class="brand-icon-box">🧬</div>
    <div class="brand-text-col">
      <div class="brand-title">
        CancerHallmark<span class="rx-badge">Rx</span>
      </div>
      <div class="brand-subtitle">
        Precision Oncogenomics · FDA Drug Mapper · AI Clinical Engine
      </div>
    </div>
  </a>

  <div class="header-actions">
    <button type="button" class="theme-toggle-btn" id="themeToggleBtn" onclick="toggleTheme()" title="Switch Light / Dark Theme">
  <span id="themeToggleIcon">🌙</span>
  <span id="themeToggleText">Dark Mode</span>
  </button>
    <div class="status-indicator">
      <span class="pulse-dot"></span>
      <span>14 Hallmarks (Hanahan 2022) · Curated DB + FDA/NCI</span>
    </div>

    <?php if ($loggedIn): ?>
      <div class="user-profile-btn">
        <span>👤</span>
        <span><?= htmlspecialchars($username) ?></span>
      </div>
      <a href="history.php" class="header-badge">📋 History</a>
      <a href="contact.php" class="header-badge">📬 Feedback</a>
      <a href="logout.php" class="header-badge" style="color:var(--rose)">Sign Out</a>
    <?php else: ?>
      <a href="login.php" class="header-badge">Sign In</a>
      <a href="register.php" class="header-badge" style="background:rgba(0, 240, 255, 0.1);border-color:rgba(0, 240, 255, 0.3);color:var(--cyan)">● Register</a>
    <?php endif; ?>
  </div>
</header>

<!-- ── MAIN WORKSPACE ── -->
<div class="app-container">

  <!-- ── SIDEBAR CONTROLS ── -->
  <aside class="control-sidebar">
    
    <!-- Gene Input Panel -->
    <div class="sidebar-card">
      <div class="card-header-row">
        <div class="card-title-sm">
          <span>🔬</span> Genomic Alterations
        </div>
        <span class="gene-count-badge" id="geneCountBadge">0 genes</span>
      </div>

      <div class="gene-textarea-wrap">
        <textarea 
          id="geneInput" 
          class="gene-textarea" 
          placeholder="Enter HUGO gene symbols, clinical variants (e.g. KRAS G12C, EGFR L858R, TP53 R175H, BRCA1, ATM), or paste VCF/CSV text..."
          oninput="updateGeneCount()"
        ><?= $preloadGenes ?></textarea>
      </div>

      <!-- File Upload / Dropzone for .VCF / .CSV NGS Reports -->
      <input type="file" id="vcfFileInput" accept=".vcf,.txt,.csv,.tsv" style="display:none;" onchange="handleFileUpload(event)">
      <div class="file-upload-dropzone" id="fileDropzone" onclick="document.getElementById('vcfFileInput').click()" title="Click to upload or drag &amp; drop .vcf / .csv / .txt NGS report">
        <span>📁</span> Upload / Drop .VCF or .CSV NGS Report
      </div>
      <div id="fileUploadStatus" style="display:none;font-size:11px;color:var(--emerald);margin:-6px 0 10px 4px;font-family:var(--font-mono);"></div>

      <!-- Quick Preset Cancer Panels -->
      <div class="preset-group-title">Standard Oncology Panels &amp; Variants</div>
      <div class="preset-chip-grid">
        <button type="button" class="preset-btn" onclick="loadExample('lung')">
          <span>🫁</span> NSCLC (KRAS G12C)
        </button>
        <button type="button" class="preset-btn" onclick="loadExample('breast')">
          <span>🌸</span> Breast (HER2/HRD)
        </button>
        <button type="button" class="preset-btn" onclick="loadExample('colon')">
          <span>🩺</span> Colorectal (CRC MSI-H)
        </button>
        <button type="button" class="preset-btn" onclick="loadExample('melanoma')">
          <span>☀️</span> Melanoma (V600E)
        </button>
        <button type="button" class="preset-btn" onclick="loadExample('ovarian')">
          <span>🧬</span> Ovarian HRD Panel
        </button>
        <button type="button" class="preset-btn" onclick="loadExample('vcf_sample')">
          <span>📄</span> Mini VCF NGS Panel
        </button>
      </div>

      <div class="btn-row">
        <button class="btn-primary-glow" id="analyzeBtn" onclick="analyze()">
          <span>⚡</span> Profile Hallmarks
        </button>
        <button class="btn-secondary-ghost" onclick="clearAll()" title="Clear inputs">
          <span>🧹</span> Clear
        </button>
      </div>

      <!-- Save Panel (Logged In) -->
      <?php if ($loggedIn): ?>
      <div id="savePanel" style="display:none;margin-top:16px;padding-top:14px;border-top:1px solid var(--border-subtle)">
        <div class="card-title-sm" style="margin-bottom:8px;font-size:11px;">
          <span>💾</span> Save to Patient / Study History
        </div>
        <div style="display:flex;gap:8px;">
          <select id="cancerTypeSelect" style="flex:1;background:var(--bg-deep);border:1px solid var(--border-subtle);border-radius:var(--radius-xs);color:var(--text-title);padding:8px 10px;font-size:12px;outline:none;">
            <option>Auto-Detected</option>
            <option>Breast Cancer</option>
            <option>Non-Small Cell Lung Cancer</option>
            <option>Colorectal Adenocarcinoma</option>
            <option>Pancreatic Ductal Adenocarcinoma</option>
            <option>Prostate / Ovarian Carcinoma</option>
            <option>Cutaneous Melanoma</option>
            <option>Glioblastoma Multiforme</option>
            <option>Acute Myeloid Leukemia</option>
            <option>Custom Tumor Cohort</option>
          </select>
          <button class="btn-secondary-ghost" style="padding:8px 12px;font-size:12px;" onclick="saveAnalysis()">
            Save
          </button>
        </div>
        <div id="saveMsg" style="font-size:11px;margin-top:6px;color:var(--emerald);display:none;">
          ✓ Analysis saved to history!
        </div>
      </div>
      <?php endif; ?>
    </div>

    <!-- Live Summary Card (Appears after analysis) -->
    <div class="sidebar-card" id="statsCard" style="display:none;">
      <div class="card-title-sm">
        <span>📊</span> Profiling Metrics
      </div>
      
      <div class="mini-metrics-grid">
        <div class="metric-box">
          <div class="metric-num text-cyan" id="statGenesIn">0</div>
          <div class="metric-label">Input Genes</div>
        </div>
        <div class="metric-box">
          <div class="metric-num text-emerald" id="statMatched">0</div>
          <div class="metric-label">Genes Mapped</div>
        </div>
        <div class="metric-box">
          <div class="metric-num text-amber" id="statHallmarks">0</div>
          <div class="metric-label">Hallmarks Hit</div>
        </div>
        <div class="metric-box">
          <div class="metric-num text-rose" id="statDrugs">0</div>
          <div class="metric-label">Targeted Therapies</div>
        </div>
      </div>

      <!-- Predicted Archetype -->
      <div id="archetypeWrap" style="margin-top:14px;padding:10px 12px;background:rgba(14, 165, 233, 0.08);border:1px solid rgba(14, 165, 233, 0.25);border-radius:var(--radius-xs);">
        <div style="font-size:10px;font-family:var(--font-mono);text-transform:uppercase;color:var(--cyan);letter-spacing:0.5px;">Predicted Archetype</div>
        <div id="predictedArchetypeText" style="font-size:12px;font-weight:600;color:var(--text-title);margin-top:2px;">—</div>
      </div>

      <!-- Exploratory Tumor Aggressiveness Index -->
      <div id="taiWrap" style="margin-top:10px;padding:10px 12px;background:rgba(239, 68, 68, 0.06);border:1px solid rgba(239, 68, 68, 0.2);border-radius:var(--radius-xs);">
        <div style="display:flex;justify-content:space-between;align-items:center;">
          <div style="font-size:10px;font-family:var(--font-mono);text-transform:uppercase;color:var(--rose);letter-spacing:0.5px;">Aggressiveness Index (TAI, exploratory)</div>
          <div id="taiBadge" style="font-size:11px;font-weight:700;font-family:var(--font-mono);color:var(--rose);">0 / 100</div>
        </div>
        <div id="taiTierText" style="font-size:11px;font-weight:600;color:var(--text-title);margin-top:2px;">—</div>
      </div>

      <!-- Detected Actionable Variants -->
      <div id="variantsWrap" style="margin-top:14px;display:none;">
        <div style="font-size:11px;font-weight:600;color:var(--violet);margin-bottom:6px;text-transform:uppercase;letter-spacing:0.5px;">
          Detected Clinical Variants
        </div>
        <div class="tag-container" id="variantsTagList"></div>
      </div>

      <!-- Matched Genes -->
      <div style="margin-top:14px;">
        <div style="font-size:11px;font-weight:600;color:var(--text-dim);margin-bottom:6px;text-transform:uppercase;letter-spacing:0.5px;">
          Recognized Cancer Genes
        </div>
        <div class="tag-container" id="matchedTagList"></div>
      </div>

      <!-- Unrecognized Genes -->
      <div id="unmatchedSection" style="margin-top:14px;display:none;">
        <div style="font-size:11px;font-weight:600;color:var(--amber);margin-bottom:6px;text-transform:uppercase;letter-spacing:0.5px;">
          Unrecognized Symbols
        </div>
        <div class="tag-container" id="unmatchedTagList"></div>
      </div>
    </div>

    <!-- Reference Metadata -->
    <div style="font-size:11px;color:var(--text-dim);line-height:1.6;padding:4px 6px;">
      <strong style="color:var(--text-muted)">Scientific Framework:</strong><br>
      • Hanahan &amp; Weinberg 2000, 2011, 2022<br>
      • Curated gene–hallmark map (MSigDB-informed)<br>
      • FDA / NCI oncology drug listings + ClinicalTrials.gov
    </div>

  </aside>

  <!-- ── MAIN DASHBOARD VIEW ── -->
  <main class="dashboard-view" id="mainContent">

    <!-- EMPTY STATE GREETING -->
    <div class="empty-hero-wrap" id="emptyState">
      <div class="empty-dna-orb">🧬</div>
      <h1 class="empty-title">Precision Cancer Hallmark Profiling &amp; Drug Mapper</h1>
      <p class="empty-desc">
        Map somatic tumor mutations and gene expression signatures against the 
        <strong>14 Hanahan Hallmarks of Cancer</strong>. Uncover oncogenic vulnerabilities, 
        prioritize FDA-approved targeted therapies, and synthesize structured clinical interpretations.
      </p>

      <div class="framework-features-row">
        <div class="feature-pill-card">
          <div class="feature-icon-badge">🎯</div>
          <div>
            <div class="feature-title">14 Hallmarks of Cancer</div>
            <div class="feature-sub">Hanahan 2022 Full Taxonomy</div>
          </div>
        </div>
        <div class="feature-pill-card">
          <div class="feature-icon-badge">💊</div>
          <div>
            <div class="feature-title">FDA Oncology Database</div>
            <div class="feature-sub">Actionable approved &amp; clinical drugs</div>
          </div>
        </div>
        <div class="feature-pill-card">
          <div class="feature-icon-badge">🤖</div>
          <div>
            <div class="feature-title">AI Clinical Oncologist</div>
            <div class="feature-sub">Precision molecular interpretations</div>
          </div>
        </div>
      </div>

      <div style="margin-top:32px;">
        <button class="btn-primary-glow" onclick="loadExample('breast')" style="display:inline-flex;padding:12px 24px;">
          <span>🚀</span> Try Sample: Breast Cancer Panel
        </button>
      </div>
    </div>

    <!-- RESULTS WORKSPACE (Displayed after analysis) -->
    <div id="resultsArea" style="display:none;">

      <!-- NAVIGATION TABS -->
      <nav class="nav-tab-container">
        <button class="tab-btn active" onclick="switchTab('overview')">
          <span>📊</span> Clinical Overview
        </button>
        <button class="tab-btn" onclick="switchTab('hallmarks')">
          <span>🎯</span> Hallmarks Atlas <span class="tab-badge" id="tabBadgeHm">14</span>
        </button>
        <button class="tab-btn" onclick="switchTab('drugs')">
          <span>💊</span> Drug Navigator <span class="tab-badge" id="tabBadgeDrugs">0</span>
        </button>
        <button class="tab-btn" onclick="switchTab('ai')">
          <span>🤖</span> AI Clinical Interpretation
        </button>
        <button class="tab-btn" onclick="switchTab('dossier')">
          <span>📑</span> Clinical Dossier
        </button>
      </nav>

      <!-- ═══════════════════════════════════════════════════════════ -->
      <!-- TAB 1: CLINICAL OVERVIEW -->
      <!-- ═══════════════════════════════════════════════════════════ -->
      <div class="tab-content-panel active" id="tab-overview" style="margin-top:20px;">
        
        <!-- Top Metric Highlights Ribbon -->
        <div class="ribbon-banner" id="summaryRibbon"></div>

        <!-- Charts Grid -->
        <div class="charts-grid">
          <!-- Hallmark Radar Chart -->
          <div class="chart-card-shell">
            <div class="chart-card-header">
              <div class="chart-card-title">
                <span>🕸️</span> Hallmark Activation Radar
              </div>
              <span style="font-size:11px;font-family:var(--font-mono);color:var(--text-dim)">Spider Distribution (0-100%)</span>
            </div>
            <div class="chart-height-wrap">
              <canvas id="radarChart"></canvas>
            </div>
          </div>

          <!-- Hallmark Activation Bar Chart -->
          <div class="chart-card-shell">
            <div class="chart-card-header">
              <div class="chart-card-title">
                <span>📊</span> Activation Score Ranking
              </div>
              <span style="font-size:11px;font-family:var(--font-mono);color:var(--text-dim)">Sorted by Hallmark Hit Rate</span>
            </div>
            <div class="chart-height-wrap">
              <canvas id="barChart"></canvas>
            </div>
          </div>
        </div>

        <!-- Wide Drug Distribution Chart -->
        <div class="charts-grid wide-bottom">
          <div class="chart-card-shell">
            <div class="chart-card-header">
              <div class="chart-card-title">
                <span>💊</span> Actionable Drug Coverage Across Activated Hallmarks
              </div>
              <span style="font-size:11px;font-family:var(--font-mono);color:var(--text-dim)">FDA Approved vs. Clinical Phase II/III</span>
            </div>
            <div class="chart-height-wrap short">
              <canvas id="drugChart"></canvas>
            </div>
          </div>
        </div>

      </div><!-- /tab-overview -->

      <!-- ═══════════════════════════════════════════════════════════ -->
      <!-- TAB 2: HALLMARKS ATLAS -->
      <!-- ═══════════════════════════════════════════════════════════ -->
      <div class="tab-content-panel" id="tab-hallmarks" style="margin-top:20px;">
        
        <div class="hallmarks-filter-bar">
          <div class="filter-pills-row">
            <button class="filter-pill-btn active" onclick="filterHallmarkCards('all', this)">All 14 Hallmarks</button>
            <button class="filter-pill-btn" onclick="filterHallmarkCards('active', this)">Active Only</button>
            <button class="filter-pill-btn" onclick="filterHallmarkCards('2000', this)">Hanahan 2000</button>
            <button class="filter-pill-btn" onclick="filterHallmarkCards('2011', this)">Hanahan 2011</button>
            <button class="filter-pill-btn" onclick="filterHallmarkCards('2022', this)">Hanahan 2022</button>
          </div>
          <div style="font-size:12px;color:var(--text-dim);font-family:var(--font-mono);">
            Framework: Hanahan Cancer Discovery 2022
          </div>
        </div>

        <div class="hallmarks-matrix" id="hallmarksMatrixContainer"></div>

      </div><!-- /tab-hallmarks -->

      <!-- ═══════════════════════════════════════════════════════════ -->
      <!-- TAB 3: ACTIONABLE DRUG NAVIGATOR -->
      <!-- ═══════════════════════════════════════════════════════════ -->
      <div class="tab-content-panel" id="tab-drugs" style="margin-top:20px;">
        
        <div class="table-filter-bar">
          <div class="search-input-wrap">
            <span class="search-icon-pos">🔍</span>
            <input 
              type="text" 
              id="drugSearchInput" 
              class="search-input" 
              placeholder="Search by drug name, target, or cancer indication..."
              oninput="filterDrugTable()"
            >
          </div>

          <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <button class="filter-pill-btn active" id="filterDrugAll" onclick="filterDrugStatus('all', this)">All Therapies</button>
            <button class="filter-pill-btn" id="filterDrugApp" onclick="filterDrugStatus('approved', this)">✓ FDA Approved</button>
            <button class="filter-pill-btn" id="filterDrugTrial" onclick="filterDrugStatus('trial', this)">⚗ Clinical Trials</button>
            
            <button class="btn-secondary-ghost" style="padding:6px 14px;font-size:12px;" onclick="exportDrugsCSV()">
              📥 Export CSV
            </button>
            <button class="btn-secondary-ghost" style="padding:6px 14px;font-size:12px;" onclick="exportDrugsJSON()">
              📥 Export JSON
            </button>
          </div>
        </div>

        <div class="table-glass-wrap">
          <table class="styled-table" id="drugMainTable">
            <thead>
              <tr>
                <th>Therapeutic Agent</th>
                <th>Target Mechanism</th>
                <th>Approval Status</th>
                <th>Primary Oncology Indications</th>
                <th>Hallmark Pathway</th>
                <th>Evidence Source</th>
              </tr>
            </thead>
            <tbody id="drugTableBody">
              <!-- Dynamically populated -->
            </tbody>
          </table>
        </div>

      </div><!-- /tab-drugs -->

      <!-- ═══════════════════════════════════════════════════════════ -->
      <!-- TAB 4: AI CLINICAL ONCOLOGIST INTERPRETATION -->
      <!-- ═══════════════════════════════════════════════════════════ -->
      <div class="tab-content-panel" id="tab-ai" style="margin-top:20px;">
        
        <div class="ai-dossier-card">
          <div class="ai-dossier-header">
            <div class="ai-header-info">
              <div class="ai-avatar-pulse">🧠</div>
              <div>
                <div class="ai-title-txt">Molecular Tumor Board &amp; Clinical Interpretation</div>
                <div class="ai-subtitle-txt" id="aiSubtitleStatus">
                  Precision Oncology Reasoning Engine · Hanahan 2022
                </div>
              </div>
            </div>

            <div class="ai-dossier-actions">
              <button class="btn-primary-glow" id="aiRunBtn" onclick="runAI()" style="padding:9px 18px;font-size:13px;">
                <span>✨</span> Generate Report
              </button>
              <button class="btn-secondary-ghost" id="aiCopyBtn" onclick="copyAIReport()" style="display:none;padding:9px 14px;font-size:13px;">
                <span>📋</span> Copy
              </button>
              <button class="btn-secondary-ghost" id="aiPrintBtn" onclick="window.print()" style="display:none;padding:9px 14px;font-size:13px;">
                <span>🖨️</span> Print / PDF
              </button>
            </div>
          </div>

          <div class="ai-body-content">
            
            <!-- Empty state in AI tab -->
            <div class="ai-empty-placeholder" id="aiPlaceholder">
              <div style="font-size:48px;margin-bottom:14px;opacity:0.8;">🔬</div>
              <div style="font-family:var(--font-display);font-size:18px;font-weight:700;color:var(--text-title);margin-bottom:8px;">
                Synthesize Clinical Oncologist Interpretation
              </div>
              <p style="max-width:500px;color:var(--text-muted);font-size:13px;line-height:1.6;margin-bottom:20px;">
                Click <strong>Generate Report</strong> to produce a comprehensive clinical interpretation analyzing 
                driver signature, synthetic lethality opportunities, biomarker implications, and resistance mechanisms.
              </p>
              <button class="btn-primary-glow" onclick="runAI()" style="padding:10px 22px;">
                <span>⚡</span> Run AI Clinical Engine
              </button>
            </div>

            <!-- Loading State -->
            <div class="ai-loading-box" id="aiLoading">
              <div class="spinner-glow"></div>
              <div style="font-family:var(--font-display);font-size:16px;font-weight:600;color:var(--text-title);">
                Analyzing Hallmark Cross-Talk &amp; Actionability…
              </div>
              <div style="font-size:12px;color:var(--text-dim);font-family:var(--font-mono);">
                Consulting oncogenomic knowledge base &amp; therapeutic guidelines
              </div>
            </div>

            <!-- Rendered Report -->
            <div class="ai-report-rendered" id="aiResponse"></div>

          </div>
        </div>

      </div><!-- /tab-ai -->

      <!-- ═══════════════════════════════════════════════════════════ -->
      <!-- TAB 5: CLINICAL SUMMARY DOSSIER -->
      <!-- ═══════════════════════════════════════════════════════════ -->
      <div class="tab-content-panel" id="tab-dossier" style="margin-top:20px;">
        <div class="ai-dossier-card" style="padding:32px;">
          <div style="display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid var(--border-subtle);padding-bottom:18px;margin-bottom:24px;">
            <div>
              <h2 style="font-family:var(--font-display);font-size:22px;color:var(--text-title);">Genomic Hallmark Clinical Dossier</h2>
              <div style="font-size:12px;color:var(--text-dim);font-family:var(--font-mono);margin-top:4px;">
                Reference ID: CHR-<?= date('Ymd') ?>-<?= rand(1000, 9999) ?> · Generated on <?= date('M d, Y H:i:s') ?>
              </div>
            </div>
            <button class="btn-primary-glow" onclick="window.print()" style="padding:8px 18px;font-size:13px;">
              <span>🖨️</span> Print Dossier (PDF)
            </button>
          </div>

          <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;margin-bottom:24px;">
            <div style="background:var(--surface-1);padding:16px;border-radius:var(--radius-sm);border:1px solid var(--border-subtle);">
              <div style="font-size:11px;font-family:var(--font-mono);color:var(--cyan);text-transform:uppercase;letter-spacing:0.5px;">Biomarker Signature &amp; Variants</div>
              <div id="dossierGenesText" style="font-family:var(--font-mono);font-size:12px;color:var(--text-title);margin-top:6px;word-break:break-all;line-height:1.5;">—</div>
            </div>
            <div style="background:var(--surface-1);padding:16px;border-radius:var(--radius-sm);border:1px solid var(--border-subtle);">
              <div style="font-size:11px;font-family:var(--font-mono);color:var(--emerald);text-transform:uppercase;letter-spacing:0.5px;">Predicted Molecular Archetype</div>
              <div id="dossierArchetypeText" style="font-size:13px;font-weight:700;color:var(--text-title);margin-top:6px;line-height:1.4;">—</div>
            </div>
            <div style="background:var(--surface-1);padding:16px;border-radius:var(--radius-sm);border:1px solid var(--border-subtle);">
              <div style="display:flex;justify-content:space-between;align-items:center;">
                <div style="font-size:11px;font-family:var(--font-mono);color:var(--rose);text-transform:uppercase;letter-spacing:0.5px;">Prognostic Risk (TAI)</div>
                <div id="dossierTaiScore" style="font-size:12px;font-weight:700;font-family:var(--font-mono);color:var(--rose);">0 / 100</div>
              </div>
              <div id="dossierTaiTier" style="font-size:12px;font-weight:700;color:var(--text-title);margin-top:4px;">—</div>
              <div id="dossierTaiSummary" style="font-size:10px;color:var(--text-dim);margin-top:4px;line-height:1.3;">—</div>
            </div>
          </div>

          <h3 style="font-family:var(--font-display);font-size:16px;color:var(--cyan);margin-bottom:12px;">Top Activated Hallmark Pathways &amp; Statistical Significance</h3>
          <div id="dossierHallmarksList" style="margin-bottom:24px;"></div>

          <h3 style="font-family:var(--font-display);font-size:16px;color:var(--cyan);margin-bottom:12px;">Priority Targeted Therapies (FDA Approved · direct gene/variant match)</h3>
          <div id="dossierDrugsList"></div>

          <!-- Scientific Methodology & Ontological Governance -->
          <div style="margin-top:30px;padding:20px;background:var(--surface-1);border:1px solid var(--border-subtle);border-radius:var(--radius-sm);font-size:11px;color:var(--text-muted);line-height:1.7;">
            <div style="font-size:13px;font-weight:700;color:var(--text-title);margin-bottom:8px;font-family:var(--font-display);display:flex;align-items:center;gap:6px;">
              <span>🔬</span> Algorithmic Methodology, Statistical Validation &amp; Ontological Standards
            </div>
            <div>
              • <strong>Over-Representation Analysis (ORA):</strong> Hallmark pathway enrichment significance is quantified via exact right-tailed hypergeometric distribution: 
              <code style="font-family:var(--font-mono);color:var(--cyan);">P(X &ge; k) = &sum; [ &Copf;(K, i) &times; &Copf;(N - K, n - i) ] / &Copf;(N, n)</code>, where N is the number of distinct genes in the curated database (reported with each analysis), K the hallmark's gene count, n the recognised input genes and k their overlap.<br>
              • <strong>Multiple Hypothesis Testing:</strong> Corrected for false discoveries across 14 hallmarks using the <strong>Benjamini-Hochberg (1995) False Discovery Rate (FDR q-value)</strong>.<br>
              • <strong>Tumor Aggressiveness Index (TAI):</strong> Exploratory weighted average of six hallmark scores (proliferation, growth-suppressor evasion, invasion, metabolism, immune evasion, genome instability) with author-chosen weights. It is not calibrated on TCGA or any clinical cohort and is not a validated risk score.<br>
              • <strong>Biological Framework:</strong> Hanahan &amp; Weinberg 14 Hallmarks of Cancer (2000, 2011, 2022); gene–hallmark and drug–hallmark mappings were curated by the authors from public resources (exact sources are listed in the project report); drug data from FDA/NCI oncology listings and ClinicalTrials.gov. Research and education tool only; not for clinical decision-making.
            </div>
          </div>
        </div>
      </div><!-- /tab-dossier -->

    </div><!-- /resultsArea -->

  </main>
</div>

<!-- TOAST NOTIFICATION -->
<div class="toast-notice" id="toastNotice">
  <span id="toastIcon">✓</span>
  <span id="toastMessage">Action completed successfully</span>
</div>

<!-- ═══════════════════════════════════════════════════════════ -->
<!-- FRONTEND JAVASCRIPT LOGIC -->
<!-- ═══════════════════════════════════════════════════════════ -->
<script>
// Cancer Panels & Clinical Variant Presets
const EXAMPLES = {
  lung:       'KRAS G12C, EGFR L858R, TP53 R175H, MET, ALK, ROS1, BRAF V600E, PIK3CA, CD274, STK11',
  breast:     'BRCA1, BRCA2, ERBB2, PIK3CA E545K, PTEN, TP53, CDK4, RB1, BCL2, ATM',
  colon:      'APC, TP53, KRAS G12D, SMAD4, PIK3CA, BRAF V600E, MLH1, MSH2, PMS2, TGFBR2',
  melanoma:   'BRAF V600E, NRAS Q61K, KIT, CDKN2A, PTEN, TP53, MITF, CTLA4, PDCD1',
  ovarian:    'BRCA1, BRCA2, ATM, ATR, CHEK2, PALB2, RAD51C, PTEN, TP53, CCNE1, CDK12',
  vcf_sample: `#CHROM\tPOS\tID\tREF\tALT\tQUAL\tFILTER\tINFO\nchr7\t55249071\t.\tC\tT\t99\tPASS\tGENE=EGFR;VAR=L858R\nchr12\t25398284\t.\tC\tA\t99\tPASS\tGENE=KRAS;VAR=G12C\nchr17\t7577120\t.\tC\tT\t99\tPASS\tGENE=TP53;VAR=R175H\nchr17\t41244435\t.\tC\tT\t99\tPASS\tGENE=BRCA1\nchr11\t108098352\t.\tA\tG\t99\tPASS\tGENE=ATM\nchr7\t116411998\t.\tG\tA\t99\tPASS\tGENE=MET`
};

// File Upload Handler (.VCF, .CSV, .TXT)
function handleFileUpload(event) {
  const file = event.target.files[0];
  if (!file) return;
  readFileContent(file);
}

function readFileContent(file) {
  const reader = new FileReader();
  reader.onload = function(e) {
    const content = e.target.result;
    document.getElementById('geneInput').value = content;
    updateGeneCount();
    const statusEl = document.getElementById('fileUploadStatus');
    statusEl.style.display = 'block';
    statusEl.textContent = `✓ Loaded: ${file.name} (${content.split('\n').length} lines)`;
    showToast(`Loaded ${file.name}`, '📁');
    analyze();
  };
  reader.readAsText(file);
}

// Drag & drop listeners for NGS reports
document.addEventListener('DOMContentLoaded', () => {
  const dropzone = document.getElementById('fileDropzone');
  const textarea = document.getElementById('geneInput');

  [dropzone, textarea].forEach(elem => {
    if (!elem) return;
    elem.addEventListener('dragover', (e) => {
      e.preventDefault();
      elem.classList.add('dragover');
    });
    elem.addEventListener('dragleave', () => elem.classList.remove('dragover'));
    elem.addEventListener('drop', (e) => {
      e.preventDefault();
      elem.classList.remove('dragover');
      if (e.dataTransfer.files && e.dataTransfer.files.length > 0) {
        readFileContent(e.dataTransfer.files[0]);
      }
    });
  });
});

let radarChartInst = null;
let barChartInst = null;
let drugChartInst = null;

let currentProfile = null;
let currentDrugsList = [];
let currentDrugStatusFilter = 'all';

const loggedIn = <?= $loggedIn ? 'true' : 'false' ?>;

// Update gene counter as user types
function updateGeneCount() {
  const val = document.getElementById('geneInput').value.trim();
  if (!val) {
    document.getElementById('geneCountBadge').textContent = '0 genes';
    return;
  }
  const genes = val.split(/[\s,;|\n\r]+/).filter(Boolean);
  const unique = new Set(genes.map(g => g.toUpperCase()));
  document.getElementById('geneCountBadge').textContent = `${unique.size} genes`;
}

// Load example panel
function loadExample(key) {
  document.getElementById('geneInput').value = EXAMPLES[key];
  updateGeneCount();
  analyze();
}

// ── MAIN ANALYSIS ENGINE ─────────────────────────────────
async function analyze() {
  const rawInput = document.getElementById('geneInput').value.trim();
  if (!rawInput) {
    showToast('Please enter at least one gene symbol', '⚠️');
    return;
  }

  const btn = document.getElementById('analyzeBtn');
  btn.disabled = true;
  btn.innerHTML = '<span>⏳</span> Analyzing Profile…';

  try {
    const fd = new FormData();
    fd.append('genes', rawInput);

    const res = await fetch('analyze.php', { method: 'POST', body: fd });
    const data = await res.json();

    if (data.error) {
      showToast(data.error, '⚠️');
      return;
    }

    currentProfile = data;
    renderAll(data);
    showToast(`Profile generated: ${data.activeCount} hallmarks active`, '✅');

  } catch (err) {
    showToast('Analysis error: ' + err.message, '⚠️');
  } finally {
    btn.disabled = false;
    btn.innerHTML = '<span>⚡</span> Profile Hallmarks';
  }
}

// ── RENDER COMPLETE DASHBOARD ─────────────────────────────
function renderAll(data) {
  // Show results view, hide empty hero
  document.getElementById('emptyState').style.display = 'none';
  document.getElementById('resultsArea').style.display = 'block';

  // Populate Sidebar Stats
  document.getElementById('statsCard').style.display = 'block';
  document.getElementById('statGenesIn').textContent = data.inputGenes.length;
  document.getElementById('statMatched').textContent = data.matched.length;
  document.getElementById('statHallmarks').textContent = data.activeCount;
  document.getElementById('statDrugs').textContent = data.totalDrugs;

  // Predicted Archetype
  document.getElementById('predictedArchetypeText').textContent = data.predictedCancer || 'Custom Genomic Profile';
  if (document.getElementById('cancerTypeSelect')) {
    document.getElementById('cancerTypeSelect').value = data.predictedCancer || 'Custom';
  }

  // TAI Prognostic Risk
  if (data.tai) {
    document.getElementById('taiBadge').textContent = `${data.tai.score} / 100`;
    document.getElementById('taiTierText').textContent = data.tai.tier;
    const taiWrap = document.getElementById('taiWrap');
    if (taiWrap) taiWrap.style.borderColor = data.tai.color;
  }

  // Detected Clinical Variants
  const variantsWrap = document.getElementById('variantsWrap');
  const variantsTagList = document.getElementById('variantsTagList');
  if (variantsWrap && variantsTagList) {
    if (data.detectedVariants && Object.keys(data.detectedVariants).length > 0) {
      variantsWrap.style.display = 'block';
      const pills = [];
      for (const [gene, vars] of Object.entries(data.detectedVariants)) {
        vars.forEach(v => {
          pills.push(`<span class="variant-pill">⚡ ${gene} ${v}</span>`);
        });
      }
      variantsTagList.innerHTML = pills.join('');
    } else {
      variantsWrap.style.display = 'none';
    }
  }

  // Matched Tags
  document.getElementById('matchedTagList').innerHTML = data.matched.map(g => 
    `<span class="gene-pill">✓ ${g}</span>`
  ).join('');

  // Unmatched Tags
  const unmatchedSec = document.getElementById('unmatchedSection');
  if (data.unmatched.length > 0) {
    unmatchedSec.style.display = 'block';
    document.getElementById('unmatchedTagList').innerHTML = data.unmatched.map(g => 
      `<span class="gene-pill unmatched">? ${g}</span>`
    ).join('');
  } else {
    unmatchedSec.style.display = 'none';
  }

  // Save panel
  if (loggedIn) {
    document.getElementById('savePanel').style.display = 'block';
  }

  // Tab badges
  document.getElementById('tabBadgeDrugs').textContent = data.totalDrugs;

  // Render Sub-Views
  renderSummaryRibbon(data);
  renderCharts(data.hallmarks);
  renderHallmarksMatrix(data.hallmarks);
  collectAndRenderDrugs(data.hallmarks);
  renderDossierView(data);

  // Reset AI Tab
  document.getElementById('aiPlaceholder').style.display = 'flex';
  document.getElementById('aiLoading').style.display = 'none';
  document.getElementById('aiResponse').style.display = 'none';
  document.getElementById('aiCopyBtn').style.display = 'none';
  document.getElementById('aiPrintBtn').style.display = 'none';
  document.getElementById('aiRunBtn').disabled = false;
  document.getElementById('aiRunBtn').innerHTML = '<span>✨</span> Generate Report';
}

// ── SUMMARY RIBBON ────────────────────────────────────────
function renderSummaryRibbon(data) {
  const activeHallmarks = data.hallmarks.filter(h => h.hits.length > 0);
  const topHm = activeHallmarks.length > 0
    ? activeHallmarks.reduce((a, b) => {
      if (a.q_value !== b.q_value) return a.q_value < b.q_value ? a : b;
      if (a.p_value !== b.p_value) return a.p_value < b.p_value ? a : b;
      return a.score >= b.score ? a : b;
    })
    : { icon: '🧬', short: 'None Active', score: 0, pct: 0, p_display: '1.0', sig_badge: 'ns' };

  const topSigBadge = topHm.sig_badge ? `<span class="sig-badge ${topHm.sig_class || 'sig-none'}">${topHm.sig_badge}</span>` : '';
  const topPDisplay = topHm.p_display ? `p=${topHm.p_display}` : '';
  const _dl = buildDrugList(data.hallmarks);
  const _approvedN = _dl.filter(d => d.status === 'approved').length;
  const _trialN = _dl.length - _approvedN;
  const _directN = _dl.filter(d => d.target_match).length;
  const taiCard = data.tai ? `
    <div class="ribbon-stat-card">
      <div class="ribbon-icon-wrap" style="background:rgba(239, 68, 68, 0.12);color:var(--rose);">
        📈
      </div>
      <div>
        <div class="ribbon-val-lg text-rose">${data.tai.score} <span style="font-size:13px;color:var(--text-dim)">/ 100</span></div>
        <div class="ribbon-label">${data.tai.tier.split(' (')[0]} · exploratory</div>
      </div>
    </div>
  ` : '';

  const ribbonEl = document.getElementById('summaryRibbon');
  ribbonEl.innerHTML = `
    <div class="ribbon-stat-card">
      <div class="ribbon-icon-wrap" style="background:rgba(0, 240, 255, 0.12);color:var(--cyan);">
        🧬
      </div>
      <div>
        <div class="ribbon-val-lg text-cyan">${data.matched.length} <span style="font-size:14px;color:var(--text-dim)">/ ${data.inputGenes.length}</span></div>
        <div class="ribbon-label">Genes Mapped</div>
      </div>
    </div>

    <div class="ribbon-stat-card">
      <div class="ribbon-icon-wrap" style="background:rgba(245, 158, 11, 0.12);color:var(--amber);">
        🎯
      </div>
      <div>
        <div class="ribbon-val-lg text-amber">${data.activeCount} <span style="font-size:14px;color:var(--text-dim)">/ 14</span></div>
        <div class="ribbon-label">Active Hallmarks Hit</div>
      </div>
    </div>

    <div class="ribbon-stat-card">
      <div class="ribbon-icon-wrap" style="background:rgba(16, 185, 129, 0.12);color:var(--emerald);">
        💊
      </div>
      <div>
        <div class="ribbon-val-lg text-emerald">${_approvedN} <span style="font-size:14px;color:var(--text-dim)">+ ${_trialN} trial</span></div>
        <div class="ribbon-label">Targeted Therapies (${_directN} direct)</div>
      </div>
    </div>

    <div class="ribbon-stat-card">
      <div class="ribbon-icon-wrap" style="background:rgba(139, 92, 246, 0.12);color:var(--violet);">
        ${topHm.icon || '🔥'}
      </div>
      <div>
        <div class="ribbon-val-lg" style="color:var(--text-title);font-size:17px;display:flex;align-items:center;gap:6px;">
          ${topHm.short} ${topSigBadge}
        </div>
        <div class="ribbon-label">Dominant (${topHm.pct}% ${topPDisplay ? '· ' + topPDisplay : ''})</div>
      </div>
    </div>

    ${taiCard}
  `;
}

// ── CHARTS RENDERING (Chart.js 4 Modern Dark Mode) ─────────
function renderCharts(hallmarks) {
  const labels = hallmarks.map(h => `${h.icon} ${h.short}`);
  const scores = hallmarks.map(h => h.pct);
  const colors = hallmarks.map(h => h.color || '#2d7dff');

  const isLight = document.documentElement.getAttribute('data-theme') === 'light';

  const gridColor = isLight ? 'rgba(0, 0, 0, 0.07)' : 'rgba(255, 255, 255, 0.05)';
  const labelColor = isLight ? '#475569' : '#94a3b8';
  const radarFill = isLight ? 'rgba(37, 99, 235, 0.14)' : 'rgba(0, 240, 255, 0.14)';
  const radarBorder = isLight ? '#2563eb' : '#00f0ff';
  const tooltipBg = isLight ? '#ffffff' : '#0d1527';
  const tooltipBorder = isLight ? '#cbd5e1' : 'rgba(0, 240, 255, 0.4)';
  const tooltipTitle = isLight ? '#0f172a' : '#ffffff';
  const tooltipBody = isLight ? '#334155' : '#cbd5e1';

  // Destroy previous instances
  if (radarChartInst) radarChartInst.destroy();
  if (barChartInst)   barChartInst.destroy();
  if (drugChartInst)  drugChartInst.destroy();

  // 1. Radar Chart
  const radarCtx = document.getElementById('radarChart').getContext('2d');
  radarChartInst = new Chart(radarCtx, {
    type: 'radar',
    data: {
      labels: labels,
      datasets: [{
        label: 'Activation Score %',
        data: scores,
        backgroundColor: radarFill,
        borderColor: radarBorder,
        borderWidth: 2,
        pointBackgroundColor: colors,
        pointBorderColor: '#fff',
        pointBorderWidth: 1.5,
        pointRadius: 4.5,
        pointHoverRadius: 7
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: tooltipBg,
          borderColor: tooltipBorder,
          borderWidth: 1,
          titleColor: tooltipTitle,
          bodyColor: tooltipBody,
          titleFont: { family: 'Outfit', size: 13, weight: 'bold' },
          bodyFont: { family: 'Inter', size: 12 },
          callbacks: {
            label: ctx => ` ${ctx.raw}% activation score`
          }
        }
      },
      scales: {
        r: {
          min: 0,
          max: 100,
          ticks: {
            stepSize: 25,
            color: '#64748b',
            font: { size: 9 },
            backdropColor: 'transparent'
          },
          grid: { color: gridColor },
          angleLines: { color: gridColor },
          pointLabels: {
            color: labelColor,
            font: { family: 'Outfit', size: 10, weight: '600' }
          }
        }
      }
    }
  });

  // 2. Bar Chart (Ranked)
  const sorted = [...hallmarks].sort((a, b) => b.pct - a.pct);
  const barCtx = document.getElementById('barChart').getContext('2d');
  barChartInst = new Chart(barCtx, {
    type: 'bar',
    data: {
      labels: sorted.map(h => `${h.icon} ${h.short}`),
      datasets: [{
        data: sorted.map(h => h.pct),
        backgroundColor: sorted.map(h => h.color + (isLight ? 'dd' : 'cc')),
        borderColor: sorted.map(h => h.color),
        borderWidth: 1,
        borderRadius: 6
      }]
    },
    options: {
      indexAxis: 'y',
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: tooltipBg,
          borderColor: tooltipBorder,
          borderWidth: 1,
          titleColor: tooltipTitle,
          bodyColor: tooltipBody,
          callbacks: { label: ctx => ` ${ctx.raw}% hit rate` }
        }
      },
      scales: {
        x: {
          min: 0,
          max: 100,
          grid: { color: gridColor },
          ticks: { color: '#64748b', callback: v => v + '%' }
        },
        y: {
          grid: { display: false },
          ticks: { color: labelColor, font: { family: 'Outfit', size: 11, weight: '500' } }
        }
      }
    }
  });

  // 3. Drug Stacked Bar Chart
  const activeOnly = hallmarks.filter(h => h.hits.length > 0);
  const appCounts = activeOnly.map(h => h.drugs.filter(d => d.status === 'approved').length);
  const trialCounts = activeOnly.map(h => h.drugs.filter(d => d.status === 'trial').length);

  const drugCtx = document.getElementById('drugChart').getContext('2d');
  drugChartInst = new Chart(drugCtx, {
    type: 'bar',
    data: {
      labels: activeOnly.map(h => `${h.icon} ${h.short}`),
      datasets: [
        {
          label: 'FDA Approved Therapies',
          data: appCounts,
          backgroundColor: isLight ? 'rgba(5, 150, 105, 0.85)' : 'rgba(16, 185, 129, 0.75)',
          borderColor: isLight ? '#059669' : '#10b981',
          borderWidth: 1,
          borderRadius: 4
        },
        {
          label: 'Clinical Trials (Phase II/III)',
          data: trialCounts,
          backgroundColor: isLight ? 'rgba(217, 119, 6, 0.8)' : 'rgba(245, 158, 11, 0.7)',
          borderColor: isLight ? '#d97706' : '#f59e0b',
          borderWidth: 1,
          borderRadius: 4
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          labels: { color: labelColor, font: { family: 'Inter', size: 11, weight: '500' } }
        }
      },
      scales: {
        x: {
          stacked: true,
          grid: { display: false },
          ticks: { color: labelColor, font: { size: 10 } }
        },
        y: {
          stacked: true,
          grid: { color: gridColor },
          ticks: { color: '#64748b', stepSize: 1 }
        }
      }
    }
  });
}

// ── TAB 2: HALLMARKS ATLAS ────────────────────────────────
function renderHallmarksMatrix(hallmarks) {
  const container = document.getElementById('hallmarksMatrixContainer');
  container.innerHTML = hallmarks.map(h => {
    const isHit = h.hits.length > 0;
    const pct = h.pct;
    
    let gaugeClass = 'zero';
    if (pct >= 20) gaugeClass = 'high';
    else if (pct >= 10) gaugeClass = 'med';
    else if (pct > 0) gaugeClass = 'low';

    const displayGenes = [...new Set([...h.hits, ...h.genes])].slice(0, 10);
    const geneChipsHtml = displayGenes.map(g => `
      <span class="hm-gene-chip ${h.hits.includes(g) ? 'hit' : ''}">
        ${h.hits.includes(g) ? '● ' : ''}${g}
      </span>
    `).join('');

    const approvedCount = h.drugs.filter(d => d.status === 'approved').length;

    return `
      <div 
        class="hallmark-card-v2 ${isHit ? 'active-hit' : ''}" 
        style="--hm-accent:${h.color || '#2d7dff'}"
        data-year="${h.year || 2000}"
        data-active="${isHit ? 'true' : 'false'}"
      >
        <div class="hm-card-head">
          <div class="hm-title-group">
            <div class="hm-icon-badge">${h.icon}</div>
            <div>
              <div class="hm-name-title">${h.name}</div>
              <div class="hm-year-tag">Hanahan ${h.year} · ${h.source || 'Cell Press'}</div>
            </div>
          </div>
          <div class="hm-score-gauge ${gaugeClass}">
            ${pct}%
          </div>
        </div>

        <div class="hm-desc-text">
          ${h.description || 'Hallmark capability essential for tumor progression.'}
        </div>

        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;padding:5px 8px;background:var(--surface-1);border-radius:var(--radius-xs);border:1px solid var(--border-subtle);font-size:11px;">
          <span class="sig-badge ${h.sig_class || 'sig-none'}" title="Badge reflects the FDR-adjusted q-value; p is the raw hypergeometric p-value">
            ★ ${h.sig_badge} (p = ${h.p_display})
          </span>
          <span style="font-family:var(--font-mono);font-size:10px;color:var(--text-dim);" title="Benjamini-Hochberg False Discovery Rate q-value">
            FDR q = ${h.q_display}
          </span>
        </div>

        <div>
          <div style="display:flex;justify-content:space-between;font-size:11px;color:var(--text-dim);margin-bottom:5px;">
            <span>Matched: <strong style="color:var(--text-title)">${h.hits.length}</strong> / ${h.genes.length}</span>
            <span>${approvedCount} FDA Drugs</span>
          </div>
          <div class="hm-progress-track">
            <div class="hm-progress-fill" style="width:${pct}%"></div>
          </div>
        </div>

        <div class="hm-genes-section">
          ${geneChipsHtml}
        </div>

        <div class="hm-card-footer">
          <span>${h.short}</span>
          <span style="color:var(--text-highlight)">${approvedCount > 0 ? '✓ Actionable' : 'Basic Science'}</span>
        </div>
      </div>
    `;
  }).join('');
}

function filterHallmarkCards(mode, btnEl) {
  document.querySelectorAll('.hallmarks-filter-bar .filter-pill-btn').forEach(b => b.classList.remove('active'));
  btnEl.classList.add('active');

  const cards = document.querySelectorAll('.hallmark-card-v2');
  cards.forEach(c => {
    const isAct = c.getAttribute('data-active') === 'true';
    const year = c.getAttribute('data-year');

    if (mode === 'all') {
      c.style.display = 'flex';
    } else if (mode === 'active') {
      c.style.display = isAct ? 'flex' : 'none';
    } else if (mode === year) {
      c.style.display = 'flex';
    } else {
      c.style.display = 'none';
    }
  });
}

// ── TAB 3: ACTIONABLE DRUG NAVIGATOR ──────────────────────
function buildDrugList(hallmarks) {
  const map = new Map();
  const norm = n => n.replace(/\s*\([^)]*\)\s*/g, ' ').replace(/\s+/g, ' ').trim().toLowerCase();
  hallmarks.filter(h => h.hits.length > 0).forEach(h => {
    (h.drugs || []).forEach(d => {
      const key = norm(d.name);
      const hmTag = `${h.icon} ${h.short}`;
      if (!map.has(key)) {
        map.set(key, {
          name: d.name, target: d.target, status: d.status, cancers: d.cancers || '',
          source: d.source || 'FDA Oncology / NCI', hallmarks: [hmTag],
          gene_match: !!d.gene_match, variant_specific: !!d.variant_specific, target_match: !!d.target_match
        });
      } else {
        const item = map.get(key);
        if (!item.hallmarks.includes(hmTag)) item.hallmarks.push(hmTag);
        if (d.name.length > item.name.length) {
          item.name = d.name; item.target = d.target; item.cancers = d.cancers || item.cancers; item.source = d.source || item.source;
        }
        item.gene_match = item.gene_match || !!d.gene_match;
        item.variant_specific = item.variant_specific || !!d.variant_specific;
        item.target_match = item.target_match || !!d.target_match;
      }
    });
  });
  const rank = d => d.target_match ? 0 : ((d.gene_match && d.variant_specific) ? 2 : 1);
  return Array.from(map.values()).sort((a, b) =>
    rank(a) - rank(b) ||
    (a.status === b.status ? 0 : (a.status === 'approved' ? -1 : 1)) ||
    a.name.localeCompare(b.name));
}

function drugMatchTag(d) {
  const base = 'font-size:10px;font-family:var(--font-mono);margin-top:3px;font-weight:500;';
  if (d.target_match) return `<div style="${base}color:var(--emerald);">🎯 direct target match</div>`;
  if (d.gene_match && d.variant_specific) return `<div style="${base}color:var(--amber);">⚠ variant-specific: detected variant differs</div>`;
  return `<div style="${base}color:var(--text-dim);">pathway-level candidate</div>`;
}

function collectAndRenderDrugs(hallmarks) {
  currentDrugsList = buildDrugList(hallmarks);
  const sd = document.getElementById('statDrugs');
  if (sd) sd.textContent = currentDrugsList.length;
  const tb = document.getElementById('tabBadgeDrugs');
  if (tb) tb.textContent = currentDrugsList.length;
  renderDrugTableRows(currentDrugsList);
}

function renderDrugTableRows(drugs) {
  const tbody = document.getElementById('drugTableBody');
  if (drugs.length === 0) {
    tbody.innerHTML = `
      <tr>
        <td colspan="6" style="text-align:center;padding:40px;color:var(--text-dim)">
          No targeted therapies matched with current filters.
        </td>
      </tr>
    `;
    return;
  }

  tbody.innerHTML = drugs.map(d => `
    <tr>
      <td class="drug-name-cell">
        <div><span>💊</span> ${d.name}${drugMatchTag(d)}</div>
      </td>
      <td>
        <span class="target-badge">${d.target}</span>
      </td>
      <td>
        <span class="status-badge ${d.status === 'approved' ? 'approved' : 'trial'}">
          ${d.status === 'approved' ? '✓ FDA Approved' : '⚗ Clinical Trial'}
        </span>
      </td>
      <td style="color:var(--text-main);font-size:13px;">
        ${d.cancers || 'Solid tumors'}
      </td>
      <td>
        <span style="font-size:12px;color:var(--text-highlight)">${d.hallmarks.join(', ')}</span>
      </td>
      <td style="font-size:11px;color:var(--text-dim);font-family:var(--font-mono);">
        ${d.source}
      </td>
    </tr>
  `).join('');
}

function filterDrugTable() {
  const query = document.getElementById('drugSearchInput').value.toLowerCase().trim();
  const filtered = currentDrugsList.filter(d => {
    const matchQuery = !query || 
      d.name.toLowerCase().includes(query) ||
      d.target.toLowerCase().includes(query) ||
      d.cancers.toLowerCase().includes(query) ||
      d.hallmarks.join(' ').toLowerCase().includes(query);

    const matchStatus = (currentDrugStatusFilter === 'all') || (d.status === currentDrugStatusFilter);
    return matchQuery && matchStatus;
  });
  renderDrugTableRows(filtered);
}

function filterDrugStatus(status, btnEl) {
  currentDrugStatusFilter = status;
  document.getElementById('filterDrugAll').classList.remove('active');
  document.getElementById('filterDrugApp').classList.remove('active');
  document.getElementById('filterDrugTrial').classList.remove('active');
  btnEl.classList.add('active');
  filterDrugTable();
}

function exportDrugsCSV() {
  if (currentDrugsList.length === 0) return alert('No drugs to export');
  const headers = ['Drug Name', 'Target Mechanism', 'Status', 'Indications', 'Hallmark Pathways', 'Source'];
  const rows = currentDrugsList.map(d => [
    `"${d.name}"`,
    `"${d.target}"`,
    `"${d.status}"`,
    `"${d.cancers}"`,
    `"${d.hallmarks.join('; ')}"`,
    `"${d.source}"`
  ]);

  const csvContent = 'data:text/csv;charset=utf-8,' + [headers.join(','), ...rows.map(r => r.join(','))].join('\n');
  const encodedUri = encodeURI(csvContent);
  const link = document.createElement('a');
  link.setAttribute('href', encodedUri);
  link.setAttribute('download', `CancerHallmarkRx_Therapies_${Date.now()}.csv`);
  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);
  showToast('Therapies exported as CSV', '📥');
}

function exportDrugsJSON() {
  if (currentDrugsList.length === 0) return alert('No drugs to export');
  const jsonContent = 'data:text/json;charset=utf-8,' + encodeURIComponent(JSON.stringify(currentDrugsList, null, 2));
  const link = document.createElement('a');
  link.setAttribute('href', jsonContent);
  link.setAttribute('download', `CancerHallmarkRx_Therapies_${Date.now()}.json`);
  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);
  showToast('Therapies exported as JSON', '📥');
}

// ── TAB 4: AI CLINICAL ONCOLOGIST ─────────────────────────
async function runAI() {
  if (!currentProfile) return;

  const btn = document.getElementById('aiRunBtn');
  btn.disabled = true;
  btn.innerHTML = '<span>⏳</span> Synthesizing…';

  document.getElementById('aiPlaceholder').style.display = 'none';
  document.getElementById('aiLoading').style.display     = 'flex';
  document.getElementById('aiResponse').style.display    = 'none';

  const active = currentProfile.hallmarks
    .filter(h => h.hits.length > 0)
    .sort((a, b) => b.score - a.score);

  const variantStr = Object.entries(currentProfile.detectedVariants || {}).map(([g, v]) => `${g} ${v.join('/')}`).join(', ') || 'none specified';
  const profileSummary = active.map(h => 
    `- ${h.name} (${h.pct}% activation, matched genes: ${h.hits.join(', ')}; FDR q=${h.q_display})`
  ).join('\n');

  const prompt = `You are a clinical oncologist and cancer biologist. Analyze the following cancer hallmark profile from CancerHallmarkRx (Hanahan 2022 framework) and provide a structured clinical interpretation.

GENE INPUT: ${currentProfile.inputGenes.join(', ')}
MATCHED GENES: ${currentProfile.matched.join(', ')}
PREDICTED ARCHETYPE: ${currentProfile.predictedCancer}
DETECTED VARIANTS: ${variantStr}

ACTIVATED HALLMARKS (${active.length}/14):
${profileSummary}

Please provide:
### 1. OVERALL CANCER SIGNATURE & ONCOGENIC DRIVERS
### 2. TOP ACTIONABLE THERAPEUTIC PRIORITIES (FDA APPROVED)
### 3. SYNTHETIC LETHALITY & COMBINATION RATIONALE
### 4. BIOMARKER & GENOMIC STABILITY IMPLICATIONS
### 5. MECHANISMS OF RESISTANCE & PATHWAY CROSS-TALK
### 6. CLINICAL RESEARCH & CLINICAL TRIAL DIRECTIONS

Use precise oncology terminology. Use exactly the six ### sections above, with no extra sections, no #### sub-headings and no tables, and put any statistical significance comments inside section 1. Keep the whole report under about 900 words. Report statistical significance honestly: hallmarks with FDR q >= 0.05 are not statistically significant and must not be presented as confirmed activation. Mention a variant-specific drug only if the matching variant was detected. This is a research tool; do not give treatment instructions. The input lists altered genes without stating whether they are lost, amplified or mutated, so do not assume loss of function or amplification unless a specific variant is given; use wording such as "if loss-of-function".`;

  try {
    const fd = new FormData();
    fd.append('prompt', prompt);
    fd.append('genes', JSON.stringify(currentProfile.inputGenes));
    fd.append('hallmarks', JSON.stringify(active));
    fd.append('drugs', JSON.stringify(currentDrugsList));

    const response = await fetch('ai_interpret.php', { method: 'POST', body: fd });
    const data = await response.json();

    if (data.error) throw new Error(data.error);

    const text = data.result || 'No response received.';
    
    // Update Subtitle with source info
    const subStatus = document.getElementById('aiSubtitleStatus');
    if (data.source === 'gemini_api') {
      subStatus.innerHTML = `🟢 Cloud AI Engine: <strong>${data.model}</strong>`;
    } else {
      subStatus.innerHTML = `🛡️ <strong>High-Precision Oncology Bio-Informatics Knowledge Engine</strong>`;
    }

    document.getElementById('aiLoading').style.display = 'none';
    const respEl = document.getElementById('aiResponse');
    respEl.style.display = 'block';

    // Format Markdown into clean HTML
    respEl.innerHTML = formatMarkdownReport(text);

    document.getElementById('aiCopyBtn').style.display = 'inline-flex';
    document.getElementById('aiPrintBtn').style.display = 'inline-flex';
    showToast('Clinical interpretation generated', '🧠');

  } catch (err) {
    document.getElementById('aiLoading').style.display = 'none';
    const respEl = document.getElementById('aiResponse');
    respEl.style.display = 'block';
    respEl.innerHTML = `
      <div style="background:rgba(255, 77, 109, 0.1);border:1px solid rgba(255, 77, 109, 0.3);color:#ff6b84;padding:16px 20px;border-radius:10px;">
        <strong>⚠️ Clinical Engine Notice:</strong> ${err.message}<br><br>
        <span style="font-size:12px;color:var(--text-muted)">
          Ensure XAMPP Apache is running. The built-in offline engine will automatically assist when network access is restored.
        </span>
      </div>
    `;
  } finally {
    btn.disabled = false;
    btn.innerHTML = '<span>🔄</span> Regenerate';
  }
}

function formatMarkdownReport(raw) {
  return raw
    .replace(/^#### (.*$)/gim, '<h4>$1</h4>')
    .replace(/^### (.*$)/gim, '<h3><span>🧬</span> $1</h3>')
    .replace(/^## (.*$)/gim, '<h2>$1</h2>')
    .replace(/^# (.*$)/gim, '<h1>$1</h1>')
    .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
    .replace(/\*(.*?)\*/g, '<em>$1</em>')
    .replace(/^> (.*$)/gim, '<blockquote>$1</blockquote>')
    .replace(/^- (.*$)/gim, '<li>$1</li>')
    .replace(/^\d+\. (.*$)/gim, '<li>$1</li>')
    .replace(/\n\n/g, '<br>')
    .replace(/(<li>.*<\/li>)/gms, '<ul>$1</ul>');
}

function copyAIReport() {
  const reportText = document.getElementById('aiResponse').innerText;
  navigator.clipboard.writeText(reportText).then(() => {
    showToast('Report copied to clipboard', '📋');
  });
}

// ── TAB 5: CLINICAL DOSSIER VIEW ──────────────────────────
function renderDossierView(data) {
  let geneStr = data.inputGenes.join(', ');
  if (data.detectedVariants && Object.keys(data.detectedVariants).length > 0) {
    const varArr = [];
    for (const [g, vars] of Object.entries(data.detectedVariants)) {
      varArr.push(`${g} (${vars.join(', ')})`);
    }
    geneStr += ` · Actionable Variants: [ ${varArr.join('; ')} ]`;
  }
  document.getElementById('dossierGenesText').textContent = geneStr;
  document.getElementById('dossierArchetypeText').textContent = data.predictedCancer;

  if (data.tai && document.getElementById('dossierTaiScore')) {
    document.getElementById('dossierTaiScore').textContent = `${data.tai.score} / 100`;
    document.getElementById('dossierTaiTier').textContent = data.tai.tier;
    document.getElementById('dossierTaiSummary').textContent = data.tai.summary;
  }

  const activeHm = data.hallmarks.filter(h => h.hits.length > 0).sort((a, b) => b.score - a.score);
  document.getElementById('dossierHallmarksList').innerHTML = activeHm.map(h => `
    <div style="display:flex;align-items:center;justify-content:space-between;background:var(--surface-1);border:1px solid var(--border-subtle);padding:10px 16px;border-radius:8px;margin-bottom:8px;flex-wrap:wrap;gap:8px;">
      <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
        <span style="font-size:18px;">${h.icon}</span>
        <strong style="color:var(--text-title);">${h.name}</strong>
        <span style="font-size:11px;color:var(--text-dim)">(${h.hits.join(', ')})</span>
        <span class="sig-badge ${h.sig_class || 'sig-none'}">★ ${h.sig_badge} · ${h.sig_label}</span>
      </div>
      <div style="text-align:right;">
        <div style="font-family:var(--font-mono);color:var(--cyan);font-weight:700;">${h.pct}%</div>
        <div style="font-size:10px;font-family:var(--font-mono);color:var(--text-dim);">p = ${h.p_display} · FDR q = ${h.q_display}</div>
      </div>
    </div>
  `).join('');

  const approvedDrugs = currentDrugsList.filter(d => d.status === 'approved' && d.target_match);
  const _noDirect = '<div style="font-size:12px;color:var(--text-muted);padding:10px 4px;">No approved therapy in the database directly targets the input genes or variants. Pathway-level candidates are listed in the Drug Navigator tab.</div>';
  document.getElementById('dossierDrugsList').innerHTML = approvedDrugs.length === 0 ? _noDirect : approvedDrugs.map(d => `
    <div style="display:flex;align-items:center;justify-content:space-between;background:var(--surface-1);border:1px solid var(--border-subtle);padding:12px 18px;border-radius:10px;margin-bottom:10px;box-shadow:var(--shadow-card);">
      <div style="display:flex;flex-direction:column;gap:4px;">
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
          <strong style="color:var(--text-title);font-size:15px;font-family:var(--font-display);font-weight:700;">💊 ${d.name}</strong>
          <span class="target-badge">${d.target}</span>
        </div>
        <div style="font-size:12px;color:var(--text-muted);">${d.cancers}</div>
      </div>
      <span class="status-badge approved" style="flex-shrink:0;">✓ FDA Approved</span>
    </div>
  `).join('');
}

// ── SAVE ANALYSIS (Logged In) ─────────────────────────────
async function saveAnalysis() {
  if (!currentProfile) return;
  const cancerType = document.getElementById('cancerTypeSelect').value;
  const aiReportText = document.getElementById('aiResponse').innerText || '';

  const fd = new FormData();
  fd.append('genes', document.getElementById('geneInput').value);
  fd.append('save', '1');
  fd.append('cancer_type', cancerType);
  fd.append('ai_report', aiReportText);

  try {
    const res = await fetch('analyze.php', { method: 'POST', body: fd });
    const data = await res.json();
    if (data.savedId) {
      const msg = document.getElementById('saveMsg');
      msg.style.display = 'block';
      setTimeout(() => msg.style.display = 'none', 4000);
      showToast('Analysis successfully saved!', '💾');
    }
  } catch (err) {
    showToast('Failed to save analysis: ' + err.message, '⚠️');
  }
}

// ── UI TAB SWITCHING ──────────────────────────────────────
function switchTab(tabId) {
  const tabs = ['overview', 'hallmarks', 'drugs', 'ai', 'dossier'];
  document.querySelectorAll('.tab-btn').forEach((btn, idx) => {
    btn.classList.toggle('active', tabs[idx] === tabId);
  });
  document.querySelectorAll('.tab-content-panel').forEach(p => p.classList.remove('active'));
  document.getElementById('tab-' + tabId).classList.add('active');

  // Trigger chart resize if needed
  if (tabId === 'overview') {
    if (radarChartInst) radarChartInst.resize();
    if (barChartInst) barChartInst.resize();
    if (drugChartInst) drugChartInst.resize();
  }
}

// ── THEME MANAGEMENT (LIGHT / DARK) ───────────────────────
function initTheme() {
  const urlParams = new URLSearchParams(window.location.search);
  const urlTheme = urlParams.get('theme');
  const storedTheme = localStorage.getItem('chrx_theme');
  
  // Default to light theme!
  const theme = urlTheme || storedTheme || 'light';
  applyTheme(theme);
}

function applyTheme(theme) {
  document.documentElement.setAttribute('data-theme', theme);
  localStorage.setItem('chrx_theme', theme);

  const toggleIcon = document.getElementById('themeToggleIcon');
  const toggleText = document.getElementById('themeToggleText');

  if (theme === 'light') {
    if (toggleIcon) toggleIcon.textContent = '🌙';
    if (toggleText) toggleText.textContent = 'Dark Mode';
  } else {
    if (toggleIcon) toggleIcon.textContent = '☀️';
    if (toggleText) toggleText.textContent = 'Light Mode';
  }

  // Re-render Chart.js graphs with the new theme colors if data is loaded
  if (currentProfile && currentProfile.hallmarks) {
    renderCharts(currentProfile.hallmarks);
  }
}

function toggleTheme() {
  const current = document.documentElement.getAttribute('data-theme') || 'light';
  const next = current === 'dark' ? 'light' : 'dark';
  applyTheme(next);
  showToast(`Switched to ${next === 'light' ? 'Light' : 'Dark'} theme`, next === 'light' ? '☀️' : '🌙');
}

// Call initTheme() when DOM is ready
window.addEventListener('DOMContentLoaded', () => {
  initTheme();
  updateGeneCount();
});

function clearAll() {
  document.getElementById('geneInput').value = '';
  updateGeneCount();
  document.getElementById('emptyState').style.display   = 'flex';
  document.getElementById('resultsArea').style.display  = 'none';
  document.getElementById('statsCard').style.display   = 'none';
  if (loggedIn) document.getElementById('savePanel').style.display = 'none';
  
  currentProfile = null;
  currentDrugsList = [];
  if (radarChartInst) radarChartInst.destroy();
  if (barChartInst)   barChartInst.destroy();
  if (drugChartInst)  drugChartInst.destroy();
  radarChartInst = barChartInst = drugChartInst = null;
  showToast('Workspace reset', '🧹');
}

// Toast notification helper
function showToast(message, icon = '✓') {
  const toast = document.getElementById('toastNotice');
  document.getElementById('toastIcon').textContent = icon;
  document.getElementById('toastMessage').textContent = message;
  toast.classList.add('show');
  setTimeout(() => toast.classList.remove('show'), 3500);
}

// Auto-run if preloaded from URL
<?php if ($preloadGenes): ?>
window.addEventListener('load', () => {
  updateGeneCount();
  analyze();
});
<?php endif; ?>
</script>
</body>
</html>
