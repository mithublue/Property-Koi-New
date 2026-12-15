# Newsletter System: আর্কিটেকচারাল প্ল্যান

> নিউজলেটারের কাজে হাত দেওয়ার আগে এটা পড়ো। কোনো ধাপ শেষ হলে নিচের **Progress Log** আপডেট করো।

- শুরু: 2026-12-03
- ব্রাঞ্চ: `develop`
- অবস্থা: **শুধু প্ল্যান। কোনো কোড লেখা হয়নি।**
- লাইন নম্বরগুলো কমিট `3699f89`-এর।

---

## ১. এক নজরে

নিউজলেটার আলাদা মডিউল হবে। অ্যাডমিনে `/backend/newsletter/...`, কোড `App\Services\Newsletter\`-এ।

```
ফর্ম / ইমপোর্ট ──► কন্টাক্ট + লিস্ট ──┐
                                     ├─► ক্যাম্পেইন ─► প্রাপকের সারি (DB) ─► tick ─► SMTP
ব্লগ পাবলিশ ──► অটো-ক্যাম্পেইন ───────┘                                      │
                                         ওপেন পিক্সেল / আনসাবস্ক্রাইব ◄──────┘
```

পাঁচটা মূল সিদ্ধান্ত:

1. **Queue worker লাগবে না।** সারি থাকবে ডেটাবেজে। প্রতি মিনিটে একটা `tick` কিছু ইমেইল পাঠাবে।
2. **tick তিনভাবে চলবে:** scheduler, `/api/cron/newsletter-tick` URL, আর "পাঠাও" চাপলে বা ব্লগ পাবলিশ হলে সাথে সাথে একবার।
3. **নতুন Composer প্যাকেজ নয়।** `vendor` গিটে নেই, আর `public/deploy.php` `composer install` চালায় না। নতুন প্যাকেজ দিলে লাইভ সাইট ভাঙবে।
4. **একজনকে একই মেইল দুবার নয়।** একই ব্লগের মেইলও দুবার নয়। ডেটাবেজের unique নিয়ম এটা আটকাবে।
5. **যে আনসাবস্ক্রাইব করেছে, সে আর মেইল পাবে না।** কন্টাক্ট মুছে আবার ইমপোর্ট করলেও না।

## ২. এখনকার কোডে যা আছে

| বিষয় | এখন যা আছে | প্ল্যানে এর মানে |
|---|---|---|
| নিউজলেটার | কিছু নেই। `subscriber` শুধু ইউজারের একটা রোল | শূন্য থেকে শুরু, পুরোনো ডেটা সরাতে হবে না |
| মেইল | `AppServiceProvider` `adm_mail_*` সেটিংস থেকে SMTP বসায় | Newsletter-এর ডিফল্ট এখান থেকেই আসবে |
| মেইল পাঠানো | সব সরাসরি রিকোয়েস্টের ভিতরে, কোনো Job নেই | অনেক মেইলে চলবে না, তাই DB সারি |
| Encryption | Laravel 13 `scheme` পড়ে, `encryption` পড়ে না | Newsletter মেইলারে `scheme` বসাতে হবে (৫.১) |
| সেটিংস পেজ | সব ট্যাব একটা ফর্মে। যে ট্যাবই সেভ করো, **সব ট্যাবের ফিল্ড** সেভ হয় (`SettingsController:612`) | Newsletter ট্যাবের **আলাদা ফর্ম** লাগবে |
| `Setting::get` | ডিফল্ট মানও ১ ঘণ্টা ক্যাশে রাখে | একটা key-র ডিফল্ট শুধু এক জায়গায় লেখা থাকবে |
| Cron key | অ্যাডমিন দেখায় `adm_cron_secret_key`, রাউট মেলায় `CRON_SECRET`। **দুটো আলাদা** | নতুন রাউটে এটা ঠিক করে নিতে হবে (৫.৩) |
| সময় | অ্যাপ UTC-তে চলে | UI-তে ঢাকার সময়, DB-তে UTC |
| ক্যাশ | গাইড লাইভে পাঠালে `cache:clear` চলে | সারি বা লিমিটের হিসাব ক্যাশে রাখা যাবে না |
| এডিটর | TinyMCE `public/assets/vendor/tinymce`-এ কমিট করা | ক্যাম্পেইন এডিটরেও এটাই |
| ট্যাগ | `MessageTemplateService::renderText()` `%name%` বদলায় | এটাই ব্যবহার, তবে মান আগে HTML-escape করতে হবে |
| ডিপ্লয় | `main`-এ push হলে pull আর `migrate` নিজে চলে | মাইগ্রেশন একাই নিরাপদ হতে হবে |

### ব্লগ (Guide) পাবলিশ হওয়ার সব পথ

| # | পথ | মডেল ইভেন্ট হয়? |
|---|---|---|
| 1 | অ্যাডমিনে নতুন গাইড, `Admin\GuideController@store` | হ্যাঁ |
| 2 | অ্যাডমিনে এডিট, `@update` | হ্যাঁ |
| 3 | স্ট্যাটাস টগল, `@togglePublished` | হ্যাঁ |
| 4 | **বাল্ক Publish, `@bulkAction` (লাইন 388)** | **না, সরাসরি query update** |
| 5 | "লাইভে পাঠাও", `GuidePublisherService::publish` | হ্যাঁ। লাইভ সাইটে এটা ৬ নম্বর পথ হয়ে ঢোকে |
| 6 | API `POST /api/v1/guides` (নতুন বা `update_existing`) | হ্যাঁ |
| 7 | API `PUT/PATCH /api/v1/guides/{id}` | হ্যাঁ |
| 8 | `php artisan guide:publish` | হ্যাঁ |
| 9 | সিডার: অ্যাডমিন বাটন, ইনস্টলার, `db:seed` | হ্যাঁ, একসাথে অনেকগুলো |
| 10 | সরাসরি SQL | না |

শুধু মডেল ইভেন্টে ভরসা করলে ৪ ও ১০ বাদ পড়বে। তাই ইভেন্টের সাথে একটা **sweep** থাকবে (৫.৪)।

`public/deploy.php`-ও গাইড সেভ করে, তবে শুধু কভার ছবি বদলায়। sweep তাতে মেইল পাঠাবে না।

## ৩. ডেটাবেজ

নতুন ১০টা টেবিল। মাইগ্রেশন MySQL ও SQLite দুটোতেই চলতে হবে। ফাইলের তারিখ `2026_12_05_000001`-এর পরে হবে।

| টেবিল | মূল কলাম | নিয়ম |
|---|---|---|
| `newsletter_lists` | name, subscription_message | Audience Count হিসাব করে দেখাবে, জমা রাখবে না |
| `newsletter_contacts` | email, বাকি ১৬ ফিল্ড (§৪.৫), email_check (unchecked/valid/invalid/unknown), unsubscribe_token | email ছোট হাতের অক্ষরে, unique |
| `newsletter_contact_list` | contact_id, list_id, status (pending/active), source, form_id, confirm_token, confirm_sent_at, confirmed_at, consent_ip | contact + list unique |
| `newsletter_suppressions` | email, reason (unsubscribed/bounced/manual) | email unique। কন্টাক্ট মুছলেও থাকে |
| `newsletter_forms` | name, public_key, type, status, list_id, fields (JSON), double_opt_in, button_text, success_message | public_key unique |
| `newsletter_campaigns` | type (manual/blog), title, subject, preheader, body_html, from_email, from_name, reply_to, status, scheduled_at, started_at, completed_at, created_by | subject খালি হলে title |
| `newsletter_campaign_list` | campaign_id, list_id | দুটো মিলে unique |
| `newsletter_recipients` | campaign_id, contact_id (nullable), email, name, status, attempts, next_attempt_at, claimed_at, sent_at, error, track_token, open_count, first_opened_at | campaign + email unique; index (status, next_attempt_at) |
| `newsletter_opens` | recipient_id, opened_at | IP রাখা হবে না |
| `newsletter_guide_dispatches` | guide_id (nullable), slug, campaign_id, result (sent/held/skipped), reason | guide_id unique, slug unique |

শেষ টেবিলে guide_id আর slug দুটোই থাকে। slug বদলালে বা গাইড মুছে আবার বানালেও দ্বিতীয় মেইল যাবে না।

**জরুরি:** এই টেবিলের মাইগ্রেশনই এখনকার সব পাবলিশড গাইডকে `skipped` হিসেবে ঢোকাবে। না হলে ডিপ্লয়ের পর ৫০+ পুরোনো ব্লগ "নতুন" মনে হবে।

### ক্যাম্পেইনের স্ট্যাটাস

| DB | Campaigns ফিল্টার | Campaigns লেবেল | ড্যাশবোর্ড লেবেল |
|---|---|---|---|
| `draft` | Draft | Draft | দেখাবে না |
| `scheduled` | Published | Scheduled | Queued |
| `running` | Published | Sending | Running |
| `paused` | Published | Paused | Paused |
| `completed` | Published | Sent | Completed |
| `cancelled` | Published | Cancelled | Cancelled |

প্রাপকের স্ট্যাটাস: `queued → sending → sent`, অথবা `failed` / `skipped`।

## ৪. ফিচার ধরে ডিজাইন

### ৪.১ সেটিংস ট্যাব "Newsletter"

- `admin/settings.blade.php` ৩৯৭৮ লাইনের। তাই ট্যাবটা আলাদা partial হবে: `admin/settings/newsletter.blade.php`।
- partial-টা মূল `<form>`-এর **বাইরে** বসবে, `penalty` আর `wpimport` ট্যাবের মতো। সেভ: `POST /backend/newsletter/settings`।
- `settings.blade.php`-এ বদলাতে হবে: `validTabs` (লাইন 36), ট্যাব বাটন, আর কমন সেভ বাটন লুকানোর তিন জায়গা (73, 2673, 3181)।

| অংশ | ফিল্ড (`adm_newsletter_*`) | ডিফল্ট |
|---|---|---|
| SMTP | mode, host, port, encryption, username, password | mode = `inherit`: এখনকার `adm_mail_*` মান দেখাবে ও ব্যবহার করবে |
| Sender | from_email, from_name, reply_to | `adm_mail_from_*`; reply_to = `adm_site_email` |
| Appearance | confirmation_page (URL বা পেজ) | নিজস্ব ধন্যবাদ পেজ |
| Messages | subscribed, check_email, already_subscribed, confirmed, invalid, আর ভেরিফিকেশন ইমেইলের subject ও body | সহজ বাংলায় তৈরি লেখা |
| reCAPTCHA | enabled, site_key, secret, min_score | বন্ধ (v3) |
| Slack | enabled, webhook_url, notify_subscribe, notify_campaign | বন্ধ |
| ব্লগ অটো | blog_enabled, blog_lists, blog_content (excerpt/full) | বন্ধ |
| গতি | per_minute, per_day | 20, 400 |

- "আলাদা SMTP ব্যবহার করো" চাপলে mode = `custom`। ফিল্ডগুলো তখন এখনকার মান দিয়ে ভরা থাকবে। `inherit`-এ কপি জমা হয় না, তাই মূল SMTP বদলালে নিউজলেটারও সাথে বদলাবে।
- পাসওয়ার্ড `Crypt` দিয়ে জমা হবে। ফর্মে দেখানো হবে না। খালি রেখে সেভ করলে আগেরটা থাকবে।
- `inherit` থেকে প্রথমবার `custom` করলে মূল SMTP-র পাসওয়ার্ডটা কপি হবে, যদি নতুন কিছু না লেখা হয়।
- Slack webhook শুধু `https://hooks.slack.com/` দিয়ে শুরু হলে নেবে।
- Emaily-র `Messages`, `reCAPTCHA`, `Slack` ট্যাবের ভিতরের ফিল্ড দেখা যায়নি। উপরের ফিল্ডগুলো আমাদের প্রস্তাব।

### ৪.২ ব্লগ পাবলিশ অটো-নিউজলেটার

- চালু থাকলে নতুন ব্লগ = নতুন `blog` ক্যাম্পেইন। যাবে সেটিংসে বাছা লিস্টে।
- ইমেইলে কভার, শিরোনাম, সংক্ষিপ্ত বিবরণ (বা পুরো লেখা) আর "পুরোটা পড়ো" বাটন।
- ক্যাম্পেইনটা সাধারণ ক্যাম্পেইনের তালিকায়ও দেখা যাবে। ওপেন রেটও পাওয়া যাবে।
- কীভাবে ধরা হবে: ৫.৪।

### ৪.৩ ক্যাম্পেইন

**লিস্ট পেজ:** All / Published / Draft ফিল্টার, সার্চ, তারিখ ফিল্টার, পেজিনেশন। কলাম: Title, Date, Campaign Status, Open Rate, Unique Opens, Campaign Start Time। বাল্ক অ্যাকশন: Draft মুছো, কপি করো, বাতিল করো।

**এডিটর:**
- TinyMCE, সাথে "ব্লক বসাও" মেনু: হেডার, লেখা, ছবি, বাটন, ডিভাইডার, দুই কলাম, ব্লগ কার্ড, প্রপার্টি কার্ড। সব ব্লক ইমেইল-নিরাপদ টেবিল HTML।
- ট্যাগ: `%name%`, `%email%`, `%unsubscribe_url%` আর কন্টাক্টের বাকি ফিল্ড। নাম না থাকলে বিকল্প লেখা: `%name|বন্ধু%`।
- Preheader, Contact Lists (একাধিক), Schedule Date & Time (ঢাকার সময়)।
- Sender Email, Sender Name, Reply-To **বাধ্যতামূলক**। সেটিংসের মান দিয়ে ভরা থাকবে।
- সেভের সময় `<script>`, `<iframe>` ও ফর্ম বাদ যাবে। পাঠানোর সময় CSS inline হবে। `css-to-inline-styles` Laravel-এর সাথেই আছে।
- পাঠানো শুরু হলে বডি ও লিস্ট লক। বদলাতে চাইলে কপি করে নতুন ক্যাম্পেইন।

**অ্যাকশন:**

| বাটন | কাজ |
|---|---|
| Send Test Email | এক বা একাধিক ঠিকানায়। রিপোর্টে গোনা হবে না। subject-এ `[TEST]` |
| Update Recipients | Draft/Scheduled: লিস্টের সাথে পুরো মেলাবে। Running/Paused: শুধু নতুনদের যোগ করবে। Completed: বন্ধ |
| View Recipients | মোডালে Total Recipients আর পেজ ধরে তালিকা |
| Open Tracking | মোডালে Name ও Email, Open Count, Open Timestamps |
| Pause / Resume / Cancel | চলার মাঝেও কাজ করবে |
| Retry failed | শুধু যেগুলো `failed` |

Scheduled ক্যাম্পেইন শুরু হওয়ার ঠিক আগে প্রাপক আরেকবার রিফ্রেশ হবে।

### ৪.৪ ড্যাশবোর্ড

- পেজ: `/backend/newsletter`।
- কলাম: Title, Status, Total Emails, Sent, Queued, Failed, Opened, Open Rate, Scheduled Start, Campaign Start Time।
- হিসাব: Total = sent + queued + failed। Queued-এর মধ্যে `sending`-ও। Open Rate = যতজন ওপেন করেছে ÷ sent। sent শূন্য হলে 0%।
- উপরে একটা লাইন: "শেষ tick কখন চলেছে"। ৫ মিনিটের বেশি হলে লাল, সাথে cron বসানোর নির্দেশ।
- পেজে নোট থাকবে: ওপেন রেট আন্দাজ মাত্র। Apple Mail নিজে ছবি খোলে, কেউ কেউ ছবি বন্ধ রাখে।

### ৪.৫ ফর্ম বিল্ডার

- **লিস্ট:** স্ট্যাটাস ফিল্টার, সার্চ, বাল্ক অ্যাকশন, কোড কপি বাটন।
- **সেটিং:** Target List, Form Type (`standalone`, `inline`), `Send email verification mail`, বাটনের লেখা, সফল হলে বার্তা।
- **১৭টা ফিল্ড:** Email, Name, Lastname, Middlename, Phone, Date of birth, Company name, Industry, Department, Job title, State, Postal code, Lead source, Salary, Country, City, Tags। Email মোছা যাবে না, সবসময় required।
- **Drag-and-drop:** ব্রাউজারের নিজস্ব drag আর Alpine। মোবাইলের জন্য ↑ ↓ বাটনও। প্রতি ফিল্ডে label, placeholder, required, রিমুভ। পাশে লাইভ প্রিভিউ।

**যেকোনো পেজে বসানো:**

| কোথায় | কীভাবে |
|---|---|
| ব্লগের ভিতরে | `[newsletter_form key="abc123"]` |
| সাইটের Blade পেজ, যেমন ফুটার | `<x-newsletter-form key="abc123" />` |
| অন্য যেকোনো পেজ বা সাইট | iframe কোড, `/newsletter/form/{key}` |

শর্টকোড বদলানো হবে `pages/guides/show.blade.php:189`-এ। PDF এক্সপোর্ট, SEO বর্ণনা ও ব্লগ ইমেইল থেকে শর্টকোড মুছে দিতে হবে। ফর্ম না পাওয়া গেলে কিছুই দেখাবে না।

**সাবমিটের ধাপ:** honeypot → IP লিমিট → reCAPTCHA → যাচাই → কন্টাক্ট সেভ।
- Double opt-in চালু: `pending`, ভেরিফিকেশন মেইল যায়। লিঙ্কে ক্লিক করলে `active`, তারপর Email Confirmation Page।
- বন্ধ: সাথে সাথে `active`।
- আগে আনসাবস্ক্রাইব করা কেউ ফিরতে চাইলে **সবসময়** ভেরিফিকেশন লাগবে। ক্লিক করলে তবেই suppression উঠবে।
- একই ইমেইলে ভেরিফিকেশন মেইল ১০ মিনিটে একবার। লিঙ্কের মেয়াদ ৭ দিন।
- ফর্ম দিয়ে আগের কন্টাক্টের ভরা ফিল্ড বদলানো যাবে না, শুধু খালি ফিল্ড ভরবে। না হলে অন্য কেউ কারও তথ্য পাল্টে দিতে পারে।

### ৪.৬ কন্টাক্ট লিস্ট

- **লিস্ট পেজ:** নাম, তৈরির তারিখ, Audience Count (`active`, আনসাবস্ক্রাইব বাদে)।
- **Custom Subscription Message:** লিস্টের বার্তা থাকলে সেটা, না হলে ফর্মের, না হলে সেটিংসের।
- **সাবস্ক্রাইবার টেবিল:** মোট সংখ্যা, নাম/ইমেইল সার্চ, একক Remove, Bulk Delete।
  - `Delete from this contact list`: শুধু এই লিস্ট থেকে।
  - `Delete from all contact lists`: সব লিস্ট থেকে, কন্টাক্টও মুছবে। পুরোনো রিপোর্ট ও suppression থাকবে।
- **Validate Emails:** ১০০টা করে চেক, প্রোগ্রেস বার সহ। দেখবে ফরম্যাট, ডোমেইনের MX/A রেকর্ড, ডিসপোজেবল ডোমেইন। আগে ফল দেখাবে, তারপর "অবৈধগুলো সরাও" বাটন। DNS সাড়া না দিলে `unknown`, সেটা মুছবে না। ইনবক্স সত্যিই আছে কি না, এভাবে জানা যায় না।
- **Bulk Import (.csv, .xlsx, .xls):**
  - SheetJS ফাইলটা **ব্রাউজারে** পড়বে। সার্ভারে ৫০০ সারি করে JSON যাবে। PHP-তে `.xls` পড়তে Composer প্যাকেজ লাগত।
  - SheetJS `0.20.3+` নিতে হবে `cdn.sheetjs.com` থেকে। npm-এর পুরোনো `xlsx` নয়, ওতে জানা নিরাপত্তা ত্রুটি আছে। ফাইল `public/assets/vendor/sheetjs/`-এ কমিট।
  - ধাপ: ফাইল → কলাম মেলানো → প্রিভিউ → ইমপোর্ট → রিপোর্ট (নতুন / আপডেট / বাদ / ভুল)।
  - CSV UTF-8 ধরে পড়তে হবে, না হলে বাংলা ভাঙবে। ফোনের শুরুর 0 যেন না হারায়।
  - "এরা ইমেইল পেতে রাজি" টিক দিতে হবে। ইমপোর্টে ভেরিফিকেশন মেইল যাবে না। suppression-এ থাকা ইমেইল বাদ।

## ৫. ইঞ্জিন

### ৫.১ মেইলার

`NewsletterMailer` `Mail::build([...])` দিয়ে আলাদা মেইলার বানাবে। গ্লোবাল মেইল কনফিগ বদলাবে না, তাই অ্যাকাউন্ট ভেরিফিকেশন মেইলে প্রভাব নেই।

| Encryption | কনফিগ |
|---|---|
| SSL | `scheme = smtps` |
| TLS | `scheme = smtp`, `require_tls = true` |
| None | `scheme = smtp`, `auto_tls = false` |

প্রতি মেইলে থাকবে: HTML ও plain text, preheader, ওপেন পিক্সেল, আনসাবস্ক্রাইব লিঙ্ক, `List-Unsubscribe` ও `List-Unsubscribe-Post` হেডার।

মেইলের সব লিঙ্কের শুরু `config('app.url')` থেকে আসবে, রিকোয়েস্টের host থেকে নয়। `AppServiceProvider` এখন host হেডার ধরে URL বানায়। সেটা নকল করে ভুয়া লিঙ্ক পাঠানো সম্ভব। লাইভে `APP_URL` ঠিক আছে কি না আগে দেখতে হবে।

### ৫.২ tick কী করে

`NewsletterDispatcher::tick()`, সর্বোচ্চ ২০ সেকেন্ড:

1. ব্লগ sweep (৫.৪)।
2. বাকি থাকা ভেরিফিকেশন মেইল পাঠায়।
3. সময় হওয়া ক্যাম্পেইন শুরু করে, প্রাপক রিফ্রেশ করে।
4. `queued` সারি একটা একটা করে দখল করে: `UPDATE ... SET status='sending' WHERE id=? AND status='queued'`। ১টা সারি বদলালে তবেই পাঠায়। তাই দুটো tick একসাথে চললেও ডাবল মেইল নেই।
5. পাঠানোর ঠিক আগে suppression আবার দেখে।
6. মিনিট ও দিনের লিমিট মানে। হিসাব `sent_at` থেকে, ক্যাশ থেকে নয়।
7. সব শেষ হলে `completed` করে, Slack-এ জানায়।

| সমস্যা | কী হবে |
|---|---|
| সাময়িক ভুল (4xx) | ৫ মিনিট, ৩০ মিনিট, ২ ঘণ্টা পরে আবার। তারপর `failed` |
| ঠিকানা নেই (550 5.1.x) | `failed`, আর suppression-এ `bounced` |
| **দৈনিক লিমিট শেষ (Gmail 550 5.4.5)** | প্রাপক `queued`-এ ফেরে, ২৪ ঘণ্টা পরে আবার |
| লগইন বা কানেকশন ভুল | প্রাপক `queued`-এ ফেরে। ক্যাম্পেইন `paused`, অ্যাডমিনকে Telegram/Slack |
| মাঝপথে সার্ভার বন্ধ, ১০+ মিনিট `sending` | `failed (অনিশ্চিত)`। নিজে আবার পাঠাবে না, কারণ মেইলটা হয়তো চলে গেছে |

পরে ফিরে আসা bounce মেইল ধরা এই প্ল্যানে নেই। তার জন্য ইনবক্স পড়তে হবে।

### ৫.৩ tick চালানো

- `routes/console.php`: `newsletter:tick`, প্রতি মিনিটে।
- `GET /api/cron/newsletter-tick?key=...`: scheduler না থাকলে cron-job.org প্রতি মিনিটে ডাকবে।
- `defer()`: "এখনই পাঠাও", ব্লগ পাবলিশ ও ফর্ম সাবমিটের রেসপন্স যাওয়ার পর একবার।
- নতুন রাউট key মেলাবে অ্যাডমিনে দেখানো `adm_cron_secret_key`-র সাথে, `hash_equals` দিয়ে। কোডে লেখা ডিফল্ট key চলবে না।

দুটোর কোনোটাই না থাকলে প্রথম ব্যাচের পর পাঠানো থেমে যাবে। তাই লাইভের আগে একটা cron **লাগবেই**।

### ৫.৪ ব্লগ sweep

প্রশ্ন একটাই: "কোন পাবলিশড গাইডের `newsletter_guide_dispatches`-এ সারি নেই?" এতে §২-এর ১০টা পথই ধরা পড়ে।

- কখন চলে: গাইড সেভ হলে (`Guide::saved` → `defer`, `always`), বাল্ক Publish-এর পরে, আর প্রতি tick-এ।
- অটো বন্ধ বা লিস্ট বাছা নেই → `skipped`।
- **অটো চালু করার মুহূর্তে** তখনকার সব পাবলিশড গাইড `skipped` হবে। না হলে চালু করলেই পুরোনো ব্লগের বন্যা।
- তুরস্ক/মালয়েশিয়ার গাইড, মার্কেট লাইভ নয় → অপেক্ষা, সারি বানাবে না।
- **এক ঘণ্টায় ৩টার বেশি** নতুন ব্লগ → বাকিগুলো `held`। Draft ক্যাম্পেইন হবে, অ্যাডমিন দেখে পাঠাবে। সিডার বা "সব লাইভে পাঠাও" থেকে বাঁচায়।
- আগে পাঠানো ব্লগ Draft করে আবার পাবলিশ করলে মেইল যায় না।
- জানা ফাঁক: সিস্টেম বসানোর দিন যে পুরোনো ব্লগ Draft অবস্থায়, সেটা পরে পাবলিশ করলে মেইল যাবে।

### ৫.৫ লোকাল থেকে ভুলে মেইল ঠেকানো

লাইভ ডেটাবেজ লোকালে আনলে আসল সাবস্ক্রাইবারও আসে। তাই `APP_ENV` `production` বা `testing` না হলে ক্যাম্পেইন আর অটো-ব্লগ বন্ধ, শুধু Send Test Email চলবে। ইনস্টলার লাইভে `APP_ENV=production` বসায়। লাইভে তা-ই আছে কি না দেখে নিতে হবে।

মেইল ড্রাইভার `log` হলে "পাঠাও" চাপলে সতর্ক করবে, কারণ তখন আসলে কিছু যায় না।

## ৬. রাউট ও ফাইল

| কী | কোথায় |
|---|---|
| অ্যাডমিন রাউট | `routes/web.php`, `backend` গ্রুপে, নাম `admin.newsletter.*` |
| পাবলিক পেজ (confirm, unsubscribe, iframe ফর্ম) | `routes/web.php`, `/newsletter/...`, `noindex` |
| সাবমিট, ওপেন পিক্সেল, এক-ক্লিক আনসাবস্ক্রাইব | `routes/api.php`, `/api/newsletter/...`। এখানে session ও CSRF নেই |
| অ্যাডমিন কন্ট্রোলার | `Admin\Newsletter\{Dashboard,Campaign,ContactList,Contact,Form,Import,Settings}Controller` |
| পাবলিক কন্ট্রোলার | `NewsletterController` |
| সার্ভিস | `Services\Newsletter\{NewsletterSettings,NewsletterMailer,NewsletterDispatcher,CampaignService,SubscriptionService,GuideNewsletterService,EmailValidationService,ContactImportService}` |
| মডেল | `Newsletter{List,Contact,Suppression,Form,Campaign,Recipient,Open,GuideDispatch}`, factory সহ |
| ভিউ | `admin/newsletter/*`, `pages/newsletter/*`, `emails/newsletter/*`, `components/newsletter-form` |
| মেনু | `layouts/admin.blade.php`-এর `$navStructure`-এ নতুন গ্রুপ "নিউজলেটার" |

- আনসাবস্ক্রাইব: লিঙ্ক খুললে একটা বাটন দেখাবে, বাটন চাপলে বন্ধ হবে। ইমেইল স্ক্যানার লিঙ্ক নিজে খুলে ফেলে, তাই শুধু GET-এ বন্ধ করা যাবে না। হেডারের এক-ক্লিক POST সাথে সাথে বন্ধ করবে।
- নতুন Tailwind ক্লাস লাগলে `npm run build` চালিয়ে `public/build` কমিট করতে হবে।
- পাবলিক লেখা ইনফর্মাল ও কথোপকথনের মতো। বাংলা ও ইংরেজি দুটোই।

## ৭. ধাপ

প্রতিটা ধাপ আলাদা করে শেষ ও মার্জ করা যাবে।

| ধাপ | কাজ | শেষ হয়েছে বুঝব যখন |
|---|---|---|
| **১. ভিত্তি** | টেবিল, মডেল, সেটিংস ট্যাব, মেইলার | Newsletter SMTP দিয়ে টেস্ট মেইল পৌঁছায়। General ট্যাব সেভ করলে Newsletter সেটিংস বদলায় না |
| **২. কন্টাক্ট** | লিস্ট, সাবস্ক্রাইবার, ইমপোর্ট, ভ্যালিডেশন | তিন ধরনের ফাইলই ইমপোর্ট হয়, বাংলা নাম ঠিক থাকে |
| **৩. ফর্ম** | বিল্ডার, এম্বেড, opt-in, আনসাবস্ক্রাইব, reCAPTCHA, Slack | ফর্ম → মেইল → ক্লিক → লিস্টে যোগ, পুরোটা চলে |
| **৪. ক্যাম্পেইন** | এডিটর, tick, cron, ওপেন ট্র্যাকিং | Scheduled ক্যাম্পেইন নিজে যায়, দুটো tick একসাথে চললেও কেউ দুবার পায় না |
| **৫. ড্যাশবোর্ড** | অ্যানালিটিক্স টেবিল, cron-এর অবস্থা | সংখ্যাগুলো প্রাপকের টেবিলের সাথে মেলে |
| **৬. ব্লগ অটো** | sweep, ব্লগ ইমেইল | §২-এর পথগুলোয় ঠিক একটা করে মেইল যায় |

আনসাবস্ক্রাইব (ধাপ ৩) ছাড়া ক্যাম্পেইন (ধাপ ৪) লাইভে যাবে না।

### যে টেস্টগুলো লাগবেই

- General ট্যাব সেভ → `adm_newsletter_*` অপরিবর্তিত; পাসওয়ার্ড HTML-এ নেই।
- SSL / TLS / None → ঠিক `scheme`।
- আনসাবস্ক্রাইব → মুছো → আবার ইমপোর্ট → তবু মেইল যায় না।
- একই প্রাপককে দুবার দখল করা যায় না। দৈনিক লিমিটের ভুলে কেউ `failed` হয় না।
- ব্লগ পাবলিশের পথ ১ থেকে ৯, বিশেষ করে বাল্ক। slug বদল, আবার পাবলিশ, একসাথে ১০টা।
- মাইগ্রেশনের পর পুরোনো গাইডে কোনো ক্যাম্পেইন হয় না।
- নামে `<script>` থাকলে ইমেইলে escape হয়।

## ৮. লাইভের আগে

- [ ] **গাইড API-র key বদলাও।** কোডে একটা ডিফল্ট key লেখা আছে (`VerifyGuideApiKey`)। লাইভে সেটা চালু থাকলে যে কেউ ব্লগ পাবলিশ করে সব সাবস্ক্রাইবারকে মেইল পাঠাতে পারবে।
- [ ] **`public/deploy.php`-এর টোকেন বদলাও, কোড থেকে সরাও।** টোকেনটা গিটে আছে। এটা দিয়ে যেকোনো `adm_*` সেটিং বদলানো যায়, নতুন SMTP সেটিংসও। ওই ফাইলে Cloudinary-র secret-ও আছে, সেটাও বদলাতে হবে।
- [ ] লাইভ `.env`: `APP_URL` ও `APP_ENV` ঠিক আছে।
- [ ] cron বসানো, ড্যাশবোর্ডে "শেষ tick" সবুজ।
- [ ] ডোমেইনে SPF, DKIM, DMARC। না থাকলে মেইল স্প্যামে যাবে।
- [ ] ডেটাবেজ ব্যাকআপ, তারপর `main`-এ push। push করলেই `migrate` চলে।
- [ ] আগে নিজেদের ৫–১০ জনের লিস্টে একটা ক্যাম্পেইন।

## ৯. মালিকের সিদ্ধান্ত লাগবে

উত্তর না এলে ডিফল্ট ধরে কাজ চলবে।

| প্রশ্ন | কেন | ডিফল্ট |
|---|---|---|
| কোন SMTP দিয়ে পাঠাব? | লোকালে Gmail সেট করা। সাধারণ Gmail দিনে প্রায় ৫০০ মেইল দেয়। অ্যাকাউন্ট ভেরিফিকেশন মেইলও একই লিমিট খায় | এখন Gmail, দিনে ৪০০। লিস্ট বড় হলে আলাদা মেইল সার্ভিস |
| হোস্টিংয়ে cron আছে? | না থাকলে cron-job.org লাগবে | cron-job.org |
| পুরোনো ইউজার ও বায়ারদের লিস্টে নেব? | তারা নিউজলেটারে রাজি হয়নি | না, শুধু ফর্ম ও ইমপোর্ট |
| ইমেইলের নিচে কোন ঠিকানা থাকবে? | অনেক দেশের আইনে অফিসের ঠিকানা লাগে | সাইটের নাম ও ইমেইল |

## ১০. চাওয়া ফিচার কোথায় আছে

| চাওয়া | প্ল্যানে | ধাপ |
|---|---|---|
| ১. Newsletter সেটিংস ট্যাব | ৪.১, ৫.১ | ১ (reCAPTCHA ও Slack কাজ করবে ৩-এ) |
| ২. ব্লগ অটো-নিউজলেটার | ৪.২, ৫.৪ | ৬ |
| ৩. ক্যাম্পেইন ও ওপেন ট্র্যাকিং | ৪.৩, ৫.২ | ৪ |
| ৪. ড্যাশবোর্ড | ৪.৪ | ৫ |
| ৫. ফর্ম বিল্ডার | ৪.৫ | ৩ |
| ৬. কন্টাক্ট লিস্ট | ৪.৬ | ২ |

---

## Progress Log (নতুনটা উপরে)

| তারিখ | কে | ধাপ | নোট |
|---|---|---|---|
| 2026-12-03 | Antigravity | ধাপ ২–৬ (সম্পূর্ণ সিস্টেম) | কন্টাক্ট লিস্ট, SheetJS বাল্ক ইমপোর্ট ও ভ্যালিডেশন, ফর্ম বিল্ডার (১৭ ফিল্ড, drag-and-drop, শর্টকোড, ডাবল অপ্ট-ইন, আনসাবস্ক্রাইব, reCAPTCHA, Slack), ক্যাম্পেইন এডিটর ও `tick` ডিসপ্যাচার, ওপেন পিক্সেল, ড্যাশবোর্ড, এবং ব্লগ অটো-নিউজলেটার sweep সম্পন্ন। সব টেস্ট পাস। |
| 2026-12-03 | Antigravity | ধাপ ১ (ভিত্তি) | ১০টি টেবিলের মাইগ্রেশন, ৯টি মডেল, `NewsletterSettings`, `NewsletterMailer`, আলাদা `Newsletter` সেটিংস ট্যাব ও টেস্ট ইমেইল endpoint তৈরি ও ৬টি ফিচার টেস্ট পাস। |
| 2026-12-03 | Claude Code | প্ল্যান | কোড পড়ে এই প্ল্যান লেখা। কোনো কোড হয়নি। |
