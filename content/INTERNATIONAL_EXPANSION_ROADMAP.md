# International Expansion Roadmap (Turkey & Malaysia) — Plan + Live Progress

> **READ THIS FIRST** if you are any AI agent or developer (Claude, Antigravity, Junie, human) about to touch
> properties, search, SEO, sitemap, Chahida/demand matching, calculators, notifications or pricing.
> Update the **Progress Log** at the bottom when you finish a step. Keep it honest: what is done, what is not.

- Owner: Property Koi
- Started: 2026-12-01
- Working branch: `feature/intl-phase-0` (from `develop`)
- Baseline before Phase 0: 147 tests passing (`php artisan test`)

---

## 1. Goal

Add Turkey (TR) and Malaysia (MY) properties for Bangladeshi + NRB buyers (citizenship, residency/MM2H,
children's study, USD/MYR rental income), **without breaking the Bangladesh (BD) site**, and built
**SEO + AEO (answer-engine) friendly from day one**.

## 2. Phase overview

| Phase | What | Status |
|---|---|---|
| 0 | Foundation: country column, BD guard, money formatting, market facts, SEO infra. **No visible change for BD users.** | In progress |
| 1 | First country live (pick the one with a partner developer): hub `/turkey` or `/malaysia`, project/listing pages, inquiry, video-tour booking (timezone aware) | Not started |
| 2 | Chahida: country + purpose (citizenship / MM2H / study / rental income); country-aware matching | Not started |
| 3 | Calculators (TR cost + citizenship, MY foreign-buyer + stamp duty, rental yield) reading `market_facts` | Not started |
| 4 | Guide series, live currency rates, second country | Not started |

## 3. Decisions taken (do not change without owner approval)

1. **Every property has a `country` (ISO-2: BD/TR/MY) and `currency` (ISO-4217: BDT/USD/TRY/MYR).** Default `BD` / `BDT`.
2. **`Property` has a global scope (`App\Models\Scopes\CountryScope`) that shows only BD by default.**
   Code that wants foreign properties must opt in: `Property::withoutCountryScope()` or `Property::inCountry('TR')`.
   Reason: there are ~74 `Property::` query sites; forgetting one filter would leak foreign listings into
   Aftabnagar search, home page, sitemap, matching, etc. Admin panel uses `withoutCountryScope()`.
3. **BD-only side effects never run for non-BD properties:** buyer-demand matching, Facebook auto-post,
   Telegram publish alerts, Google Sheets sync, valuation, RAJUK/registration calculators.
   Use `$property->isBangladesh()` as the guard.
4. **Prices are stored in the original currency.** BDT shown only as an "≈ ৳" approximation using an
   admin-set rate. BDT approximation is **never** put into JSON-LD schema (`priceCurrency` = real currency).
   BD price output (৳ lakh/crore) must stay byte-identical.
5. **Legal/market numbers are never hard-coded.** ($400k TR citizenship, MM2H tiers, state minimum prices,
   stamp duty, tapu fee…) They live in the `market_facts` table with `source_url` + `verified_at`.
   Calculators, FAQs, guides and schema read from there.
6. **URLs: subfolders, not subdomains.** `/turkey`, `/turkey/istanbul`, `/turkey/property/{slug}`,
   `/turkey/guides/{slug}`, `/calculators/turkey-property-cost`. Same for `/malaysia`.
7. **International section uses URL-based language**: Bangla default (`/turkey/...`), English `/en/turkey/...`,
   with `hreflang` bn / en / x-default. (Rest of site keeps cookie locale for now — separate project.)
   The localStorage redirect script in `layouts/app.blade.php` must not run on URL-locale pages.
8. **Do not grow `App\Services\SeoService`** (BD/Aftabnagar specific). International SEO goes in
   `App\Services\InternationalSeoService` + `config/markets.php`.
9. **Trust wording:** international listings never get a "Verified" badge. Use "Partner Developer" /
   "Documents Seen". `PropertyVerification` flow stays BD-only.
10. **Remittance content:** never recommend a money-transfer route. Use the shared legal disclaimer component.
    Main audience = NRBs earning abroad (BD residents face Bangladesh Bank outward-remittance limits).
11. Organization schema `areaServed` gets Turkey/Malaysia **only after** Phase 1 content is live.

## 4. SEO / AEO rules for every international page (Phase 1+)

- Answer-first: 40–60 word direct answer at the top of hub/guide pages.
- H2s phrased like real questions (Bangla + English), e.g. "বাংলাদেশ থেকে কি তুরস্কে ফ্ল্যাট কেনা যায়?"
- Comparison tables (Freehold vs Leasehold, city vs city, cost breakdown).
- Visible "Last verified: <date>" + official source links (Tapu / land registry, MM2H / immigration).
- JSON-LD: `RealEstateListing` + `Offer` (real currency), `Place`, `BreadcrumbList`, `Article` with author
  entity, `HowTo` for buying process, `FAQPage`, `Speakable`.
- Filter URLs canonical to the hub page. Hub/city pages with too little content are `noindex` until filled
  (avoid thin/doorway pages).
- Sitemap index with per-section sitemaps; add turkey/malaysia sitemaps when live.
- Add a "Markets" section to `public/llms.txt` when live.

## 5. Phase 0 task list

- [ ] 0.1 Characterization tests that lock current BD behaviour (search, formatted price, sitemap, home)
- [ ] 0.2 Migration: `properties.country`, `properties.currency`, `buyer_demands.country`
- [ ] 0.3 `CountryScope` global scope + `isBangladesh()` + admin opt-out + admin route binding
- [ ] 0.4 Side-effect gates (matching, FB post, Telegram publish alert, Sheets sync, valuation)
- [ ] 0.5 `MoneyFormatter` service (BDT output unchanged; USD/TRY/MYR + ≈৳)
- [ ] 0.6 `config/markets.php` + `market_facts` table/model
- [ ] 0.7 Sitemap index split + `robots.txt` duplicate sitemap fix
- [ ] 0.8 SEO infra: hreflang/URL-locale helper, `InternationalSeoService` schema builders (not wired publicly)
- [ ] 0.9 Leak tests (a TR property appears nowhere public, triggers no notifications) + full suite green

Done = all old + new tests pass, BD pages unchanged, TR test property invisible publicly.
Before running migrations on production: **back up the database**.

## 6. Open questions for the owner

- Which country first (TR or MY)? Depends on partner developer availability.
- Legal disclaimer text: to be approved by owner / lawyer.

---

## Progress Log (newest first)

| Date | Agent | Step | Notes |
|---|---|---|---|
| 2026-12-01 | Claude Code | Setup | Branch `feature/intl-phase-0` created, baseline 147 tests green, this roadmap written. |
