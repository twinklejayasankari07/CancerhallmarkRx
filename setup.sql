-- ============================================================
-- CancerHallmarkRx Database Setup
-- Data Sources:
--   Genes    : MSigDB Hallmark Gene Sets (Broad Institute)
--   Drugs    : FDA Oncology Approvals + NCI Drug Database
--   Hallmarks: Hanahan & Weinberg 2000, 2011; Hanahan 2022
-- Run this in phpMyAdmin > SQL tab
-- ============================================================


CREATE DATABASE IF NOT EXISTS cancerhallmarkrx CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cancerhallmarkrx;
SET NAMES utf8mb4;

-- ── 1. USERS ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  username   VARCHAR(50)  NOT NULL UNIQUE,
  email      VARCHAR(100) NOT NULL UNIQUE,
  password   VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ── 2. HALLMARKS ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS hallmarks (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  hallmark_key VARCHAR(60) NOT NULL UNIQUE,
  name        VARCHAR(120) NOT NULL,
  short_name  VARCHAR(60)  NOT NULL,
  icon        VARCHAR(10),
  color       VARCHAR(10),
  description TEXT,
  year_added  INT,
  source_ref  VARCHAR(255)
);

-- ── 3. GENES ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS genes (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  symbol      VARCHAR(30) NOT NULL UNIQUE,
  full_name   VARCHAR(200),
  chromosome  VARCHAR(10),
  source      VARCHAR(100) DEFAULT 'MSigDB / Literature'
);

-- ── 4. GENE_HALLMARK (junction) ─────────────────────────────
CREATE TABLE IF NOT EXISTS gene_hallmark (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  gene_id      INT NOT NULL,
  hallmark_id  INT NOT NULL,
  evidence     VARCHAR(50) DEFAULT 'Literature',
  FOREIGN KEY (gene_id)     REFERENCES genes(id)     ON DELETE CASCADE,
  FOREIGN KEY (hallmark_id) REFERENCES hallmarks(id) ON DELETE CASCADE,
  UNIQUE KEY unique_gh (gene_id, hallmark_id)
);

-- ── 5. DRUGS ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS drugs (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(100) NOT NULL,
  target      VARCHAR(150),
  status      ENUM('approved','trial') DEFAULT 'approved',
  cancers     VARCHAR(255),
  source      VARCHAR(100) DEFAULT 'FDA / NCI Drug Database'
);

-- ── 6. DRUG_HALLMARK (junction) ─────────────────────────────
CREATE TABLE IF NOT EXISTS drug_hallmark (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  drug_id     INT NOT NULL,
  hallmark_id INT NOT NULL,
  FOREIGN KEY (drug_id)     REFERENCES drugs(id)     ON DELETE CASCADE,
  FOREIGN KEY (hallmark_id) REFERENCES hallmarks(id) ON DELETE CASCADE,
  UNIQUE KEY unique_dh (drug_id, hallmark_id)
);

-- ── 7. ANALYSES ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS analyses (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  user_id       INT NOT NULL,
  genes_input   TEXT NOT NULL,
  hallmarks_hit INT DEFAULT 0,
  drugs_found   INT DEFAULT 0,
  cancer_type   VARCHAR(100) DEFAULT 'Custom',
  ai_report     TEXT,
  saved_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ── 8. FEEDBACK ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS feedback (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  name         VARCHAR(100),
  email        VARCHAR(100),
  message      TEXT NOT NULL,
  submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- INSERT HALLMARKS (Hanahan & Weinberg 2000, 2011, 2022)
-- ============================================================
INSERT INTO hallmarks (hallmark_key, name, short_name, icon, color, description, year_added, source_ref) VALUES
('sustaining_proliferative_signaling','Sustaining Proliferative Signaling','Proliferative Signaling','⚡','#ff4d6d','Cancer cells acquire the ability to sustain chronic proliferation by deregulating signals that control cell growth and division.',2000,'Hanahan & Weinberg, Cell 2000'),
('evading_growth_suppressors','Evading Growth Suppressors','Growth Suppressor Evasion','🚫','#ff7c2a','Cancer cells evade the action of tumor suppressor proteins that negatively regulate cell proliferation.',2000,'Hanahan & Weinberg, Cell 2000'),
('resisting_cell_death','Resisting Cell Death','Cell Death Resistance','💀','#a855f7','Cancer cells develop strategies to limit or circumvent apoptosis and other cell death programs.',2000,'Hanahan & Weinberg, Cell 2000'),
('enabling_replicative_immortality','Enabling Replicative Immortality','Replicative Immortality','♾️','#f59e0b','Cancer cells acquire unlimited replicative potential by maintaining telomere length and overcoming senescence.',2000,'Hanahan & Weinberg, Cell 2000'),
('inducing_angiogenesis','Inducing / Accessing Vasculature','Angiogenesis','🩸','#ef4444','Tumors induce the formation of new blood vessels to sustain the delivery of nutrients and oxygen.',2000,'Hanahan & Weinberg, Cell 2000'),
('activating_invasion_metastasis','Activating Invasion & Metastasis','Invasion & Metastasis','🗺️','#06b6d4','Cancer cells acquire invasive properties enabling them to spread to distant organs and form metastases.',2000,'Hanahan & Weinberg, Cell 2000'),
('reprogramming_energy_metabolism','Reprogramming Energy Metabolism','Metabolic Reprogramming','⚗️','#10b981','Cancer cells reprogram their metabolism to support continuous cell growth and proliferation (Warburg effect).',2011,'Hanahan & Weinberg, Cell 2011'),
('avoiding_immune_destruction','Avoiding Immune Destruction','Immune Evasion','🛡️','#3b82f6','Cancer cells evade recognition and elimination by the immune system through multiple mechanisms.',2011,'Hanahan & Weinberg, Cell 2011'),
('genome_instability_mutation','Genome Instability & Mutation','Genome Instability','🔀','#f97316','Cancer cells exhibit increased mutation rates that accelerate the acquisition of cancer hallmark capabilities.',2011,'Hanahan & Weinberg, Cell 2011'),
('tumor_promoting_inflammation','Tumor-Promoting Inflammation','Tumor Inflammation','🔥','#dc2626','Inflammatory cells and mediators in the tumor microenvironment contribute to tumor progression.',2011,'Hanahan & Weinberg, Cell 2011'),
('phenotypic_plasticity','Unlocking Phenotypic Plasticity','Phenotypic Plasticity','🔄','#8b5cf6','Cancer cells reprogram their differentiation state to generate cancer stem cell phenotypes.',2022,'Hanahan, Cancer Discovery 2022'),
('nonmutational_epigenetic','Nonmutational Epigenetic Reprogramming','Epigenetic Reprogramming','🧵','#0ea5e9','Cancer cells reprogram their epigenome to alter gene expression without DNA sequence changes.',2022,'Hanahan, Cancer Discovery 2022'),
('polymorphic_microbiome','Polymorphic Microbiomes','Tumor Microbiome','🦠','#84cc16','The microbiome within tumors and the broader host influences tumor development and therapy response.',2022,'Hanahan, Cancer Discovery 2022'),
('senescent_cells','Senescent Cells','Senescent Cells','🕰️','#a16207','Senescent cells in the tumor microenvironment secrete factors that promote cancer progression (SASP).',2022,'Hanahan, Cancer Discovery 2022');

-- ============================================================
-- INSERT GENES (MSigDB Hallmark Gene Sets + Literature)
-- ============================================================
INSERT INTO genes (symbol, full_name, source) VALUES
-- Proliferative Signaling
('EGFR','Epidermal Growth Factor Receptor','MSigDB / Hanahan 2022'),
('KRAS','Kirsten Rat Sarcoma Viral Proto-Oncogene','MSigDB / Hanahan 2022'),
('NRAS','Neuroblastoma RAS Viral Proto-Oncogene','MSigDB'),
('HRAS','Harvey Rat Sarcoma Viral Proto-Oncogene','MSigDB'),
('BRAF','B-Raf Proto-Oncogene','MSigDB'),
('MAP2K1','Mitogen-Activated Protein Kinase Kinase 1','MSigDB'),
('MAP2K2','Mitogen-Activated Protein Kinase Kinase 2','MSigDB'),
('PIK3CA','Phosphatidylinositol-4,5-Bisphosphate 3-Kinase Catalytic Subunit Alpha','MSigDB'),
('AKT1','AKT Serine/Threonine Kinase 1','MSigDB'),
('MTOR','Mechanistic Target Of Rapamycin Kinase','MSigDB'),
('RET','Ret Proto-Oncogene','MSigDB'),
('MET','MET Proto-Oncogene','MSigDB'),
('FLT3','FMS Related Receptor Tyrosine Kinase 3','MSigDB'),
('KIT','KIT Proto-Oncogene Receptor Tyrosine Kinase','MSigDB'),
('PDGFRA','Platelet Derived Growth Factor Receptor Alpha','MSigDB'),
('PDGFRB','Platelet Derived Growth Factor Receptor Beta','MSigDB'),
('FGFR1','Fibroblast Growth Factor Receptor 1','MSigDB'),
('FGFR2','Fibroblast Growth Factor Receptor 2','MSigDB'),
('FGFR3','Fibroblast Growth Factor Receptor 3','MSigDB'),
('FGFR4','Fibroblast Growth Factor Receptor 4','MSigDB'),
('ALK','ALK Receptor Tyrosine Kinase','MSigDB'),
('ROS1','ROS Proto-Oncogene 1','MSigDB'),
('ERBB2','Erb-B2 Receptor Tyrosine Kinase 2 (HER2)','MSigDB'),
('ERBB3','Erb-B2 Receptor Tyrosine Kinase 3','MSigDB'),
('IGF1R','Insulin Like Growth Factor 1 Receptor','MSigDB'),
('JAK1','Janus Kinase 1','MSigDB'),
('JAK2','Janus Kinase 2','MSigDB'),
('STAT3','Signal Transducer And Activator Of Transcription 3','MSigDB'),
('STAT5A','Signal Transducer And Activator Of Transcription 5A','MSigDB'),
('GRB2','Growth Factor Receptor Bound Protein 2','MSigDB'),
('SOS1','SOS Ras/Rac Guanine Nucleotide Exchange Factor 1','MSigDB'),
('RAF1','Raf-1 Proto-Oncogene','MSigDB'),
('INSR','Insulin Receptor','MSigDB'),
-- Growth Suppressors
('TP53','Tumor Protein P53','MSigDB / COSMIC'),
('RB1','RB Transcriptional Corepressor 1','MSigDB / COSMIC'),
('CDKN2A','Cyclin Dependent Kinase Inhibitor 2A','MSigDB'),
('CDKN2B','Cyclin Dependent Kinase Inhibitor 2B','MSigDB'),
('CDKN1A','Cyclin Dependent Kinase Inhibitor 1A (p21)','MSigDB'),
('CDKN1B','Cyclin Dependent Kinase Inhibitor 1B (p27)','MSigDB'),
('PTEN','Phosphatase And Tensin Homolog','MSigDB / COSMIC'),
('NF1','Neurofibromin 1','MSigDB'),
('NF2','Neurofibromin 2','MSigDB'),
('APC','APC Regulator Of WNT Signaling Pathway','MSigDB / COSMIC'),
('VHL','Von Hippel-Lindau Tumor Suppressor','MSigDB'),
('SMAD4','SMAD Family Member 4','MSigDB'),
('SMAD2','SMAD Family Member 2','MSigDB'),
('TGFBR1','Transforming Growth Factor Beta Receptor 1','MSigDB'),
('TGFBR2','Transforming Growth Factor Beta Receptor 2','MSigDB'),
('TGFB1','Transforming Growth Factor Beta 1','MSigDB'),
('BRCA1','BRCA1 DNA Repair Associated','MSigDB / COSMIC'),
('BRCA2','BRCA2 DNA Repair Associated','MSigDB / COSMIC'),
('ARID1A','AT-Rich Interaction Domain 1A','MSigDB'),
('ATM','ATM Serine/Threonine Kinase','MSigDB / COSMIC'),
-- Cell Death Resistance
('BCL2','BCL2 Apoptosis Regulator','MSigDB'),
('BCL2L1','BCL2 Like 1 (BCL-XL)','MSigDB'),
('BCL2L2','BCL2 Like 2','MSigDB'),
('MCL1','MCL1 Apoptosis Regulator','MSigDB'),
('BAX','BCL2 Associated X Apoptosis Regulator','MSigDB'),
('BAK1','BCL2 Antagonist/Killer 1','MSigDB'),
('SURVIVIN','Survivin (BIRC5)','MSigDB'),
('BIRC5','Baculoviral IAP Repeat Containing 5','MSigDB'),
('XIAP','X-Linked Inhibitor Of Apoptosis','MSigDB'),
('CASP3','Caspase 3','MSigDB'),
('CASP8','Caspase 8','MSigDB'),
('CASP9','Caspase 9','MSigDB'),
('FAS','Fas Cell Surface Death Receptor','MSigDB'),
('CYCS','Cytochrome C Somatic','MSigDB'),
-- Replicative Immortality
('TERT','Telomerase Reverse Transcriptase','MSigDB / COSMIC'),
('TERC','Telomerase RNA Component','MSigDB'),
('DKC1','Dyskerin Pseudouridine Synthase 1','MSigDB'),
('TINF2','TERF1 Interacting Nuclear Factor 2','MSigDB'),
('POT1','Protection Of Telomeres 1','MSigDB'),
('ATRX','ATRX Chromatin Remodeler','MSigDB'),
('DAXX','Death Domain Associated Protein','MSigDB'),
('RAD51','RAD51 Recombinase','MSigDB'),
('TNKS','Tankyrase','MSigDB'),
('TNKS2','Tankyrase 2','MSigDB'),
('TERF1','Telomeric Repeat Binding Factor 1','MSigDB'),
('TERF2','Telomeric Repeat Binding Factor 2','MSigDB'),
('RTEL1','Regulator Of Telomere Elongation Helicase 1','MSigDB'),
-- Angiogenesis
('VEGFA','Vascular Endothelial Growth Factor A','MSigDB'),
('VEGFB','Vascular Endothelial Growth Factor B','MSigDB'),
('VEGFC','Vascular Endothelial Growth Factor C','MSigDB'),
('VEGFD','Vascular Endothelial Growth Factor D','MSigDB'),
('KDR','Kinase Insert Domain Receptor (VEGFR2)','MSigDB'),
('FLT1','Fms Related Receptor Tyrosine Kinase 1 (VEGFR1)','MSigDB'),
('FLT4','Fms Related Receptor Tyrosine Kinase 4 (VEGFR3)','MSigDB'),
('ANGPT1','Angiopoietin 1','MSigDB'),
('ANGPT2','Angiopoietin 2','MSigDB'),
('TEK','TEK Receptor Tyrosine Kinase (TIE2)','MSigDB'),
('HIF1A','Hypoxia Inducible Factor 1 Subunit Alpha','MSigDB'),
('EPAS1','Endothelial PAS Domain Protein 1 (HIF2A)','MSigDB'),
('NRP1','Neuropilin 1','MSigDB'),
('NRP2','Neuropilin 2','MSigDB'),
('FGF2','Fibroblast Growth Factor 2','MSigDB'),
('NOTCH1','Notch Receptor 1','MSigDB'),
('DLL4','Delta Like Canonical Notch Ligand 4','MSigDB'),
-- Invasion & Metastasis
('CDH1','Cadherin 1 (E-Cadherin)','MSigDB'),
('CDH2','Cadherin 2 (N-Cadherin)','MSigDB'),
('VIM','Vimentin','MSigDB'),
('FN1','Fibronectin 1','MSigDB'),
('TWIST1','Twist Family BHLH Transcription Factor 1','MSigDB'),
('TWIST2','Twist Family BHLH Transcription Factor 2','MSigDB'),
('SNAI1','Snail Family Transcriptional Repressor 1','MSigDB'),
('SNAI2','Snail Family Transcriptional Repressor 2','MSigDB'),
('ZEB1','Zinc Finger E-Box Binding Homeobox 1','MSigDB'),
('ZEB2','Zinc Finger E-Box Binding Homeobox 2','MSigDB'),
('MMP2','Matrix Metallopeptidase 2','MSigDB'),
('MMP9','Matrix Metallopeptidase 9','MSigDB'),
('MMP3','Matrix Metallopeptidase 3','MSigDB'),
('MMP14','Matrix Metallopeptidase 14','MSigDB'),
('CTNNB1','Catenin Beta 1','MSigDB'),
('WNT5A','Wnt Family Member 5A','MSigDB'),
('RAC1','Rac Family Small GTPase 1','MSigDB'),
('RHOA','Ras Homolog Family Member A','MSigDB'),
('CDC42','Cell Division Cycle 42','MSigDB'),
('SRC','SRC Proto-Oncogene','MSigDB'),
('AXL','AXL Receptor Tyrosine Kinase','MSigDB'),
('TIAM1','TIAM Rac1 Associated GEF 1','MSigDB'),
('S100A4','S100 Calcium Binding Protein A4','MSigDB'),
('FAK1','PTK2 Protein Tyrosine Kinase 2','MSigDB'),
-- Metabolic Reprogramming
('IDH1','Isocitrate Dehydrogenase 1','MSigDB / COSMIC'),
('IDH2','Isocitrate Dehydrogenase 2','MSigDB / COSMIC'),
('IDH3A','Isocitrate Dehydrogenase 3 Alpha','MSigDB'),
('G6PD','Glucose-6-Phosphate Dehydrogenase','MSigDB'),
('PKM','Pyruvate Kinase M1/2','MSigDB'),
('LDHA','Lactate Dehydrogenase A','MSigDB'),
('LDHB','Lactate Dehydrogenase B','MSigDB'),
('HK2','Hexokinase 2','MSigDB'),
('GLUT1','Glucose Transporter 1 (SLC2A1)','MSigDB'),
('SLC2A1','Solute Carrier Family 2 Member 1','MSigDB'),
('FASN','Fatty Acid Synthase','MSigDB'),
('ACLY','ATP Citrate Lyase','MSigDB'),
('GLS','Glutaminase','MSigDB'),
('GLS2','Glutaminase 2','MSigDB'),
('SDHA','Succinate Dehydrogenase Complex Subunit A','MSigDB'),
('SDHB','Succinate Dehydrogenase Complex Subunit B','MSigDB'),
('FH','Fumarate Hydratase','MSigDB'),
('CS','Citrate Synthase','MSigDB'),
('PRKAA1','Protein Kinase AMP-Activated Catalytic Subunit Alpha 1','MSigDB'),
('MYC','MYC Proto-Oncogene','MSigDB / COSMIC'),
-- Immune Evasion
('CD274','CD274 Molecule (PD-L1)','MSigDB'),
('PDCD1LG2','Programmed Cell Death 1 Ligand 2 (PD-L2)','MSigDB'),
('CTLA4','Cytotoxic T-Lymphocyte Associated Protein 4','MSigDB'),
('LAG3','Lymphocyte Activating Gene 3','MSigDB'),
('TIM3','HAVCR2 (TIM-3)','MSigDB'),
('TIGIT','T Cell Immunoreceptor With Ig And ITIM Domains','MSigDB'),
('HAVCR2','Hepatitis A Virus Cellular Receptor 2','MSigDB'),
('CD80','CD80 Molecule','MSigDB'),
('CD86','CD86 Molecule','MSigDB'),
('CD28','CD28 Molecule','MSigDB'),
('B2M','Beta-2-Microglobulin','MSigDB'),
('TAP1','Transporter 1 ATP Binding Cassette Subfamily B','MSigDB'),
('TAP2','Transporter 2 ATP Binding Cassette Subfamily B','MSigDB'),
('IDO1','Indoleamine 2,3-Dioxygenase 1','MSigDB'),
('IDO2','Indoleamine 2,3-Dioxygenase 2','MSigDB'),
('TDO2','Tryptophan 2,3-Dioxygenase','MSigDB'),
('CD47','CD47 Molecule','MSigDB'),
('SIRPA','Signal Regulatory Protein Alpha','MSigDB'),
('FOXP3','Forkhead Box P3','MSigDB'),
('IL10','Interleukin 10','MSigDB'),
('CSF1R','Colony Stimulating Factor 1 Receptor','MSigDB'),
-- Genome Instability
('MLH1','MutL Homolog 1','MSigDB / COSMIC'),
('MSH2','MutS Homolog 2','MSigDB'),
('MSH6','MutS Homolog 6','MSigDB'),
('PMS2','PMS1 Homolog 2','MSigDB'),
('ATR','ATR Serine/Threonine Kinase','MSigDB'),
('CHEK1','Checkpoint Kinase 1','MSigDB'),
('CHEK2','Checkpoint Kinase 2','MSigDB'),
('PALB2','Partner And Localizer Of BRCA2','MSigDB'),
('FANCA','Fanconi Anemia Complementation Group A','MSigDB'),
('FANCC','Fanconi Anemia Complementation Group C','MSigDB'),
('RAD51C','RAD51 Paralog C','MSigDB'),
('NBN','Nibrin','MSigDB'),
('MRE11','MRE11 Homolog','MSigDB'),
('ERCC2','ERCC Excision Repair 2','MSigDB'),
('XPC','XPC Complex Subunit','MSigDB'),
('POLE','DNA Polymerase Epsilon','MSigDB'),
('POLD1','DNA Polymerase Delta 1','MSigDB'),
('CDK12','Cyclin Dependent Kinase 12','MSigDB'),
('SMARCA4','SWI/SNF Related Matrix Associated Actin Dependent Regulator','MSigDB'),
-- Tumor Inflammation
('IL6','Interleukin 6','MSigDB'),
('IL6R','Interleukin 6 Receptor','MSigDB'),
('IL6ST','Interleukin 6 Signal Transducer','MSigDB'),
('IL1B','Interleukin 1 Beta','MSigDB'),
('TNF','Tumor Necrosis Factor','MSigDB'),
('TNFRSF1A','TNF Receptor Superfamily Member 1A','MSigDB'),
('NFkB1','Nuclear Factor Kappa B Subunit 1','MSigDB'),
('RELA','RELA Proto-Oncogene NF-KB Subunit','MSigDB'),
('COX2','Cyclooxygenase 2 (PTGS2)','MSigDB'),
('PTGS2','Prostaglandin-Endoperoxide Synthase 2','MSigDB'),
('IL8','Interleukin 8 (CXCL8)','MSigDB'),
('CXCL8','C-X-C Motif Chemokine Ligand 8','MSigDB'),
('CXCR1','C-X-C Motif Chemokine Receptor 1','MSigDB'),
('CXCR2','C-X-C Motif Chemokine Receptor 2','MSigDB'),
('CCL2','C-C Motif Chemokine Ligand 2','MSigDB'),
('CCL5','C-C Motif Chemokine Ligand 5','MSigDB'),
('CSF1','Colony Stimulating Factor 1','MSigDB'),
('NLRP3','NLR Family Pyrin Domain Containing 3','MSigDB'),
('IL18','Interleukin 18','MSigDB'),
-- Phenotypic Plasticity
('OCT4','POU Class 5 Homeobox 1 (POU5F1)','MSigDB / Literature'),
('SOX2','SRY-Box Transcription Factor 2','MSigDB'),
('NANOG','Nanog Homeobox','MSigDB'),
('KLF4','Kruppel Like Factor 4','MSigDB'),
('ALDH1A1','Aldehyde Dehydrogenase 1 Family Member A1','MSigDB'),
('CD44','CD44 Molecule','MSigDB'),
('CD133','Prominin 1 (PROM1)','MSigDB'),
('PROM1','Prominin 1','MSigDB'),
('BMI1','BMI1 Proto-Oncogene','MSigDB'),
('EZH2','Enhancer Of Zeste 2 Polycomb Repressive Complex 2 Subunit','MSigDB'),
('DNMT3A','DNA Methyltransferase 3 Alpha','MSigDB / COSMIC'),
('TET2','Tet Methylcytosine Dioxygenase 2','MSigDB'),
('SIRT1','Sirtuin 1','MSigDB'),
('NOTCH2','Notch Receptor 2','MSigDB'),
('WNT1','Wnt Family Member 1','MSigDB'),
('LGR5','Leucine Rich Repeat Containing G Protein-Coupled Receptor 5','MSigDB'),
('EPCAM','Epithelial Cell Adhesion Molecule','MSigDB'),
-- Epigenetic Reprogramming
('EZH1','Enhancer Of Zeste 1','MSigDB'),
('DNMT1','DNA Methyltransferase 1','MSigDB'),
('DNMT3B','DNA Methyltransferase 3 Beta','MSigDB'),
('TET1','Tet Methylcytosine Dioxygenase 1','MSigDB'),
('KDM5C','Lysine Demethylase 5C','MSigDB'),
('KDM6A','Lysine Demethylase 6A','MSigDB'),
('HDAC1','Histone Deacetylase 1','MSigDB'),
('HDAC2','Histone Deacetylase 2','MSigDB'),
('HDAC3','Histone Deacetylase 3','MSigDB'),
('KAT2A','Lysine Acetyltransferase 2A','MSigDB'),
('CREBBP','CREB Binding Protein','MSigDB'),
('EP300','E1A Binding Protein P300','MSigDB'),
('SMARCB1','SWI/SNF Related Matrix Associated Actin Dependent Regulator B1','MSigDB'),
('MLL','KMT2A Lysine Methyltransferase 2A','MSigDB'),
('MLL2','KMT2D Lysine Methyltransferase 2D','MSigDB'),
('DOT1L','DOT1 Like Histone Lysine Methyltransferase','MSigDB'),
('SETD2','SET Domain Containing 2','MSigDB'),
('ASXL1','ASXL Transcriptional Regulator 1','MSigDB'),
-- Microbiome
('TLR1','Toll Like Receptor 1','MSigDB / Literature'),
('TLR2','Toll Like Receptor 2','MSigDB'),
('TLR4','Toll Like Receptor 4','MSigDB'),
('TLR5','Toll Like Receptor 5','MSigDB'),
('TLR9','Toll Like Receptor 9','MSigDB'),
('MYD88','MYD88 Innate Immune Signal Transduction Adaptor','MSigDB'),
('CASP1','Caspase 1','MSigDB'),
('HMGA2','High Mobility Group AT-Hook 2','MSigDB'),
('CXCL16','C-X-C Motif Chemokine Ligand 16','MSigDB'),
('CXCR6','C-X-C Motif Chemokine Receptor 6','MSigDB'),
-- Senescent Cells
('LMNB1','Lamin B1','MSigDB / Literature'),
('HMGB1','High Mobility Group Box 1','MSigDB'),
('PAI1','SERPINE1 Plasminogen Activator Inhibitor 1','MSigDB'),
('SERPINE1','Serpin Family E Member 1','MSigDB'),
('MDM2','MDM2 Proto-Oncogene','MSigDB'),
('GDF15','Growth Differentiation Factor 15','MSigDB'),
('IGFBP7','Insulin Like Growth Factor Binding Protein 7','MSigDB'),
('CXCL1','C-X-C Motif Chemokine Ligand 1','MSigDB');

-- ============================================================
-- GENE_HALLMARK MAPPINGS
-- ============================================================
INSERT INTO gene_hallmark (gene_id, hallmark_id)
SELECT g.id, h.id FROM genes g, hallmarks h
WHERE g.symbol IN ('EGFR','KRAS','NRAS','HRAS','BRAF','MAP2K1','MAP2K2','PIK3CA','AKT1','MTOR','RET','MET','FLT3','KIT','PDGFRA','PDGFRB','FGFR1','FGFR2','FGFR3','FGFR4','ALK','ROS1','ERBB2','ERBB3','IGF1R','JAK1','JAK2','STAT3','STAT5A','GRB2','SOS1','RAF1','INSR')
AND h.hallmark_key = 'sustaining_proliferative_signaling';

INSERT INTO gene_hallmark (gene_id, hallmark_id)
SELECT g.id, h.id FROM genes g, hallmarks h
WHERE g.symbol IN ('TP53','RB1','CDKN2A','CDKN2B','CDKN1A','CDKN1B','PTEN','NF1','NF2','APC','VHL','SMAD4','SMAD2','TGFBR1','TGFBR2','TGFB1','BRCA1','BRCA2','ARID1A','ATM')
AND h.hallmark_key = 'evading_growth_suppressors';

INSERT INTO gene_hallmark (gene_id, hallmark_id)
SELECT g.id, h.id FROM genes g, hallmarks h
WHERE g.symbol IN ('BCL2','BCL2L1','BCL2L2','MCL1','BAX','BAK1','SURVIVIN','BIRC5','XIAP','CASP3','CASP8','CASP9','FAS','CYCS','TP53')
AND h.hallmark_key = 'resisting_cell_death';

INSERT INTO gene_hallmark (gene_id, hallmark_id)
SELECT g.id, h.id FROM genes g, hallmarks h
WHERE g.symbol IN ('TERT','TERC','DKC1','TINF2','POT1','ATRX','DAXX','RAD51','TNKS','TNKS2','TERF1','TERF2','RTEL1','BRCA2')
AND h.hallmark_key = 'enabling_replicative_immortality';

INSERT INTO gene_hallmark (gene_id, hallmark_id)
SELECT g.id, h.id FROM genes g, hallmarks h
WHERE g.symbol IN ('VEGFA','VEGFB','VEGFC','VEGFD','KDR','FLT1','FLT4','ANGPT1','ANGPT2','TEK','HIF1A','EPAS1','NRP1','NRP2','FGF2','FGFR1','NOTCH1','DLL4','PDGFRA','PDGFRB')
AND h.hallmark_key = 'inducing_angiogenesis';

INSERT INTO gene_hallmark (gene_id, hallmark_id)
SELECT g.id, h.id FROM genes g, hallmarks h
WHERE g.symbol IN ('CDH1','CDH2','VIM','FN1','TWIST1','TWIST2','SNAI1','SNAI2','ZEB1','ZEB2','MMP2','MMP9','MMP3','MMP14','CTNNB1','WNT5A','RAC1','RHOA','CDC42','SRC','MET','AXL','TIAM1','S100A4','FAK1')
AND h.hallmark_key = 'activating_invasion_metastasis';

INSERT INTO gene_hallmark (gene_id, hallmark_id)
SELECT g.id, h.id FROM genes g, hallmarks h
WHERE g.symbol IN ('IDH1','IDH2','IDH3A','G6PD','PKM','LDHA','LDHB','HK2','GLUT1','SLC2A1','FASN','ACLY','GLS','GLS2','SDHA','SDHB','FH','CS','PRKAA1','MYC','MTOR')
AND h.hallmark_key = 'reprogramming_energy_metabolism';

INSERT INTO gene_hallmark (gene_id, hallmark_id)
SELECT g.id, h.id FROM genes g, hallmarks h
WHERE g.symbol IN ('CD274','PDCD1LG2','CTLA4','LAG3','TIM3','TIGIT','HAVCR2','CD80','CD86','CD28','B2M','TAP1','TAP2','IDO1','IDO2','TDO2','CD47','SIRPA','FOXP3','IL10','TGFB1','CSF1R')
AND h.hallmark_key = 'avoiding_immune_destruction';

INSERT INTO gene_hallmark (gene_id, hallmark_id)
SELECT g.id, h.id FROM genes g, hallmarks h
WHERE g.symbol IN ('BRCA1','BRCA2','MLH1','MSH2','MSH6','PMS2','ATM','ATR','CHEK1','CHEK2','RAD51','PALB2','FANCA','FANCC','RAD51C','NBN','MRE11','ERCC2','XPC','POLE','POLD1','CDK12','ARID1A','SMARCA4')
AND h.hallmark_key = 'genome_instability_mutation';

INSERT INTO gene_hallmark (gene_id, hallmark_id)
SELECT g.id, h.id FROM genes g, hallmarks h
WHERE g.symbol IN ('IL6','IL6R','IL6ST','IL1B','TNF','TNFRSF1A','STAT3','NFkB1','RELA','COX2','PTGS2','IL8','CXCL8','CXCR1','CXCR2','IL10','TGFB1','CCL2','CCL5','CSF1','CSF1R','NLRP3','IL18')
AND h.hallmark_key = 'tumor_promoting_inflammation';

INSERT INTO gene_hallmark (gene_id, hallmark_id)
SELECT g.id, h.id FROM genes g, hallmarks h
WHERE g.symbol IN ('OCT4','SOX2','NANOG','KLF4','MYC','ALDH1A1','CD44','CD133','PROM1','BMI1','EZH2','DNMT3A','TET2','SIRT1','NOTCH1','NOTCH2','WNT1','LGR5','EPCAM','ZEB1')
AND h.hallmark_key = 'phenotypic_plasticity';

INSERT INTO gene_hallmark (gene_id, hallmark_id)
SELECT g.id, h.id FROM genes g, hallmarks h
WHERE g.symbol IN ('EZH2','EZH1','DNMT1','DNMT3A','DNMT3B','TET1','TET2','KDM5C','KDM6A','HDAC1','HDAC2','HDAC3','KAT2A','CREBBP','EP300','SMARCA4','SMARCB1','ARID1A','MLL','MLL2','DOT1L','SETD2','ASXL1')
AND h.hallmark_key = 'nonmutational_epigenetic';

INSERT INTO gene_hallmark (gene_id, hallmark_id)
SELECT g.id, h.id FROM genes g, hallmarks h
WHERE g.symbol IN ('TLR1','TLR2','TLR4','TLR5','TLR9','MYD88','NLRP3','CASP1','IL18','STAT3','NFkB1','HMGA2','CD44','CD47','CXCL16','CXCR6','IDO1')
AND h.hallmark_key = 'polymorphic_microbiome';

INSERT INTO gene_hallmark (gene_id, hallmark_id)
SELECT g.id, h.id FROM genes g, hallmarks h
WHERE g.symbol IN ('CDKN1A','CDKN2A','TP53','RB1','LMNB1','HMGB1','IL6','IL8','CXCL1','CXCL8','MMP3','MMP9','PAI1','SERPINE1','BCL2','BCL2L1','MDM2','GDF15','IGFBP7')
AND h.hallmark_key = 'senescent_cells';

-- ============================================================
-- INSERT DRUGS (FDA / NCI Drug Database)
-- ============================================================
INSERT INTO drugs (name, target, status, cancers, source) VALUES
-- Proliferative Signaling
('Erlotinib','EGFR','approved','NSCLC, Pancreatic','FDA NCI Drug Database'),
('Osimertinib','EGFR (T790M)','approved','NSCLC','FDA NCI Drug Database'),
('Gefitinib','EGFR','approved','NSCLC','FDA NCI Drug Database'),
('Vemurafenib','BRAF V600E','approved','Melanoma','FDA NCI Drug Database'),
('Dabrafenib','BRAF V600E','approved','Melanoma, NSCLC, Thyroid','FDA NCI Drug Database'),
('Sotorasib','KRAS G12C','approved','NSCLC','FDA NCI Drug Database'),
('Adagrasib','KRAS G12C','approved','NSCLC, CRC','FDA NCI Drug Database'),
('Trastuzumab','ERBB2/HER2','approved','Breast, Gastric','FDA NCI Drug Database'),
('Imatinib','BCR-ABL, KIT, PDGFR','approved','CML, GIST','FDA NCI Drug Database'),
('Crizotinib','ALK, MET, ROS1','approved','NSCLC','FDA NCI Drug Database'),
-- Growth Suppressors
('Palbociclib','CDK4/6','approved','Breast (HR+/HER2-)','FDA NCI Drug Database'),
('Ribociclib','CDK4/6','approved','Breast (HR+/HER2-)','FDA NCI Drug Database'),
('Abemaciclib','CDK4/6','approved','Breast (HR+/HER2-)','FDA NCI Drug Database'),
('Olaparib','PARP (BRCA mutated)','approved','Breast, Ovarian, Prostate','FDA NCI Drug Database'),
('Niraparib','PARP (BRCA mutated)','approved','Ovarian','FDA NCI Drug Database'),
('AMG232 (MDM2i)','MDM2-TP53','trial','Solid tumors','ClinicalTrials.gov'),
-- Cell Death Resistance
('Venetoclax','BCL2','approved','CLL, AML','FDA NCI Drug Database'),
('Navitoclax','BCL2/BCL-XL','trial','Hematologic malignancies','ClinicalTrials.gov'),
('Obatoclax','BCL2 family','trial','Multiple cancers','ClinicalTrials.gov'),
-- Replicative Immortality
('BIBR1532','Telomerase (TERT)','trial','Solid tumors','ClinicalTrials.gov'),
('Imetelstat','Telomerase RNA','trial','MDS, Myelofibrosis','ClinicalTrials.gov'),
-- Angiogenesis
('Bevacizumab','VEGF-A','approved','CRC, Lung, Glioblastoma, Renal','FDA NCI Drug Database'),
('Sunitinib','VEGFR, PDGFR, KIT','approved','RCC, GIST, pNET','FDA NCI Drug Database'),
('Sorafenib','RAF, VEGFR, PDGFR','approved','HCC, Thyroid, RCC','FDA NCI Drug Database'),
('Pazopanib','VEGFR, PDGFR, KIT','approved','RCC, Sarcoma','FDA NCI Drug Database'),
('Axitinib','VEGFR 1-3','approved','RCC','FDA NCI Drug Database'),
('Ramucirumab','VEGFR-2','approved','Gastric, NSCLC, HCC, CRC','FDA NCI Drug Database'),
-- Invasion & Metastasis
('Tepotinib','MET','approved','NSCLC (MET ex14)','FDA NCI Drug Database'),
('Capmatinib','MET','approved','NSCLC (MET ex14)','FDA NCI Drug Database'),
('Bemcentinib','AXL','trial','Multiple cancers','ClinicalTrials.gov'),
-- Metabolic Reprogramming
('Ivosidenib','IDH1 R132','approved','AML, Cholangiocarcinoma','FDA NCI Drug Database'),
('Enasidenib','IDH2 R140/R172','approved','AML','FDA NCI Drug Database'),
('Olutasidenib','IDH1','approved','AML','FDA NCI Drug Database'),
('2-DG (2-Deoxyglucose)','Glycolysis (HK)','trial','Multiple cancers','ClinicalTrials.gov'),
-- Immune Evasion
('Pembrolizumab','PD-1','approved','Multiple cancers (pan-tumor)','FDA NCI Drug Database'),
('Nivolumab','PD-1','approved','Multiple cancers','FDA NCI Drug Database'),
('Atezolizumab','PD-L1','approved','Bladder, NSCLC, TNBC','FDA NCI Drug Database'),
('Durvalumab','PD-L1','approved','NSCLC, Bladder','FDA NCI Drug Database'),
('Ipilimumab','CTLA-4','approved','Melanoma, RCC, CRC (MSI-H)','FDA NCI Drug Database'),
('Relatlimab + Nivolumab','LAG-3 + PD-1','approved','Melanoma','FDA NCI Drug Database'),
-- Genome Instability
('Rucaparib','PARP (HRD)','approved','Ovarian, Prostate','FDA NCI Drug Database'),
('Talazoparib','PARP (BRCA)','approved','Breast','FDA NCI Drug Database'),
('Nivolumab + Ipilimumab','PD-1 + CTLA-4 (MSI-H)','approved','CRC (MSI-H)','FDA NCI Drug Database'),
-- Tumor Inflammation
('Tocilizumab','IL-6R','approved','CRS (immunotherapy complication)','FDA NCI Drug Database'),
('Siltuximab','IL-6','approved','Castleman disease','FDA NCI Drug Database'),
('Celecoxib','COX-2','trial','Colorectal (adjuvant)','ClinicalTrials.gov'),
('Ruxolitinib','JAK1/2 (IL6 pathway)','approved','Myelofibrosis, PV, GVHD','FDA NCI Drug Database'),
-- Phenotypic Plasticity
('Tazemetostat','EZH2','approved','Follicular lymphoma, Epithelioid Sarcoma','FDA NCI Drug Database'),
('ATRA (Tretinoin)','Differentiation therapy','approved','APL','FDA NCI Drug Database'),
('Arsenic Trioxide','PML-RARA','approved','APL','FDA NCI Drug Database'),
-- Epigenetic Reprogramming
('Azacitidine','DNMT (hypomethylation)','approved','MDS, AML','FDA NCI Drug Database'),
('Decitabine','DNMT','approved','MDS, AML','FDA NCI Drug Database'),
('Vorinostat','HDAC','approved','CTCL','FDA NCI Drug Database'),
('Romidepsin','HDAC','approved','CTCL, PTCL','FDA NCI Drug Database'),
('Pinometostat','DOT1L','trial','MLL-rearranged leukemia','ClinicalTrials.gov'),
-- Microbiome
('FMT (Fecal Microbiota Transplant)','Microbiome modulation','trial','Melanoma (IO enhancement)','ClinicalTrials.gov'),
('SER-401','Microbiome (IO synergy)','trial','Melanoma','ClinicalTrials.gov'),
-- Senescent Cells
('Dasatinib + Quercetin','Senolytics','trial','Multiple cancers','ClinicalTrials.gov'),
('ABT-737','BCL2 family (senolytic)','trial','Research','ClinicalTrials.gov');

-- ============================================================
-- DRUG_HALLMARK MAPPINGS
-- ============================================================
INSERT INTO drug_hallmark (drug_id, hallmark_id)
SELECT d.id, h.id FROM drugs d, hallmarks h
WHERE d.name IN ('Erlotinib','Osimertinib','Gefitinib','Vemurafenib','Dabrafenib','Sotorasib','Adagrasib','Trastuzumab','Imatinib','Crizotinib')
AND h.hallmark_key = 'sustaining_proliferative_signaling';

INSERT INTO drug_hallmark (drug_id, hallmark_id)
SELECT d.id, h.id FROM drugs d, hallmarks h
WHERE d.name IN ('Palbociclib','Ribociclib','Abemaciclib','Olaparib','Niraparib','AMG232 (MDM2i)')
AND h.hallmark_key = 'evading_growth_suppressors';

INSERT INTO drug_hallmark (drug_id, hallmark_id)
SELECT d.id, h.id FROM drugs d, hallmarks h
WHERE d.name IN ('Venetoclax','Navitoclax','Obatoclax')
AND h.hallmark_key = 'resisting_cell_death';

INSERT INTO drug_hallmark (drug_id, hallmark_id)
SELECT d.id, h.id FROM drugs d, hallmarks h
WHERE d.name IN ('BIBR1532','Imetelstat')
AND h.hallmark_key = 'enabling_replicative_immortality';

INSERT INTO drug_hallmark (drug_id, hallmark_id)
SELECT d.id, h.id FROM drugs d, hallmarks h
WHERE d.name IN ('Bevacizumab','Sunitinib','Sorafenib','Pazopanib','Axitinib','Ramucirumab')
AND h.hallmark_key = 'inducing_angiogenesis';

INSERT INTO drug_hallmark (drug_id, hallmark_id)
SELECT d.id, h.id FROM drugs d, hallmarks h
WHERE d.name IN ('Crizotinib','Tepotinib','Capmatinib','Bemcentinib')
AND h.hallmark_key = 'activating_invasion_metastasis';

INSERT INTO drug_hallmark (drug_id, hallmark_id)
SELECT d.id, h.id FROM drugs d, hallmarks h
WHERE d.name IN ('Ivosidenib','Enasidenib','Olutasidenib','2-DG (2-Deoxyglucose)')
AND h.hallmark_key = 'reprogramming_energy_metabolism';

INSERT INTO drug_hallmark (drug_id, hallmark_id)
SELECT d.id, h.id FROM drugs d, hallmarks h
WHERE d.name IN ('Pembrolizumab','Nivolumab','Atezolizumab','Durvalumab','Ipilimumab','Relatlimab + Nivolumab')
AND h.hallmark_key = 'avoiding_immune_destruction';

INSERT INTO drug_hallmark (drug_id, hallmark_id)
SELECT d.id, h.id FROM drugs d, hallmarks h
WHERE d.name IN ('Olaparib','Rucaparib','Talazoparib','Pembrolizumab','Nivolumab + Ipilimumab')
AND h.hallmark_key = 'genome_instability_mutation';

INSERT INTO drug_hallmark (drug_id, hallmark_id)
SELECT d.id, h.id FROM drugs d, hallmarks h
WHERE d.name IN ('Tocilizumab','Siltuximab','Celecoxib','Ruxolitinib')
AND h.hallmark_key = 'tumor_promoting_inflammation';

INSERT INTO drug_hallmark (drug_id, hallmark_id)
SELECT d.id, h.id FROM drugs d, hallmarks h
WHERE d.name IN ('Tazemetostat','Enasidenib','ATRA (Tretinoin)','Arsenic Trioxide')
AND h.hallmark_key = 'phenotypic_plasticity';

INSERT INTO drug_hallmark (drug_id, hallmark_id)
SELECT d.id, h.id FROM drugs d, hallmarks h
WHERE d.name IN ('Azacitidine','Decitabine','Vorinostat','Romidepsin','Tazemetostat','Pinometostat')
AND h.hallmark_key = 'nonmutational_epigenetic';

INSERT INTO drug_hallmark (drug_id, hallmark_id)
SELECT d.id, h.id FROM drugs d, hallmarks h
WHERE d.name IN ('FMT (Fecal Microbiota Transplant)','SER-401')
AND h.hallmark_key = 'polymorphic_microbiome';

INSERT INTO drug_hallmark (drug_id, hallmark_id)
SELECT d.id, h.id FROM drugs d, hallmarks h
WHERE d.name IN ('Navitoclax','Dasatinib + Quercetin','ABT-737')
AND h.hallmark_key = 'senescent_cells';

-- Done! 7 tables, real data from MSigDB, FDA, NCI, ClinicalTrials.gov
SELECT 'Database setup complete!' AS status;
SELECT COUNT(*) AS total_hallmarks FROM hallmarks;
SELECT COUNT(*) AS total_genes FROM genes;
SELECT COUNT(*) AS total_drugs FROM drugs;
SELECT COUNT(*) AS total_gene_hallmark_links FROM gene_hallmark;
SELECT COUNT(*) AS total_drug_hallmark_links FROM drug_hallmark;
