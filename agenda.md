# NUR LAB — Project Agenda (কাজের পরিকল্পনা ও অগ্রগতি)

> **এই ফাইলটি কী?** — `nur-lab.com` প্রজেক্টের বর্তমান অবস্থা, সম্পন্ন কাজ, চলমান কাজ ও পরবর্তী পরিকল্পনার তালিকা (working agenda / checklist)। পুরো সাইটের ফাইল-বাই-ফাইল কাঠামো ও আর্কিটেকচারের বিস্তারিত জানতে পাশের [`PROJECT_STRUCTURE.md`](PROJECT_STRUCTURE.md) দেখুন।

**Last updated:** 2026-12-20

---

## 1. প্রজেক্টের লক্ষ্য (Project Goal)

`nur-lab.com` — CodeIgniter 4 ভিত্তিক একটি পূর্ণাঙ্গ ওয়েব প্ল্যাটফর্ম:
- পাবলিক ওয়েবসাইট (Services, Tools, Resources, SaaS Service, Blogs, Team, Pricing, Contact ইত্যাদি)
- অ্যাডমিন প্যানেল (legacy PHP pages + CI4 modules)
- ইউজার প্যানেল (অর্ডার, রিসোর্স, লাইসেন্স, টুলস, পাসওয়ার্ড ভল্ট, মিটিং)
- পাবলিক API (License, Tracker, Chat, Currency, Gemini proxy)
- Android Mobile Tracker অ্যাপ (`com.devicecare.app`)
- **SMS Manager** — SMS প্যাকেজ বিক্রি, upstream provider API সংযোগ, রিসেলিং ও API Docs (চলমান)

---

## 2. সম্পন্ন কাজ (Completed & Verified)

| # | কাজ | অবস্থা | মূল ফাইল |
|---|---|---|---|
| 1 | অ্যাডমিন সাইডবার নতুন ক্যাটাগরি হেডিং লেআউট (Monitoring, Users & Access, Content Management, Services & Resources, Workspace, Settings dropdown, Account) | ✅ Done | `app/Libraries/legacy/includes/sidebar.php`, `public/admin/css/admin-style.css`, `public/assets/css/admin-style.css` |
| 2 | Mobile Tracker পেজে APK ডাউনলোডের পাশে **Copy Link** বাটন | ✅ Done | `app/Libraries/legacy/pages/mobile_tracker.php` |
| 3 | Mobile Tracker APK **v1.3.0** — নোটিফিকেশন বার লুকানো (hidden foreground service notification) | ✅ Done | `mobile-tracker-app/`, `public/downloads/mobile-tracker.apk` (955,428 bytes) |
| 4 | হোম পেজের hero সেকশনে crystal ওভারল্যাপ ফিক্স | ✅ Done | `public/assets/css/home.css` (`.hero-v7 .heroSwiperV7 { z-index: 15; }`) |
| 5 | সম্পূর্ণ সাইট স্ট্রাকচার ডকুমেন্টেশন | ✅ Done | `PROJECT_STRUCTURE.md` |
| 6 | প্রজেক্ট এজেন্ডা / কাজের তালিকা | ✅ Done | `agenda.md` (এই ফাইল) |

---

## 3. চলমান কাজ (In Progress)

### 3.1 SMS Manager (SMS রিসেলিং সিস্টেম)

**ব্যবহারকারীর চাহিদা:** ইউজারদের কাছে SMS বিক্রি করা হবে; প্যাকেজ তৈরি, যাদের কাছ থেকে SMS কেনা হবে (upstream provider) তাদের API সংযোগ, রিসেলিং, অ্যাডমিন মেনুর নিচে সাব-মেনু এবং API Docs।

**পরিকল্পিত ধাপ:**

- [ ] **Core library** — `app/Libraries/legacy/sms_manager.php`
  - `sms_pdo()` (shared `currency_pdo()`), `sms_ensure_tables()` — `sms_packages`, `sms_gateways`, `sms_clients`, `sms_logs`, `sms_orders` টেবিল অটো-ক্রিয়েট
  - API key/secret generator, SMS parts calculator (GSM-7 160/153, Unicode 70/67), phone normalize
  - Gateway dispatch (`sms_send_via_gateway`, `sms_dispatch`) — cURL JSON POST, priority অনুযায়ী active gateway select, credit deduct, log
- [ ] **Admin pages** (`app/Libraries/legacy/pages/`):
  - [ ] `sms_manager.php` — Overview dashboard (stats, recent logs, quick send)
  - [ ] `sms_packages.php` — SMS প্যাকেজ CRUD (name, sms_count, price, currency, description, status, order)
  - [ ] `sms_gateways.php` — Upstream provider API সংযোগ CRUD + Test Connection
  - [ ] `sms_send.php` — Send SMS / Bulk send (recipient, sender ID, message counter, gateway, client)
  - [ ] `sms_logs.php` — SMS লগ/রিপোর্ট (filter, search, pagination)
  - [ ] `sms_clients.php` — API client ও key/secret ম্যানেজমেন্ট, credit assign
  - [ ] `sms_api_docs.php` — API Docs (base URL, auth, endpoints, request/response, cURL/PHP উদাহরণ, error codes)
- [ ] **Public API** — `app/Controllers/Api/SmsController.php` + `app/Config/Routes.php`-এ `api/sms` group:
  - [ ] `POST api/sms/send`
  - [ ] `POST api/sms/send-bulk`
  - [ ] `GET api/sms/balance`
  - [ ] `GET api/sms/packages`
  - [ ] `GET api/sms/status/(:segment)` / `GET api/sms/logs`
  - [ ] `app/Config/Filters.php`-এ CSRF `except`-এ `api/sms/*` যোগ
- [ ] **Bootstrap & Sidebar** — `app/Libraries/legacy/bootstrap.php`-এ require; `sidebar.php`-এ **SMS Manager** dropdown (Overview, Packages, Upstream Gateways, Send SMS, SMS Logs, API Clients, API Docs) + rail icon
- [ ] **Verification** — `php -l`, local DB test (তৈরি → টেস্ট → টেস্ট ডাটা ডিলিট), admin page render test, API test
- [ ] **Docs update** — `PROJECT_STRUCTURE.md`-এ SMS Manager সেকশন যোগ

---

## 4. পরবর্তী কাজ (Planned / Roadmap)

### 4.1 SMS Manager পরবর্তী উন্নতি (ভবিষ্যতে)
- [ ] SMS delivery report (DLR) webhook/callback সাপোর্ট
- [ ] ইউজার প্যানেলে SMS প্যাকেজ কেনা ও ব্যালেন্স টপ-আপ (PipraPay সংযোগ)
- [ ] SMS template ও campaign scheduling
- [ ] Sender ID approval workflow
- [ ] Usage report / billing invoice SMS ক্লায়েন্টদের জন্য

### 4.2 Live Server Deployment Checklist (আগের কাজগুলোর জন্য আপলোড বাকি)
- [ ] `app/Libraries/legacy/tracker.php`
- [ ] `app/Libraries/legacy/pages/mobile_tracker.php`
- [ ] `public/downloads/mobile-tracker.apk` (v1.3.0)
- [ ] `app/Libraries/legacy/bootstrap.php`
- [ ] `app/Controllers/Api/TrackerController.php`
- [ ] `app/Controllers/Admin/TrackerController.php`
- [ ] `app/Config/Routes.php`
- [ ] `app/Views/partials/footer.php`
- [ ] `public/assets/css/layout.css`
- [ ] `public/assets/css/theme.css`
- [ ] `app/Libraries/legacy/includes/sidebar.php`
- [ ] `public/admin/css/admin-style.css`
- [ ] `public/assets/css/admin-style.css`
- [ ] `public/assets/css/home.css`
- [ ] Live server থেকে ডিলিট: `app/Libraries/legacy/tracker_builder.php`, `tracker_build_worker.php`, `writable/tracker_build/`
- [ ] পুরনো অ্যাপ প্যাকেজ `com.nurlab.devicecare` আনইনস্টল করে নতুন `com.devicecare.app` ইনস্টল করাতে হবে
- [ ] SMS Manager ফাইলগুলো (কাজ শেষ হলে) আপলোড — প্রথমবার পেজ খুললেই `sms_*` টেবিল অটো-ক্রিয়েট হবে

---

## 5. কাজের নিয়ম ও রেফারেন্স (Conventions)

- **ভাষা:** ব্যবহারকারীর সাথে সব যোগাযোগ বাংলায়।
- **Legacy admin page:** `bootstrap.php` → `requireAdmin()` → POST handler (PRG) → `includes/header.php` → `<div class="main-content">` → `includes/footer.php`।
- **নতুন পাবলিক API:** `app/Controllers/Api/`-তে controller + `Routes.php`-এ route + `Filters.php`-এর CSRF `except`-এ `api/<group>/*`।
- **নতুন DB টেবিল:** idempotent `*_ensure_tables()` helper (PDO `CREATE TABLE IF NOT EXISTS`, `utf8mb4_unicode_ci`, InnoDB)।
- **Admin CSS:** `public/admin/css/admin-style.css` ও `public/assets/css/admin-style.css` দুই কপি একই রাখতে হবে।
- **বিস্তারিত কাঠামো:** [`PROJECT_STRUCTURE.md`](PROJECT_STRUCTURE.md)
- **Mobile Tracker অ্যাপ:** [`mobile-tracker-app/README.md`](mobile-tracker-app/README.md)

---

## 6. স্ট্যাটাস সামারি

| এলাকা | অবস্থা |
|---|---|
| পাবলিক ওয়েবসাইট | ✅ চলমান |
| অ্যাডমিন প্যানেল (legacy + CI4) | ✅ চলমান |
| ইউজার প্যানেল | ✅ চলমান |
| License / Tracker / Chat API | ✅ চলমান |
| Mobile Tracker Android App | ✅ v1.3.0 |
| SMS Manager | 🟡 পরিকল্পিত / কাজ শুরু হওয়ার অপেক্ষায় |
| সাইট স্ট্রাকচার ডকুমেন্টেশন | ✅ `PROJECT_STRUCTURE.md` |
| প্রজেক্ট এজেন্ডা | ✅ `agenda.md` |
