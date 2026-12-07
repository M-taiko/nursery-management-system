# نظام إدارة الحضانات — Nursery Management System

نظام ERP متعدد المستأجرين لإدارة الحضانات وروضات الأطفال: الأطفال والفصول والحضور (مع نقطة QR/كشك)، الاشتراكات والفواتير والتحصيلات، بوابات المعلمين وأولياء الأمور، الرعاية اليومية والحوادث والأدوية، المواصلات، المهارات والأنشطة، شؤون الموظفين والرواتب، والتقارير المالية — بواجهة عربية كاملة على نمط Zad (RTL).

## المتطلبات

- PHP 8.2+ (مع `pdo_sqlite` محلياً، `pdo_mysql` للإنتاج)
- Composer 2
- Node 20+ و npm
- MySQL 5.7+/8 للإنتاج (محلياً: SQLite يكفي)

## التشغيل المحلي

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate

# قاعدة بيانات SQLite محلية
touch database/database.sqlite
php artisan migrate --seed      # بيانات تجريبية كاملة

npm run dev                      # أو: npm run build ثم خدمة public/
php artisan serve
```

### الحسابات التجريبية (كلمة المرور: `password`)

| الدور | البريد |
|---|---|
| المالك (super admin) | `owner@rawda.test` |
| مدير | `admin@rawda.test` |
| معلم | `teacher@rawda.test` |
| محاسب | `accountant@rawda.test` |
| ولي أمر | `parent@rawda.test` |
| مشرف/ممرضة/سائق (لكل فرع) | `supervisor.nasr@rawda.test` / `nurse.nasr@rawda.test` / `driver.nasr@rawda.test` |

صفحة تسجيل الدخول فيها أزرار تملأ الحسابات التجريبية بضغطة.

## البنية المختصرة

- **تعدد المستأجرين:** كل بيانات على `tenant_id` + `branch_id` عبر سكوبات عامة (`app/Tenancy/TenantScoped.php`)؛ الأدوار من spatie/laravel-permission بوضع TEAMS (دور لكل مستأجر). الـ super admin يتجاوز السكوبات والصلاحيات.
- **التسجيل الجديد = onboarding:** إنشاء حساب جديد من `/register` ينشئ روضة (مستأجر) + فرعاً + دور Admin.
- **الواجهة:** نمط Zad مجمد في `public/assets/zad/` — قشرة، أيقونات PrimeIcons، خط Rubik، مخططات ZadCharts. مكوّنات Blade مجهولة في `resources/views/components/z/`.
- **التحقق:** `php artisan test` (PHPUnit)، و108 شاشة تُفحص offline عبر render-check (انظر `docs/` في محادثة التطوير) — حالياً 105 شاشة ترندر بنجاح.

## النشر على Hostinger (GitHub Actions)

كل push إلى `main` يشغّل `.github/workflows/deploy.yml`:

1. `npm ci && npm run build` (أصول Vite تُرسل مع الشيفرة في `public/build`).
2. rsync إلى `u734216585@82.29.189.151:65002` في `~/domains/rawda-alhak.masarsoft.io/public_html` — يستثني حال الخادم (`.env`, `storage/`, `vendor/`, `bootstrap/cache/`) فلا يُمسّ أبداً.
3. على الخادم: `composer install --no-dev`، `artisan migrate --force` (**ترحيلات جمعية فقط — لا fresh/wipe/seed أبداً**)، `optimize:clear`.
4. Smoke tests: `/login` 200، `build/manifest.json`، `/dashboard` 302 للزوار.

**المطلوب مرة واحدة:**

- Secret ‏`SSH_PRIVATE_KEY` مضبوط في المستودع (تم).
- تخويل مفتاح النشر على الخادم — أضف السطر التالي في hPanel → SSH → Authorized Keys (أو `~/.ssh/authorized_keys`):

```
ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAIOcffYWnUI/MYc3Eb9aKfXe1RIePvGIMKC6CFelgdSTb nursery-management-system deploy
```

- `.env` على الخادم: `APP_URL=https://rawda-alhak.masarsoft.io`، `STORAGE_URL=https://rawda-alhak.masarsoft.io/storage/app/public` (لا symlink على هذه الاستضافة — القرص العام يُخدم عبر STORAGE_URL)، `QUEUE_CONNECTION=sync`.

## الاختبارات

```bash
php artisan test     # 25 اختبار: التسجيل/onboarding، المصادقة، الملف الشخصي
npm run build        # تحقق بناء الواجهة
```
