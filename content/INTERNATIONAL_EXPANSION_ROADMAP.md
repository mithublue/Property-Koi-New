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
| 0 | Foundation: country column, BD guard, money formatting, market facts, SEO infra. **No visible change for BD users.** | Done (branch `feature/intl-phase-0`, not merged) |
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

- [x] 0.1 Characterization tests that lock current BD behaviour → `tests/Feature/CountryIsolationTest.php`
- [x] 0.2 Migration `2026_12_01_000001_...`: `properties.country` (BD), `properties.currency` (BDT), `buyer_demands.country` (BD)
- [x] 0.3 `App\Models\Scopes\CountryScope` on `Property` (`#[ScopedBy]`), `Property::withoutCountryScope()`,
      `Property::inCountry('TR')`, `$property->isBangladesh()`. Middleware `all.countries`
      (`App\Http\Middleware\IncludeAllCountries`) on `/backend`, `/admin`, `/sell-property` and API `api.auth`
      groups; it runs before route-model binding (priority list in `bootstrap/app.php`) and resets after the request.
- [x] 0.4 Side-effect gates: `BuyerDemandMatchService::matchNewProperty`, `FacebookAutoPostService::postProperty`,
      `TelegramService::sendPropertyPublishedAlert` skip non-BD. (Sheets sync / WP import only create BD rows and
      query through the scope → BD only. No raw `DB::table('properties')` queries exist; keep it that way.)
- [x] 0.5 `App\Services\MoneyFormatter` + `Property::formatted_price` (BDT unchanged) + `Property::approx_bdt_price`.
      FX rates are settings `fx_rate_usd_bdt`, `fx_rate_try_bdt`, `fx_rate_myr_bdt` (BDT per 1 unit). No rate → no "≈ ৳".
- [x] 0.6 `config/markets.php` (BD live; TR, MY `is_live=false`) + `market_facts` table / `App\Models\MarketFact`
      (`valueFor()`, `isStale()` after 90 days)
- [x] 0.7 `/property-sitemap.xml` → 301 `/sitemap.xml`; duplicate removed from `robots.txt`.
      Sitemap index split deferred to Phase 1 (add `sitemap-international.xml` when first country goes live).
- [x] 0.8 `App\Services\InternationalSeoService`: `localizedUrl`, `hreflangAlternates`, `listingSchema`
      (real currency, never ৳), `breadcrumbSchema`, `faqSchema`, `shouldIndexHub` (thin-content guard). Not wired publicly yet.
- [x] 0.9 Leak tests: TR/MY property → 404 on `/property/{slug}`, absent from `/`, `/properties`, `/land-search`,
      sitemap; no matching / FB / Telegram; admin can still edit it. Full suite: 158 tests green.

### Deferred to Phase 1 (not done in Phase 0)

- Admin property form: country + currency selector, international detail table (`property_international_details`:
  room format 2+1, net/gross m², tenure freehold/leasehold, bumi lot, tapu status, installment, citizenship/MM2H flags).
- Admin UI for FX rates and `market_facts` (with "stale" warning).
- `<x-intl-legal-disclaimer>` component — **waiting for owner/lawyer-approved text**.
- Exclude URL-locale pages from the localStorage language redirect in `layouts/app.blade.php` (~line 987).
- Routes `/turkey…`, `/en/turkey…`, international sitemap, `llms.txt` Markets section.
- Visit booking `visit_mode` (physical / video) + timezone-aware slots.

## 5b. UI / UX rules (owner priority: maximum comfort)

Buyers are used to different conventions per country. Meet them where they are, then translate for BD buyers.

- **Show each market the way its local portals do**, with a Bangla helper beside it:
  - Turkey: room format `2+1` → "২+১ (২ বেডরুম + ১ লিভিং)"; size `Net / Gross m²` with sqft in small text;
    price USD first, TRY secondary; badges: Tapu ready, installment, citizenship-eligible (from `market_facts`).
  - Malaysia: `3 bed / 2 bath`, size in sqft; price `RM` first; Freehold / Leasehold (99 yrs) tag;
    foreigner-eligible minimum price for that state (from `market_facts`); furnishing.
  - Always the "≈ ৳" line under foreign prices (small, grey, with "approx. rate of <date>").
- **Mobile first, WhatsApp first**: most NRB buyers are on phones in the Gulf/Europe/Malaysia. Sticky
  WhatsApp + "Video tour" CTA; forms with minimum fields; phone input with country code picker (not BD-only).
- **Time zones**: show visit/video-tour slots in the buyer's own time zone and the property's time zone.
- **No dead ends**: every listing/hub page links to the relevant cost calculator, guide and Chahida form.
- **Trust UI**: "Partner Developer" / "Documents Seen" badges, visible "Last verified" dates, legal disclaimer
  near price and payment info. Never "Verified" on international listings.
- **Country switcher**: BD | Turkey | Malaysia in header/search; remember last choice per viewer; BD stays default.
- **Language**: bn default, English one tap away (separate URL `/en/...`), same content structure in both.
- Accessibility: tap targets ≥ 44px, contrast AA, Bangla font size not smaller than English.

## 6. Open questions for the owner

- Which country first (TR or MY)? Depends on partner developer availability.
- Legal disclaimer text: to be approved by owner / lawyer.

---

## Progress Log (newest first)

| Date | Agent | Step | Notes |
|---|---|---|---|
| 2026-12-01 | Claude Code | Phase 0 complete | Steps 0.1–0.9 done on `feature/intl-phase-0`, 158 tests green. Migrations NOT yet run on any real DB (checked with `migrate --pretend` on MySQL). Not merged to `develop`. Next: owner picks first country → Phase 1. |
| 2026-12-01 | Claude Code | Setup | Branch `feature/intl-phase-0` created, baseline 147 tests green, this roadmap written. |
