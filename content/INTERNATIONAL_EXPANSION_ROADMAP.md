# International Expansion Roadmap (Turkey & Malaysia) — Plan + Live Progress

> **READ THIS FIRST** if you are any AI agent or developer (Claude, Antigravity, Junie, human) about to touch
> properties, search, SEO, sitemap, Chahida/demand matching, calculators, notifications or pricing.
> Update the **Progress Log** at the bottom when you finish a step. Keep it honest: what is done, what is not.

- Owner: Property Koi
- Started: 2026-12-01
- Branches: `feature/intl-phase-0` (from `develop`) → `feature/intl-phase-1-turkey` (from phase-0). Neither merged yet.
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
| 1 | **Turkey** first (owner decision 2026-12-01): hub `/turkey`, city pages, listing pages, inquiry + video-tour request (timezone aware), admin | Built, NOT live (branch `feature/intl-phase-1-turkey`) |
| 2 | Chahida: country + purpose (citizenship / MM2H / study / rental income); country-aware matching | Built (same branch), not live |
| 3 | Calculators (TR cost + citizenship, MY foreign-buyer + stamp duty, rental yield) reading `market_facts` | TR cost + rental yield built (same branch); MY foreign-buyer calculator not started |
| 4 | Guide series, live currency rates, second country | Guides hub + 3 Turkey guide drafts + FX auto-sync built (same branch); second country not started |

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
   `/turkey/chahida`, `/turkey/cost-calculator`, `/turkey/rental-yield-calculator` (all also under `/en/`),
   later `/turkey/guides/{slug}`. Same pattern for `/malaysia`. (Calculators moved under the market so they get hreflang.)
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

### Deferred from Phase 0 → done in Phase 1 (see section 5c)

- Admin property form: country + currency selector, international detail table (`property_international_details`:
  room format 2+1, net/gross m², tenure freehold/leasehold, bumi lot, tapu status, installment, citizenship/MM2H flags).
- Admin UI for FX rates and `market_facts` (with "stale" warning).
- `<x-intl-legal-disclaimer>` component — **waiting for owner/lawyer-approved text**.
- Exclude URL-locale pages from the localStorage language redirect in `layouts/app.blade.php` (~line 987).
- Routes `/turkey…`, `/en/turkey…`, international sitemap, `llms.txt` Markets section.
- Visit booking `visit_mode` (physical / video) + timezone-aware slots.

## 5c. Phase 1 — Turkey (built 2026-12-01/02, not live)

What exists (all on `feature/intl-phase-1-turkey`):

- **Data**: `property_international_details` (listing kind, city/district/side, room format, net/gross m², sqft,
  floor, price, starting-from, completion, tapu, citizenship/residence flags, tenure/lease (MY), furnishing,
  installment, partner, documents seen, video tour, amenities, nearby). `leads` got `purpose`, `buyer_country`,
  `buyer_timezone`, `contact_channel`, `preferred_call_at` (UTC). `properties.type` for intl = `flat` or `commercial`
  (BD enum stays valid). `Property::publicUrl()`, `market_slug`, `raw_price`/`size` read the intl detail for non-BD.
- **Go-live switch**: `App\Services\MarketService::isLive('TR')` = setting `market_live_tr` (admin page).
  Not live → pages 404 for the public, admins see a preview banner, always `noindex`.
- **Public routes** (`routes/web.php` section 5.0, controller `InternationalPropertyController`):
  `/turkey`, `/turkey/{city}`, `/turkey/property/{slug}` and the same under `/en/...` (`url.locale` middleware =
  `ForceUrlLocale`; does not change the visitor's saved language). `POST /turkey/property/{slug}/inquiry`
  (throttle 10/min) → `Lead` with `source_channel = intl_tr` + Telegram admin alert with buyer/Dhaka/Turkey times.
- **Views**: `pages/international/hub|show`, partials `inquiry-form`, `price-block`; components
  `intl-property-card`, `intl-legal-disclaimer` (DRAFT text), `market-flag` (inline SVG — Windows shows flag emoji as "TR").
- **SEO/AEO**: canonical per language, hreflang bn/en/x-default (layout reads `$seo['alternates']`), geo meta per
  market, JSON-LD `@graph` (RealEstateListing + Offer in USD, BreadcrumbList, FAQPage, CollectionPage),
  answer-first hero, question H2s, filtered/paginated/thin pages `noindex`, sitemap adds hub/city/listing URLs in
  bn+en with `xhtml:link` alternates **only when the market is live**. Header nav shows Turkey link only when live.
- **Admin** (`/backend/international…`, sidebar group "ইন্টারন্যাশনাল"): list / create / edit / delete listings
  (photos → WebP + watermark + Cloudinary like BD), and "মার্কেট, রেট ও আইনি তথ্য": live toggle, WhatsApp per market,
  FX rates (`fx_rate_usd_bdt`, `fx_rate_try_bdt`, `fx_rate_myr_bdt`, date auto-saved), market facts CRUD with stale warning.
  BD admin catalog/directory now query `inCountry('BD')`; BD edit of a TR listing redirects to the intl editor.
- **Bangla grammar**: use `bn_in` / `bn_of` from `config/markets.php` ("তুরস্কে", "ইস্তাম্বুলের"), never "তুরস্ক-এ".
- Tests: `CountryIsolationTest`, `InternationalTurkeyPagesTest`, `AdminInternationalPropertyTest`. Suite: 173 green.
- Checked in a browser (desktop + 375px mobile) on a scratch SQLite DB: hub, listing, inquiry submit, bn→en switch.

**Owner must do before switching Turkey live:**

1. Approve / rewrite the disclaimer text (`resources/views/components/intl-legal-disclaimer.blade.php`).
2. Review hub hero + FAQ wording (`InternationalPropertyController::hubFaqs`, `pages/international/hub.blade.php`),
   especially the legal sentences about foreign ownership and Bangladesh Bank rules.
3. Add market fact `TR / citizenship_min_investment_usd` with the official source URL (FAQ shows the number only then).
4. Set FX rates and the Turkey WhatsApp number in admin.
5. Add at least 6 real listings (or 2 guides) so the hub becomes indexable.
6. Run migrations on production **after a DB backup**, merge branches, `npm run build` is already committed.
7. Then add the Markets section to `public/llms.txt` and submit the sitemap again in Search Console.

**Not done yet (next):** Malaysia foreign-buyer / stamp-duty calculator (Phase 3, when MY starts), Turkey guide series and
`/turkey/guides` URL (Phase 4), Malaysia hub text (hub hero/FAQ are Turkey-specific today), admin visual check of the
international form in a browser (covered by tests only), the site chat widget popup can cover the mobile
"video tour" pill until dismissed (existing widget behaviour).

## 5d. Phase 2 — International Chahida (built 2026-12-03, same branch)

- Separate short form per market: `/turkey/chahida`, `/en/turkey/chahida` (`InternationalDemandController`,
  view `pages/international/chahida`). The BD Chahida wizard is untouched except a "Turkey?" banner shown only when TR is live.
- Saves `BuyerDemand` with `country = TR`, `budget_currency = USD` (new column, migration `2026_12_03_000001`),
  `purpose`, `preferred_areas` = cities, and `criteria_details`: `room_formats`, `completion`, `citizenship_required`,
  `installment_required`, `buyer_country`, `buyer_timezone`, `contact_channel`, `locale`. Redirects to the normal
  `/chahida/{code}` success page (now shows `intl-property-card` for foreign matches).
- Matching: `BuyerDemandMatchService::findMatchingPropertiesForRequirement` delegates non-BD demands to
  `InternationalDemandMatchService` (city, budget with FX conversion, rooms, completion; hard filters citizenship /
  installment). `matchNewProperty` now runs for TR/MY listings but only against demands of the same country.
  BD demands can never match TR listings and vice versa (tested).
- Notification links use `Property::publicUrl()` (push, WhatsApp text, Telegram, both demand emails) — BD URLs unchanged.
- Admin demands page shows a country + purpose badge and USD budgets.
- Tests: `InternationalChahidaTest` (8). Suite: 181 green. Browser-checked on mobile (form, chips, submit → success page with matches).
- Local MySQL migrated (backup in `D:\laragon\www\projects\real-estate\db-backups\`).

## 5e. Phase 3 — Calculators (built 2026-12-03, same branch)

- `InternationalCalculatorController`: `/turkey/cost-calculator` (Turkey only) and `/{market}/rental-yield-calculator`,
  bn + en, `WebApplication` + `FAQPage` schema, noindex until the market is live, listed in the sitemap when live.
- Cost calculator adds to the price: `tapu_fee_percent`, `valuation_report_fee_usd`, `legal_fee_percent`,
  `agency_commission_percent`, `notary_translation_fee_usd` — **all from `market_facts`**, each line shows source + verified
  date (amber when stale). Missing fact → empty editable field + "no verified rate yet" note; total warns that costs may be
  higher. Citizenship box appears only if `citizenship_min_investment_usd` exists. Totals in USD, ≈ ₺ and ≈ ৳.
- Rental yield: price, monthly rent, Aidat, management %, empty months, `annual_property_tax_percent` (fact or user input)
  → gross / net yield, yearly & monthly net (USD + ≈ ৳), payback years. Defaults are labelled as examples.
- Linked from hub ("হিসাব করুন" tools row), each listing (`?price=` prefilled), BD `/calculators` (when TR live).
- Mobile: label above input, floating "মোট" / "নেট রিটার্ন" pill (left) above the bottom nav.
- Admin markets page lists all fact keys the site reads.
- Tests: `InternationalCalculatorTest` (6). Suite: 187 green. Browser-checked; maths verified (4% of $420,000 = $16,800).

## 5f. Phase 4 — Guides + live FX (built 2026-12-04, same branch)

- `guides.market` (TR / MY / null, migration `2026_12_04_000001`). Admin guide form has a "দেশ / মার্কেট" select;
  `guide:publish` reads `"market"` from the JSON. `/turkey/guides` (+ `/en/`) lists published guides with
  `market = TR` (ItemList + Breadcrumb schema, noindex while empty or market not live). Hub "Guides" block uses the
  market column. Guide pages themselves stay at `/guides/{slug}`.
- **3 Turkey guide drafts (`is_published: false`) — owner must review before publishing:**
  `content/guides/turkey-property-buying-guide-bangladeshi-nrb-2026.json`,
  `content/guides/turkey-tapu-title-deed-verification-checklist-bangladeshi-buyers.json`,
  `content/guides/turkey-room-format-net-gross-sqm-city-guide-istanbul-antalya-alanya.json`.
  Answer-first intro, question FAQs, tables; no legal numbers (they point to the calculators / market_facts).
  Load with `php artisan guide:publish --file=content/guides/<file>.json`, then publish in admin after review.
- **FX auto-sync**: `App\Services\ExchangeRateSyncService` (open.er-api.com, USD base, no key, no user data sent)
  → `fx_rate_usd_bdt`, `fx_rate_try_bdt`, `fx_rate_myr_bdt`, `fx_rates_updated_at`, `fx_rates_source`.
  Command `php artisan fx:sync`; scheduled daily 06:00 **only if** admin ticks "অটো আপডেট" (`fx_auto_sync`).
  For hosts without a scheduler: `GET /api/cron/sync-fx?key=CRON_SECRET`. Admin has "এখনই রেট আপডেট করুন".
  A failed fetch keeps the old rates. Manual edits mark the source as `manual`.
- Tests: `InternationalGuidesAndFxTest` (8). Suite: 195 green. Local MySQL migrated (backup in db-backups).

## 5g. Malaysia support (built 2026-12-02, same branch, not live)

- Merged into `develop` in the main `laravel-site` folder on 2026-12-02 (owner asked to keep all work there). No worktree any more.
- `App\Services\MarketCopy`: per-market hub hero, chips, buying steps and hub FAQs (TR + MY). DRAFT wording.
- Hub: MY shows a bedrooms filter (`beds`, 4 = 4+), budget steps in RM (`config/markets.php` `budget_steps`),
  no citizenship filter. Listing: bedrooms, sqft (+ m²), tenure + lease years, price per sqft, MY FAQ
  (foreign eligibility, state minimum, state consent). Chahida: RM budget, bedrooms chips, matching on bedrooms.
- Cost calculator now works for both: MY facts `stamp_duty_percent`, `legal_fee_percent`, `state_consent_fee_myr`,
  `agency_commission_percent`; threshold per state from `foreign_min_price_myr_<city_slug>`
  (e.g. `foreign_min_price_myr_kuala_lumpur`) with a state picker. Rental calculator says "maintenance fee" for MY.
- Tests: `InternationalMalaysiaTest` (3) + updated calculator test. Suite: 198 green. Browser-checked MY listing (mobile).
- Before MY goes live: owner reviews MarketCopy MY text, adds MY market facts with sources, MY listings.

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

- ~~Which country first?~~ → **Turkey** (owner, 2026-12-01).
- Legal disclaimer text: to be approved by owner / lawyer.

---

## Progress Log (newest first)

| Date | Agent | Step | Notes |
|---|---|---|---|
| 2026-12-02 | Claude Code | Merged to main | develop (4e2b6eb) fast-forwarded to `main` and pushed — deploys to production. Production needs `php artisan migrate` (6 new intl migrations) after a DB backup. TR/MY stay hidden until admin ticks live. |
| 2026-12-02 | Claude Code | Country switcher, step-by-step intl Chahida, verified facts + source watch | Header/mobile country switcher (BD/TR/MY; admins see non-live markets as Preview). Intl Chahida is now a one-question-per-screen wizard (same field names). Migration `2026_12_05_000001` adds `watch_keywords`, `source_hash`, `source_checked_at`, `needs_review` to `market_facts` and seeds (outside tests, never overwriting): TR tapu 4% (Law 492 / GİB), TR citizenship USD 400,000 (invest.gov.tr), MY foreigner residential stamp duty 8% from 2026-01-01 (Finance Act 2025, LHDN page), KL foreign minimum RM1M (iProperty; blocks bots → manual check). `MarketFactSourceWatcher` + `facts:check-sources` (daily 06:30, cron URL `/api/cron/check-fact-sources?key=`) compares only keyword sentences; on change sets `needs_review` (calculator shows ⚠️) + Telegram admin alert; never changes numbers. Admin: “এখনই চেক করুন”, “দেখেছি, ঠিক আছে”. Not seeded (no official figure found): Selangor/other state minimums, MY state consent fee, MY legal fee scale, TR döner sermaye. 206 tests green. Local DB migrated (backup `db-backups/propertykoi-before-fact-watch-202612020733.sql`). |
| 2026-12-02 | Claude Code | Market menu + friendly copy + MY guide | On /turkey, /malaysia pages the header, mobile menu, bottom bar and footer show market links (cities, guides, cost + rental calculators, chahida, back to BD) via `partials/intl-nav.blade.php`; BD-only items (map, BD calculators) hidden there. `MarketCopy` rewritten in a casual, conversational tone (owner wants informal text everywhere). New draft `content/guides/malaysia-property-buying-guide-bangladeshi-nrb-2026.json` (market MY, unpublished, loaded locally). 200 tests green. Still open: MM2H calculator, video tour in visit scheduler, rest of intl views in casual tone. |
| 2026-12-02 | Claude Code | Merged to develop | `feature/intl-phase-1-turkey` merged into `develop` in `laravel-site`; worktree `laravel-site-intl` removed. Preview: `/turkey`, `/malaysia` (admin only until live). Local MySQL already migrated. 199 tests green. Not on production yet. |
| 2026-12-02 | Claude Code | Market links for all live markets | `MarketService::liveCodes()`; nav, calculators page and BD Chahida banner now list every live market (TR + MY), not only TR. Local preview URL: `http://localhost/projects/real-estate/laravel-site/public/intl/` (junction `laravel-site/public/intl` -> worktree `public`, git-excluded locally; worktree `.env` APP_URL set to that; phpunit pins APP_URL=http://localhost). 199 tests green. |
| 2026-12-02 | Claude Code | Malaysia support | MarketCopy, MY filters/listing/Chahida/cost calculator. Worktree `laravel-site-intl`. 198 tests green. Layout 500 fix (supported_locales fallback) also committed on `develop` (f9a852c) and cherry-picked here. |
| 2026-12-04 | Claude Code | Phase 4 built | /turkey/guides, guide market tag, 3 unpublished Turkey guide drafts, FX auto-sync (command + schedule + cron URL + admin). 195 tests green. Remaining: owner go-live checklist (5c), Malaysia. |
| 2026-12-03 | Claude Code | Phase 3 built | Turkey cost + rental yield calculators from market_facts. 187 tests green. Next: Phase 4 guides + live FX, then owner go-live checklist. |
| 2026-12-03 | Claude Code | Phase 2 built | International Chahida + country-aware matching on `feature/intl-phase-1-turkey`. 181 tests green. Next: Phase 3 calculators. |
| 2026-12-02 | Claude Code | Phase 1 Turkey built | On `feature/intl-phase-1-turkey`: data model, admin, public hub/city/listing (bn+en), inquiry/video tour, SEO/AEO, sitemap. 173 tests green, browser-checked on scratch DB. Turkey NOT live; see 5c owner checklist. Not merged. |
| 2026-12-01 | Claude Code | Phase 0 complete | Steps 0.1–0.9 done on `feature/intl-phase-0`, 158 tests green. Migrations NOT yet run on any real DB (checked with `migrate --pretend` on MySQL). Not merged to `develop`. Next: owner picks first country → Phase 1. |
| 2026-12-01 | Claude Code | Setup | Branch `feature/intl-phase-0` created, baseline 147 tests green, this roadmap written. |
