<?php
// ============================================================
// CancerHallmarkRx â€” contact.php
// Researcher Feedback & Support
// ============================================================

session_start();
require_once __DIR__ . '/db.php';
$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (!$name || !$email || !$message) {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please provide a valid institutional email address.';
    } else {
        $db = getDB();
        $st = $db->prepare('INSERT INTO feedback (name, email, message) VALUES (?, ?, ?)');
        $st->execute([$name, $email, $message]);
        $success = 'Thank you! Your feedback and inquiries have been recorded.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Feedback &amp; Collaboration â€” CancerHallmarkRx</title>
  <link rel="stylesheet" href="styles.css">
  <style>
    .contact-container {
      max-width: 640px;
      margin: 50px auto;
      padding: 0 24px;
    }
    .contact-card {
      background: var(--surface-card);
      backdrop-filter: blur(18px);
      border: 1px solid var(--border-subtle);
      border-radius: var(--radius-lg);
      padding: 36px;
      box-shadow: var(--shadow-card);
    }
    .field-group {
      margin-bottom: 18px;
    }
    .field-label {
      display: block;
      font-size: 12px;
      font-weight: 600;
      color: var(--text-muted);
      margin-bottom: 6px;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    .field-input, .field-textarea {
      width: 100%;
      background: var(--bg-deep);
      border: 1px solid var(--border-subtle);
      border-radius: var(--radius-sm);
      color: #fff;
      padding: 12px 16px;
      font-size: 14px;
      outline: none;
      font-family: var(--font-body);
      transition: all 0.2s ease;
    }
    .field-input:focus, .field-textarea:focus {
      border-color: var(--cyan);
      box-shadow: 0 0 15px rgba(0, 240, 255, 0.2);
    }
    .field-textarea {
      min-height: 130px;
      resize: vertical;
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
    <a href="index.php" class="header-badge">â† Return to Profiler</a>
  </div>
</header>

<div class="contact-container">
  <div class="contact-card">
    <h1 style="font-family:var(--font-display);font-size:22px;color:#fff;margin-bottom:4px;">
      ðŸ“¬ Research Inquiries &amp; Feedback
    </h1>
    <p style="color:var(--text-dim);font-size:13px;margin-bottom:24px;">
      Submit questions, suggest novel gene-hallmark linkages, or propose drug additions.
    </p>

    <?php if ($success): ?>
      <div style="background:rgba(16, 185, 129, 0.12);border:1px solid rgba(16, 185, 129, 0.3);color:var(--emerald);padding:14px 18px;border-radius:var(--radius-sm);font-size:13px;margin-bottom:20px;">
        âœ“ <?= htmlspecialchars($success) ?>
      </div>
    <?php endif; ?>

    <?php if ($error): ?>
      <div style="background:rgba(255, 77, 109, 0.12);border:1px solid rgba(255, 77, 109, 0.3);color:#ff6b84;padding:14px 18px;border-radius:var(--radius-sm);font-size:13px;margin-bottom:20px;">
        âš ï¸ <?= htmlspecialchars($error) ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="contact.php">
      <div class="field-group">
        <label class="field-label" for="name">Your Name &amp; Title</label>
        <input 
          type="text" 
          id="name" 
          name="name" 
          class="field-input" 
          placeholder="Dr. Jane Doe, Oncology Fellow" 
          required
        >
      </div>

      <div class="field-group">
        <label class="field-label" for="email">Institutional Email</label>
        <input 
          type="email" 
          id="email" 
          name="email" 
          class="field-input" 
          placeholder="j.doe@institution.edu" 
          required
        >
      </div>

      <div class="field-group">
        <label class="field-label" for="message">Message / Dataset Suggestion</label>
        <textarea 
          id="message" 
          name="message" 
          class="field-textarea" 
          placeholder="Provide specific gene symbols, clinical trial identifiers, or platform feedback..." 
          required
        ></textarea>
      </div>

      <button type="submit" class="btn-primary-glow" style="width:100%;padding:12px;">
        <span>âœ‰ï¸</span> Submit Feedback
      </button>
    </form>
  </div>
</div>

</body>
</html>
