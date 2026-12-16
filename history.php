<?php
// ============================================================
// CancerHallmarkRx â€” history.php
// Analysis History Management
// ============================================================

session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/db.php';

$db = getDB();

// Handle deletion if requested
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    $stDel = $db->prepare('DELETE FROM analyses WHERE id = ? AND user_id = ?');
    $stDel->execute([$delId, $_SESSION['user_id']]);
    header('Location: history.php');
    exit;
}

$st = $db->prepare('SELECT * FROM analyses WHERE user_id = ? ORDER BY saved_at DESC');
$st->execute([$_SESSION['user_id']]);
$analyses = $st->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Analysis History â€” CancerHallmarkRx</title>
  <link rel="stylesheet" href="styles.css">
  <style>
    .history-container {
      max-width: 1040px;
      margin: 40px auto;
      padding: 0 24px;
    }
    .back-btn-pill {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 8px 16px;
      background: var(--surface-1);
      border: 1px solid var(--border-subtle);
      border-radius: var(--radius-sm);
      color: var(--text-muted);
      text-decoration: none;
      font-size: 13px;
      margin-bottom: 24px;
      transition: all 0.2s ease;
    }
    .back-btn-pill:hover {
      background: var(--surface-2);
      color: #fff;
      border-color: var(--cyan);
    }
    .history-card-wrap {
      background: var(--surface-card);
      backdrop-filter: blur(14px);
      border: 1px solid var(--border-subtle);
      border-radius: var(--radius-md);
      box-shadow: var(--shadow-card);
      overflow: hidden;
    }
    .history-header {
      padding: 22px 28px;
      border-bottom: 1px solid var(--border-subtle);
      display: flex;
      align-items: center;
      justify-content: space-between;
    }
    .history-title {
      font-family: var(--font-display);
      font-size: 20px;
      font-weight: 700;
      color: #fff;
    }
    .history-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 13px;
    }
    .history-table th {
      background: var(--surface-1);
      padding: 14px 20px;
      font-family: var(--font-display);
      font-size: 11px;
      text-transform: uppercase;
      letter-spacing: 0.8px;
      color: var(--text-dim);
      border-bottom: 1px solid var(--border-subtle);
      text-align: left;
    }
    .history-table td {
      padding: 16px 20px;
      border-bottom: 1px solid var(--border-subtle);
      vertical-align: middle;
    }
    .history-table tr:hover {
      background: var(--surface-2);
    }
    .gene-preview-box {
      font-family: var(--font-mono);
      font-size: 11px;
      background: var(--bg-deep);
      border: 1px solid var(--border-subtle);
      padding: 4px 10px;
      border-radius: 6px;
      max-width: 280px;
      overflow: hidden;
      white-space: nowrap;
      text-overflow: ellipsis;
      color: var(--text-muted);
    }
    .empty-state-box {
      padding: 60px 20px;
      text-align: center;
      color: var(--text-dim);
    }
  </style>
</head>
<body>

<header class="app-header">
  <a href="index.php" class="brand-wrapper">
    <div class="brand-icon-box">ðŸ§¬</div>
    <div class="brand-text-col">
      <div class="brand-title">CancerHallmark<span class="rx-badge">Rx</span></div>
      <div class="brand-subtitle">Precision Oncogenomics Workspace</div>
    </div>
  </a>

  <div class="header-actions">
    <span class="user-profile-btn">ðŸ‘¤ <?= htmlspecialchars($_SESSION['username']) ?></span>
    <a href="logout.php" class="header-badge" style="color:var(--rose)">Sign Out</a>
  </div>
</header>

<div class="history-container">
  <a href="index.php" class="back-btn-pill">â† Return to Hallmark Profiler</a>

  <div class="history-card-wrap">
    <div class="history-header">
      <div>
        <h1 class="history-title">Saved Patient &amp; Sample Histories</h1>
        <div style="font-size:12px;color:var(--text-dim);margin-top:2px;font-family:var(--font-mono);">
          <?= count($analyses) ?> genomic analyses archived
        </div>
      </div>
      <a href="index.php" class="btn-primary-glow" style="padding:8px 18px;font-size:12px;text-decoration:none;">
        <span>âš¡</span> New Profile Run
      </a>
    </div>

    <?php if (empty($analyses)): ?>
      <div class="empty-state-box">
        <div style="font-size:42px;margin-bottom:12px;opacity:0.6;">ðŸ“‹</div>
        <div style="font-size:16px;color:#fff;font-weight:600;margin-bottom:6px;">No saved analyses yet</div>
        <p style="font-size:13px;max-width:400px;margin:0 auto 18px;">
          When you run a hallmark profile while signed in, click "Save" in the left sidebar to store it here.
        </p>
        <a href="index.php" class="btn-primary-glow" style="display:inline-flex;padding:10px 20px;text-decoration:none;">
          Launch Profiler
        </a>
      </div>
    <?php else: ?>
      <div style="overflow-x:auto;">
        <table class="history-table">
          <thead>
            <tr>
              <th>Timestamp</th>
              <th>Cancer Classification</th>
              <th>Alteration Panel</th>
              <th>Hallmarks</th>
              <th>Drugs</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($analyses as $row): ?>
              <tr>
                <td style="font-family:var(--font-mono);font-size:12px;color:var(--text-dim);white-space:nowrap;">
                  <?= date('M d, Y Â· H:i', strtotime($row['saved_at'])) ?>
                </td>
                <td style="font-weight:600;color:#fff;">
                  <?= htmlspecialchars($row['cancer_type'] ?: 'Custom Tumor Cohort') ?>
                </td>
                <td>
                  <div class="gene-preview-box" title="<?= htmlspecialchars($row['genes_input']) ?>">
                    <?= htmlspecialchars($row['genes_input']) ?>
                  </div>
                </td>
                <td>
                  <span class="status-badge" style="background:rgba(245, 158, 11, 0.12);color:var(--amber);border:1px solid rgba(245, 158, 11, 0.3);">
                    <?= (int)$row['hallmarks_hit'] ?> / 14
                  </span>
                </td>
                <td>
                  <span class="status-badge approved">
                    <?= (int)$row['drugs_found'] ?> drugs
                  </span>
                </td>
                <td style="white-space:nowrap;">
                  <a 
                    href="index.php?load=<?= urlencode($row['genes_input']) ?>" 
                    class="btn-secondary-ghost" 
                    style="display:inline-flex;padding:5px 12px;font-size:11px;text-decoration:none;margin-right:6px;"
                  >
                    ðŸš€ Load
                  </a>
                  <a 
                    href="history.php?delete=<?= $row['id'] ?>" 
                    class="btn-secondary-ghost" 
                    style="display:inline-flex;padding:5px 10px;font-size:11px;color:var(--rose);text-decoration:none;"
                    onclick="return confirm('Delete this saved analysis?');"
                  >
                    ðŸ—‘ï¸
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>

  </div>
</div>

</body>
</html>
