# CancerHallmarkRx v2 (Precision Edition)

> **Next-Generation Oncogenomics & Clinical Drug Mapper**  
> Built for Translational Cancer Researchers, Oncologists, and Computational Biologists.  
> Based on the canonical **Hanahan & Weinberg (2000, 2011, 2022)** Cancer Hallmarks framework.

---

## 🌟 What's New in Version 2.0 Pro

1. **Ultra-Modern Clinical Glassmorphism Design System**:
   - Deep obsidian dark theme with luminous bio-tech accents (Bio-Cyan, Emerald, Amber, Violet).
   - High-contrast typography (`Outfit`, `Space Grotesk`, `Inter`, `JetBrains Mono`).
   - Animated micro-interactions, pulsing system status badges, and refined glass cards with `backdrop-filter: blur(18px)`.

2. **Expanded Oncology Panel Presets**:
   - 🌸 **Breast Cancer (HER2 / BRCA)**
   - 🫁 **Non-Small Cell Lung Cancer (NSCLC)**
   - 🩺 **Colorectal Carcinoma (CRC / MSI-H)**
   - 🎗️ **Pancreatic Ductal Adenocarcinoma (PDAC)**
   - 🧬 **Ovarian / Prostate Homologous Recombination Deficiency (HRD)**
   - ☀️ **Cutaneous Melanoma (MAPK Active)**

3. **Multi-View Analytics Dashboard**:
   - **Clinical Overview**:
     - Modern Spider Radar Chart (Chart.js 4 with glowing polygons and tooltips).
     - Ranked Horizontal Hallmark Activation Bar Chart.
     - Stacked Drug Coverage Chart (FDA Approved vs. Phase II/III Clinical Trials).
     - Summary Ribbon with Top Activated Hallmark and actionability ratios.
   - **Hallmarks Atlas (14 Hallmarks)**:
     - Filter by All, Active Only, Hanahan 2000, Hanahan 2011, or Hanahan 2022 additions.
     - Hit progress bars, matched gene highlights, and literature citations.
   - **Actionable Drug Navigator**:
     - Real-time live search by drug, target, indication, or hallmark.
     - Filter by FDA Approved vs. Clinical Trial.
     - One-click **Export to CSV** and **Export to JSON**.
   - **AI Clinical Oncologist Interpretation**:
     - Automatic Google Gemini API integration with timeout safeguards.
     - **Built-in High-Precision Oncology Knowledge Engine**: Never hangs or crashes on 503/timeouts! Automatically synthesizes structured tumor board reports with:
       - Executive Cancer Signature & Drivers
       - Top Actionable Therapeutic Priorities
       - Synthetic Lethality & Combination Rationale
       - Biomarker & Genomic Stability Implications
       - Mechanisms of Resistance & Pathway Cross-talk
       - Clinical Research & Clinical Trial Directions
     - One-click **Copy to Clipboard** and **Print / PDF Generation**.
   - **Clinical Dossier Tab**:
     - Standardized one-page summary ready for Molecular Tumor Board presentation.

4. **Complete Dataset Compatibility**:
   - Uses the exact same database (`cancerhallmarkrx`) with 14 Hallmarks, 185 Genes, and 45 FDA-approved / trial drugs.
   - Full persistence for User Accounts, Saved Analyses, and History.

---

## 🚀 How to Run in XAMPP

1. Ensure **Apache** and **MySQL** are running in your **XAMPP Control Panel**.
2. Open your web browser and navigate to:
   ```
   http://localhost/cancerhallmarks_v2/
   ```
3. If setting up on a new computer, open **phpMyAdmin** (`http://localhost/phpmyadmin/`), create a database named `cancerhallmarkrx`, and import `setup.sql`.

---

## 📁 Project Structure

```
c:\xampp\htdocs\cancerhallmarks_v2\
├── config.php          # Database credentials & Gemini API configuration
├── db.php              # PDO Database Connection Manager
├── setup.sql           # Complete MySQL database schema & dataset
├── analyze.php         # Server-side matching & scoring engine
├── ai_interpret.php    # AI Clinical Report generator with offline fallback
├── index.php           # Modern Bio-Informatics Dashboard frontend
├── styles.css          # Ultra-modern clinical dark glassmorphism stylesheet
├── login.php           # User authentication
├── register.php        # User registration
├── history.php         # Archived patient/sample analyses
├── contact.php         # Research inquiries & feedback
├── logout.php          # Session termination
└── README.md           # Documentation
```

---

## 🧬 Scientific Framework & Data Sources

- **Cancer Hallmarks**: Hanahan & Weinberg (*Cell* 2000, 2011); Hanahan (*Cancer Discovery* 2022).
- **Gene Sets**: Broad Institute MSigDB Hallmark Gene Sets.
- **Therapeutics**: FDA Oncology Approvals + NCI Drug Dictionary.
