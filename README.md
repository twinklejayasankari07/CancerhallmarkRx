# CancerHallmarkRx

A PHP and MySQL web app that maps a list of gene symbols to 14 cancer hallmarks (Hanahan & Weinberg 2000 and 2011; Hanahan 2022) and lists drugs linked to the active hallmarks.

> **For research and education only.** This is not a diagnostic or treatment tool. Matching is by gene symbol alone and ignores variant type, copy number and expression. Do not use its output for patient care.

## Features

- Paste gene symbols or choose a preset panel (breast, lung, colorectal, pancreatic, ovarian HRD, melanoma)
- Hallmark scores with charts
- Searchable drug list with CSV and JSON export
- Written interpretation from Google Gemini, with a built-in rule-based fallback
- User accounts with saved analysis history
- Feedback form and light/dark mode

## Requirements

- XAMPP (Apache, MySQL/MariaDB, PHP 7.4 or later with `pdo_mysql` and `curl`)
- Internet access for Chart.js (CDN) and Gemini

## Installation

1. Copy the project to `C:\xampp\htdocs\cancerhallmarks_v2\`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin/`, go to **Import**, and import `setup.sql`. It creates the `cancerhallmarkrx` database. Import it only once.
4. Check the database settings in `config.php`. The XAMPP defaults are user `root` with an empty password.
5. Optional: add a [Google AI Studio](https://aistudio.google.com/) key to `gemini_api_key`. Without a key, the rule-based report is used.
6. Open `http://localhost/cancerhallmarks_light/index.php`.

## Usage

1. Enter gene symbols separated by commas, spaces or new lines, for example `BRCA1, TP53, PIK3CA`.
2. Click **Profile Hallmarks**.
3. Review the charts, hallmarks and drugs, then generate the interpretation if wanted.
4. Sign in to save analyses and view them under **History**.

## How scoring works

For each hallmark: `score = matched genes / total genes mapped to that hallmark`. A hallmark is active if at least one gene matches. The score is not a statistical enrichment test.

## Data

`setup.sql` contains 14 hallmarks, 253 genes and 59 drugs (46 marked approved, 13 marked trial).

Gene and drug assignments are a curated list based on the literature, MSigDB, FDA and NCI sources. Note that MSigDB's "Hallmark" gene sets are a separate 50-set collection, not the Hanahan hallmarks. Verify drug status against current FDA labels.

## Project structure

| File | Purpose |
| --- | --- |
| `index.php` | Main dashboard |
| `analyze.php` | Gene matching and scoring |
| `ai_interpret.php` | Gemini request and fallback report |
| `config.php` | Database and API settings |
| `db.php` | Database connection and error handling |
| `setup.sql` | Schema and data |
| `login.php`, `register.php`, `logout.php` | Accounts |
| `history.php` | Saved analyses |
| `contact.php` | Feedback form |
| `styles.css` | Styling |

## Troubleshooting

| Problem | Fix |
| --- | --- |
| `No database selected` or `Unexpected token '<'` | Set `name` to `cancerhallmarkrx` in `config.php` |
| `Unknown database` or `Table doesn't exist` | Import `setup.sql` |
| `Access denied` | Correct the user and password in `config.php` |

## Security

Intended for local use. Before putting it online, enable SSL certificate verification for Gemini requests (it is currently off in `ai_interpret.php`), add CSRF protection, hide detailed error messages, and never commit your API key.
