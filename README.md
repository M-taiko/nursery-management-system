# nursery

نظام ERP متعدد المستأجرين لإدارة الحضانات وروضات الأطفال: الأطفال والفصول والحضور (مع نقطة QR/كشك)، الاشتراكات والفواتير والتحصيلات، بوابات المعلمين وأولياء الأمور، الرعاية اليومية والحوادث والأدوية، المواصلات، المهارات والأنشطة، شؤون الموظفين والرواتب، والتقارير المالية — بواجهة عربية كاملة على نمط Zad (RTL).

## المتطلبات

- PHP 8.2+ (مع `pdo_mysql`)
- Composer 2
- Node 20+ و npm
- MySQL 8 (محلياً للإنتاج على حد سواء — لا يُستخدم SQLite)

## التشغيل المحلي

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate

# قاعدة بيانات MySQL محلية (مرة واحدة)
mysql -u root -p -e "CREATE DATABASE nursery_management_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE DATABASE nursery_management_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
# ثم في .env: DB_DATABASE=nursery_management_test (والاختبارات تستخدم nursery_management_testing)
php artisan migrate --seed      # الروضة التجريبية + بيانات الحمل الاختبارية

npm run dev                      # أو: npm run build ثم خدمة public/
php artisan serve
```

### بيانات الحمل الاختبارية (Bulk test data)

`BulkTestDataSeeder` يضيف 8 روضات (كل واحدة 3 فروع) وبيانات تاريخية لكل جدول — حوالي 250 ألف صف — ويشتغل على `local` و`production` (مثل الروضة التجريبية) ويرفض التكرار إذا وُجدت روضاته. الحسابات كلها بكلمة مرور `password` وبالصيغة `teacher.n01.main.<id>@bulk.test`. إعادة زرعه بعد `migrate:fresh` أو بحذف الروضات التي slugها يبدأ بـ `bulk-nursery-`.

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
3. على الخادم: `composer install --no-dev`، `artisan migrate --force` (**ترحيلات جمعية فقط — لا fresh/wipe أبداً**؛ الـ seed يدوي فقط وعلى قاعدة فارغة: `php artisan db:seed --force`)، `optimize:clear`.
4. Smoke tests: `/login` 200، `build/manifest.json`، `/dashboard` 302 للزوار.

**المطلوب مرة واحدة:**

- Secret ‏`SSH_PRIVATE_KEY` مضبوط في المستودع (تم).
- تخويل مفتاح النشر على الخادم — أضف السطر التالي في hPanel → SSH → Authorized Keys (أو `~/.ssh/authorized_keys`):

```
ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAIOcffYWnUI/MYc3Eb9aKfXe1RIePvGIMKC6CFelgdSTb nursery-management-system deploy
```

- `.env` على الخادم: `APP_URL=https://rawda-alhak.masarsoft.io`، `STORAGE_URL=` فارغة (لا symlink على هذه الاستضافة — الصور المرفوعة يخدمها التطبيق من `/storage`)، `QUEUE_CONNECTION=sync`.

**Monthly invoices (scheduler cron):** `fees:generate-monthly` is scheduled for 06:00 (`APP_TIMEZONE`, Cairo by default) on the 1st of every month and bills every active subscription of every nursery. Laravel's scheduler needs one cron entry on the host (hPanel → Cron Jobs), pointing at the deployed `artisan`:

```
* * * * * cd /home/u734216585/domains/nursery.masarsoft.io/public_html && php artisan schedule:run >> /dev/null 2>&1
```

A missed month can be caught up by hand with `php artisan fees:generate-monthly --month=YYYY-MM` (idempotent: children already billed are skipped). Children with no active subscription are skipped and listed in the command output and in `storage/logs/laravel.log`.

## الاختبارات

```bash
php artisan test     # 25 اختبار: التسجيل/onboarding، المصادقة، الملف الشخصي
npm run build        # تحقق بناء الواجهة
```
