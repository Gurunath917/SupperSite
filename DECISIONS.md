# Architectural Decisions — SupperSite AI

This document details the key architectural choices, trade-offs made, features intentionally cut for the MVP, and the planned roadmap for **SupperSite AI (AI Builds My Website)**.

---

## 1. Key Architectural Choices

### 1.1 The 5-Stage Trust Pipeline
Most AI website builders make a fatal assumption: they dump raw scraped web content or user prompts into an LLM and render the output directly as truth. In the restaurant and local business industry, this leads to catastrophic errors—such as hallucinated phone numbers, incorrect allergy disclosures, outdated opening hours, or fabricated address details.

**SupperSite AI enforces a strict 5-stage pipeline:**
1. **Source Gathering:** Untrusted public sources (Tavily search, URLs, PDFs, photos) are ingested as *candidates*.
2. **Fact Extraction:** Gemini extracts structured candidate claims. Every extracted claim is tagged with its source link and the verbatim sentence (evidence excerpt) that supports it.
3. **Owner Verification & Conflict Resolution:** Scraped claims remain *proposed* until approved by the owner. If multiple sources disagree on single-value fields (e.g., two phone numbers), an open conflict is raised for explicit human resolution.
4. **Verified Copy Generation:** The AI copywriting prompt receives **ONLY confirmed facts**. Untrusted source text is never passed to the generation prompt as ground truth.
5. **Immutable Snapshot Publication:** Publishing creates an immutable JSON snapshot in `published_sites`. Subsequent edits to the draft in the editor do not alter the published site until explicitly republished.

---

### 1.2 The Golden Rule: "Never invent facts. If unsure, ask the user."
Our prompting strategy sets Gemini's temperature to `0.1` and explicitly instructs the model to return `null` or empty fields if details are missing. If an opening schedule or phone number is absent from verified facts, the system falls back to generic placeholders ("Contact us for hours") rather than fabricating fictitious times or numbers.

---

### 1.3 Single-Value Conflict Tracking vs. Multi-Value Lists
- **Single-Value Fields (`phone`, `address`, `email`, `website`, `opening_hours`):** These fields are strictly single-value. When two or more selected sources provide different values for these fields, our `ConflictResolutionService` normalizes values (stripping non-numeric characters for phone numbers, protocol prefixes for websites, whitespace for addresses) and flags an open conflict. Choosing one candidate automatically rejects the others.
- **Multi-Value Fields (`menu_items`, `features`):** Menus and amenities are additive. A restaurant menu parsed from a dinner flyer and a drink card should combine dishes rather than conflict.

---

### 1.4 Dual Storage Architecture for Media & Files
- **MySQL LongBlob Persistence (`sources.file_binary`):** Original upload bytes (PDF menus, photos) are stored directly in MySQL. This guarantees that the source record remains complete and self-contained for backups and data portability.
- **Laravel Public Storage Mirror (`storage/app/public`):** Uploaded photos are simultaneously written to disk and linked via `php artisan storage:link`. Public websites serve gallery images directly from the web server/CDN without hitting database BLOBs.

---

### 1.5 Server-Side Request Forgery (SSRF) Protection
Fetching user-supplied URLs presents severe SSRF risks (e.g., attackers probing `http://127.0.0.1:8000`, internal VPCs, or `http://169.254.169.254/latest/meta-data`).
- `SafeWebFetcher` performs DNS resolution prior to initiating the HTTP request.
- The resolved IP is verified against `FILTER_FLAG_NO_PRIV_RANGE` and `FILTER_FLAG_NO_RES_RANGE`. Loopback (`127.0.0.0/8`, `::1`), RFC 1918 (`10.0.0.0/8`, `172.16.0.0/12`, `192.168.0.0/16`), and link-local (`169.254.0.0/16`) ranges are immediately aborted with a safety error.
- **Redirects Disabled (`allow_redirects: false`):** Disabling HTTP redirects prevents attackers from using an external URL that redirects into an internal network.

---

### 1.6 Transparent Social Media Scraper Limitations
Major platforms like Instagram, Facebook, and TikTok actively block automated scrapers with CAPTCHAs, bot defenses, and mandatory logins.
- Rather than implementing fragile anti-bot bypass workarounds that violate platform terms, SupperSite AI identifies social platform domains upfront.
- The source is marked as `unavailable` with a user-friendly UI notice:
  > *"Social media platforms (Instagram, Facebook, TikTok) block automated scrapers. Please upload a screenshot, PDF menu, photo, or type details directly."*

---

### 1.7 Dual-Engine Extraction (Gemini + Resilient Heuristic Fallback)
While the primary extraction engine leverages Google Gemini's structured JSON mode, `FactExtractionService` includes a built-in heuristic regex extractor. If an API key is not yet configured or an upstream quota is reached, the app continues functioning seamlessly by parsing phone numbers, emails, addresses, and menu items with evidence excerpts.

---

### 1.8 Curated Color Theme Architecture & Dynamic Design Engine
To deliver instantly appealing, hospitality-grade websites that match different cuisine aesthetics:
- We designed 5 high-converting curated color themes:
  1. **Warm Tuscan:** Earthy amber (`#d97706`), terracotta, and warm cream—ideal for Italian trattorias and pizzerias.
  2. **Royal Saffron & Ruby:** Vibrant crimson (`#e11d48`), warm gold, and saffron—tailored for Indian, Mexican, and vibrant spicy cuisines.
  3. **Midnight Onyx & Champagne Gold:** Deep obsidian (`#090d16`), slate, and champagne gold (`#d4af37`)—luxury aesthetic for fine dining, steakhouses, and wine lounges.
  4. **Emerald Botanical:** Forest emerald (`#059669`), fresh mint, and sage—designed for vegan, vegetarian, and farm-to-table cafes.
  5. **Coastal Azure:** Deep ocean navy (`#0284c7`), Mediterranean sky blue, and warm sand—crafted for seafood, Greek, and sushi dining.
- **Dynamic CSS Custom Property Engine:** Themes inject CSS variables into the published snapshot (`--theme-primary`, `--theme-primary-dark`, `--theme-accent`, `--theme-bg`, `--theme-card-bg`, `--theme-dark-sec`, fonts), ensuring full design flexibility with zero page rebuilds.
- **Auto-Detection & 1-Click Switcher:** `WebsiteGeneratorService` auto-detects the ideal theme from the restaurant's name and cuisine, while the Section Editor provides a visual palette selector with live swatches and 1-click theme switching.

---

### 1.9 Dish Photo Attachments & Interactive Restaurant Experience
- **Visual Dish Photo Manager:** Instead of requiring manual edits to JSON, the Section Editor provides an intuitive visual UI where owners can directly upload a photo per dish item or pick from uploaded gallery assets with 1 click.
- **Hero Background Image Control:** Owners can upload or assign a business photo as the Hero background. The template layers a high-contrast cinematic dark gradient overlay ensuring headlines, badges, and CTAs remain 100% readable while providing a rich, atmospheric visual identity.
- **Automatic HTML Entity Decoding:** Text nodes such as badges and headlines are decoded prior to rendering so symbols like `&` never suffer from double-escaping artifacts (e.g. `&AMP;`).
- **Interactive Menu Suite:** Live category navigation tabs (`All Items`, `Starters`, `Mains`, etc.), instant client-side menu search, and interactive photo zoom lightboxes for dishes and gallery images.
- **Real-Time Open/Closed Status:** Client-side status calculator showing live `🟢 Open Now` or `🔴 Closed Now · Opens 11:30 AM` badges based on verified operating hours.
- **Interactive Reservation Suite:** Dynamic reservation modal with date/time pickers, party size, seating preferences, and one-click WhatsApp/phone direct booking.
- **Mobile-First Sticky CTAs:** Responsive sticky bottom action bar on mobile screens (`Call Us` + `Reserve Table`).

---

## 2. What Was Cut for the MVP

1. **Visual Drag-and-Drop Page Builder:**  
   Building a full visual canvas (like Webflow or Squarespace) introduces immense frontend complexity, external JavaScript dependencies, and state synchronization overhead. For the MVP, we exposed each section as editable structured JSON. This gives owners full control over headlines, text, and item order while keeping the code lean, fast, and maintainable.
2. **Asynchronous Background Queues (Redis / SQS):**  
   To allow any developer or business owner to clone and run the project immediately with zero auxiliary infrastructure (no Redis daemon, no background worker process required), extraction and draft generation run synchronously in this MVP.
3. **Headless Browser Rendering (Puppeteer / Chromium):**  
   Executing client-side JavaScript requires headless browser binaries (e.g., Chrome, Node.js) that consume hundreds of megabytes of RAM and are difficult to deploy on standard PHP shared hosting. We opted for best-effort HTTP extraction with Guzzle.
4. **Automated Anti-Bot Bypassing:**  
   Techniques like headless proxy rotation or CAPTCHA solving were intentionally excluded to honor platform terms of service and avoid fragile scraping dependencies.

---

## 3. What's Next / Future Roadmap

1. **Background Job Queues:**  
   Transitioning `SourceIngestionService` and `FactExtractionService` to Laravel Jobs (`dispatch()`) with WebSockets or Server-Sent Events (SSE) for live extraction progress bars on multi-page PDFs.
2. **Custom Domain Mapping:**  
   Enabling business owners to map their own domains (e.g., `www.bellatrattoria.com`) via CNAME records and automated Let's Encrypt SSL provisioning.
3. **Table Reservation & Online Ordering Widget:**  
   Adding interactive reservation requests (storing guest count, date, time) and lightweight pickup ordering directly on the published Blade template.
4. **Google Business Profile OAuth Integration:**  
   Direct API connection with Google Business Profile and Yelp Fusion APIs to ingest verified business hours, addresses, and reviews with official OAuth authorization.
5. **Tenant & Database Isolation:**  
   Implementing tenant isolation (separate database schemas or row-level tenant security) for production multi-tenant SaaS scaling.
