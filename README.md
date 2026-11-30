# SupperSite AI — AI Builds My Website

> **Tagline:** *From your menu to your website.*  
> **Subtitle:** Restaurant website generator · Laravel + MySQL + Gemini  
> **Repository:** [https://github.com/Gurunath917/SupperSite](https://github.com/Gurunath917/SupperSite)

A Laravel + MySQL MVP that turns business-owner inputs, files, and selected public sources into an editable, published website. The system separates source collection, candidate fact extraction, owner verification, AI copy generation, and publication so uncertain facts are not silently treated as truth.

This repository is a working MVP scaffold, not a claim that every public website can be scraped. Search requires a configured provider key. Social platforms that block access are marked unavailable; the application does not bypass authentication, robots rules, rate limits, or anti-bot controls.

---

## The Golden Rule

> **Never invent facts. If unsure, ask the user.**

Unlike hallucinations common in ungrounded AI site builders, SupperSite AI guarantees that AI generation prompts receive **only verified, owner-confirmed facts**. Untrusted web text and candidate search results remain *proposed* until approved or resolved by the business owner.

---

## Core Workflow

1. **Business Creation:** Owner registers and creates a business profile using its name and city. These inputs are automatically seeded as verified facts.
2. **Candidate Search (Tavily):** Optional Tavily web search returns candidate business pages. **Candidate results start unselected** because multiple businesses can share a name.
3. **Source Selection & Uploads:** Owner explicitly selects only matching sources; uploads PDF menus or food photos; or submits an official website or Google Business listing URL.
4. **Parsing & Ingestion:**
   - PDFs are parsed using `smalot/pdfparser`.
   - Public HTML is fetched best-effort with **redirects disabled** and **private-network destinations blocked** (SSRF protection).
   - Upload bytes are stored in MySQL (`sources.file_binary` as `LONGBLOB`) and mirrored to Laravel storage (`storage/app/public`); the storage copy serves photos in the public gallery.
5. **Candidate Fact Extraction:** Gemini extracts structured proposed facts with verbatim evidence excerpts and confidence scores. Owner-entered facts are marked `confirmed`.
6. **Conflict Resolution:** Conflicting single-value fields (`phone`, `address`, `email`, `website`, `opening_hours`) are flagged for explicit resolution. The owner chooses a candidate (non-selected candidates are marked `rejected`) or provides a manual override.
7. **Website Generation:** Website draft generation uses **verified facts only**. The owner reviews rendered sections, edits section JSON directly, and can regenerate individual sections using AI.
8. **Snapshot Publication:** Publishing snapshots the draft into an immutable record and exposes `/sites/{slug}` publicly. Later edits in the editor do not alter the published site until republished.

---

## Stack

- **Backend:** PHP 8.2+, Laravel 12
- **Database:** MySQL 8 (SQLite supported for local tests)
- **Frontend:** Blade + CSS (Tailwind CSS via CDN, zero extra node build required)
- **AI Engine:** Google Gemini API (`gemini-2.5-flash` or configurable via `GEMINI_MODEL`)
- **Web Search:** Tavily Search API (optional, manual URLs/files work without it)
- **Document Parsing:** `smalot/pdfparser` for PDF menu text extraction

---

## Requirements

- PHP 8.2 or newer with extensions: `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`, `xml`, `curl`, `dom`, `gd`
- Composer 2
- MySQL 8 (or SQLite)
- Google Gemini API key
- Optional Tavily API key for web search

---

## Setup (Windows PowerShell / CMD / Linux / macOS)

### 1. Clone the repository
```bash
git clone https://github.com/Gurunath917/SupperSite.git
cd SupperSite
```

### 2. Install dependencies
```bash
composer install
```

### 3. Configure environment
```bash
copy .env.example .env    # On Windows
# cp .env.example .env    # On Linux/macOS
php artisan key:generate
```

### 4. Database configuration
Create a MySQL database named `ai_builds_my_website`:
```sql
CREATE DATABASE ai_builds_my_website CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Update your `.env` credentials:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ai_builds_my_website
DB_USERNAME=root
DB_PASSWORD=your-local-password

GEMINI_API_KEY=your_gemini_api_key
GEMINI_MODEL=gemini-2.5-flash
TAVILY_API_KEY=your_tavily_key
```
*(Note: If testing locally with SQLite, set `DB_CONNECTION=sqlite` and create `database/database.sqlite`)*

### 5. Run migrations & link storage
```bash
php artisan migrate
php artisan storage:link
```

### 6. Start local development server
```bash
php artisan serve
```
Open **[http://127.0.0.1:8000](http://127.0.0.1:8000)**, register, and create your first business!

> **Security Note:** Do NOT commit `.env` or real API keys. The committed `.env.example` contains blank values only.

---

## Environment Variables

| Variable | Required | Default | Purpose |
|---|---|---|---|
| `GEMINI_API_KEY` | Yes (for AI features) | *blank* | Google Gemini REST API key for structured fact extraction & copywriting |
| `GEMINI_MODEL` | No | `gemini-2.5-flash` | Gemini model identifier |
| `TAVILY_API_KEY` | No | *blank* | Tavily Search API key (manual links/files work without it) |
| `MAX_UPLOAD_MB` | No | `12` | Upload size limit in Megabytes for menus and photos |
| `DB_CONNECTION` | Yes | `mysql` | Database driver (`mysql` or `sqlite`) |
| `DB_HOST` | Yes (for MySQL) | `127.0.0.1` | MySQL server host |
| `DB_PORT` | Yes (for MySQL) | `3306` | MySQL server port |
| `DB_DATABASE` | Yes (for MySQL) | `ai_builds_my_website` | Database name |
| `DB_USERNAME` | Yes (for MySQL) | `root` | Database username |
| `DB_PASSWORD` | Yes (for MySQL) | *blank* | Database password |

---

## Safety and Trust Model

- **Search Results are Candidates, Not Proof:** Multiple businesses share names in the same city. Tavily results start unselected and require explicit owner confirmation.
- **SSRF Safe Fetcher:** User-submitted URLs are fetched strictly over HTTP(S). Localhost (`127.0.0.1`, `::1`), RFC 1918 private ranges (`10.0.0.0/8`, `172.16.0.0/12`, `192.168.0.0/16`), and AWS metadata (`169.254.169.254`) are resolved and blocked prior to connection. Redirects are disabled to prevent redirection into private networks.
- **Social Media Limitation Notice:** Instagram, Facebook, and TikTok block automated scrapers. SupperSite AI detects these domains and politely asks the owner to upload a screenshot, PDF menu, photo, or typed text instead.
- **Evidence-Backed Fact Extraction:** Extracted facts carry the source link and exact verbatim excerpt. Facts remain `proposed` until the owner approves them.
- **Single-Value Conflict Detection:** When sources disagree on single-value fields (phone, address, email, website, opening hours), an open conflict is raised. The owner resolves it by choosing one candidate (others are marked `rejected`) or entering an override.
- **Verified Facts Only in Generator:** AI copy generation receives strictly verified facts. Generated JSON sections can be reviewed, edited directly, or regenerated individually.
- **Immutable Snapshot Publishing:** Publishing compiles the draft into `published_sites`. Later edits in the editor do not touch the live website at `/sites/{slug}` until republished.

---

## Important Limitations

1. **Static HTML Only:** Best-effort web page extraction does not execute client-side JavaScript. Pages behind logins, CAPTCHAs, or dynamic single-page applications cannot be scraped.
2. **Redirects Disabled:** Google Business short links (`maps.app.goo.gl`) and redirects are not followed for SSRF safety. Owners should paste direct destination URLs or upload menu files.
3. **Social Profiles:** Social platforms block headless requests. No anti-bot bypass is included.
4. **Conflict Scope:** Conflict tracking is enforced on single-value fields. Multi-value lists (menu items, amenities) are additive.
5. **Section Editor:** Sections are edited as structured JSON for a compact, fast MVP without heavy client-side drag-and-drop dependencies.
6. **Synchronous Execution:** In this MVP, extraction and generation run synchronously. Production setups should use Laravel Queues, rate limits, and antivirus scanning.

---

## Automated Tests

Run the full automated test suite with:
```bash
php artisan test
```

### Covered Test Cases:
1. `ConflictDetectionTest`: Confirms that two selected phone candidates produce an open conflict, and that resolving one candidate marks it confirmed, marks the competing candidate rejected, and resolves the conflict. Also tests manual owner override resolution.
2. `UrlSafetyTest`: Verifies SSRF protection against private/loopback IPs (`127.0.0.1`, `10.0.0.1`, `192.168.1.1`, `169.254.169.254`) and verifies social platform URL blocking with guidance messages.
3. `SourceSelectionTest`: Verifies search candidate results start unselected and only become active upon explicit owner selection.
4. `PublishAuthorizationAndSnapshotTest`: Verifies unauthenticated users and unauthorized users cannot publish, and verifies that later draft edits do NOT mutate the published snapshot at `/sites/{slug}` until republished.
5. `JsonSectionValidationTest`: Verifies that valid section JSON is updated in drafts and malformed JSON syntax is rejected safely.

https://drive.google.com/drive/folders/1retX9HPgTAMAF2rbFuPJiQhTkRCwWxoJ?usp=sharing
demo video link
https://drive.google.com/drive/folders/1retX9HPgTAMAF2rbFuPJiQhTkRCwWxoJ?usp=sharing

---

## License

The MIT License. Free for commercial and non-commercial use.
