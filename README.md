# helixShop

فروشگاه آنلاین دوره‌های آموزشی — بازنویسی کامل myShop با Laravel.

myShop یک فروشگاه ساده PHP بود؛ helixShop همان فروشگاه است، از صفر با Laravel نوشته شده: احراز هویت امن، سبد خرید، سفارش و پرداخت زرین‌پال، دانلود امن دوره‌ها و پنل ادمین. همه‌چیز با داده واقعی کار می‌کند؛ هیچ عدد، امتیاز یا تخفیف نمایشی در کد نیست.

## استک

- PHP 8.3 — Laravel 13
- MySQL 8.4 یا MariaDB 10.11 به بالا
- Inertia 3 + React 19 — Vite 7 — Tailwind 4
- Pest برای تست

## امکانات

- **فروشگاه:** فهرست دوره‌ها و دسته‌ها، جستجو و فیلتر (مرتب‌سازی، بازه قیمت)، صفحه جزئیات دوره با تب‌ها و سرفصل‌ها.
- **سبد و سفارش:** سبد در سشن، قیمت همیشه از دیتابیس خوانده می‌شود، کوپن در هر مرحله دوباره اعتبارسنجی می‌شود، خرید تکراری یک دوره مسدود است، رزرو سفارش ۱۵ دقیقه‌ای است و سفارش‌های منقضی با اسکجولر آزاد می‌شوند.
- **پرداخت زرین‌پال:** درگاه با قرارداد (Gateway) جدا شده؛ callback مبلغ را از سفارش ذخیره‌شده می‌خواند، نه از کوئری‌استیرینگ؛ کد ۱۰۰/۱۰۱ موفق است و تکراری اجرا نمی‌شود؛ مغایرت‌ها ثبت می‌شوند.
- **دانلود امن:** توکن یک‌بارمصرف با هش sha256، لینک امضاشده ۶۰ دقیقه‌ای، سقف ۵ دانلود برای هر ثبت‌نام، فایل از دیسک خصوصی تحویل داده می‌شود و path traversal رد می‌شود.
- **احراز هویت:** ثبت‌نام، ورود و خروج، تایید ایمیل با لینک امضاشده، remember-me با هش و چرخش در هر استفاده، سشن ۶۰ دقیقه‌ای، قفل ورود بعد از ۵ تلاش ناموفق در ۱۵ دقیقه.
- **پنل ادمین (`/admin`):** داشبورد، مدیریت محصولات، دسته‌ها، سفارش‌ها (مشاهده و لغو سفارش پرداخت‌نشده)، کوپن‌ها و کاربران؛ تغییر نقش کاربر فقط با ادمین است و همیشه در `admin_audit_logs` ثبت می‌شود.

## نصب و اجرا

پیش‌نیاز: PHP 8.3 با افزونه‌های لازم، Composer، Node 20 به بالا، MySQL 8.4 یا MariaDB 10.11 به بالا.

```bash
git clone https://github.com/sinamahboub/helixShop.git
cd helixShop
composer install
npm ci
cp .env.example .env
php artisan key:generate
```

در `.env` این‌ها را بگذار:

```env
APP_NAME=helixShop
APP_ENV=production
APP_DEBUG=false
APP_URL=https://example.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=helixshop
DB_USERNAME=helixshop
DB_PASSWORD=...

SESSION_DRIVER=database
SESSION_LIFETIME=60

ZARINPAL_MERCHANT_ID=...
ZARINPAL_SANDBOX=false
```

`ZARINPAL_MERCHANT_ID` راز است؛ فقط در `.env` سرور استقرار می‌ماند و هیچ‌وقت کامیت نمی‌شود. برای تست با سندباکس زرین‌پال، `ZARINPAL_SANDBOX=true` بگذار.

```bash
php artisan migrate --force
npm run build
php artisan serve
```

اسکجولر (آزادسازی سفارش‌های منقضی، هر ۵ دقیقه) با کرون سیستم:

```cron
* * * * * cd /path/to/helixShop && php artisan schedule:run >> /dev/null 2>&1
```

## تست

```bash
./vendor/bin/pest
```

تست‌ها روی دیتابیس جدای تست اجرا می‌شوند (`helixshop_test`؛ تنظیمات در `phpunit.xml` و `.env.testing`) و هیچ‌وقت به دیتابیس واقعی دست نمی‌زنند.

## نکته‌های امنیتی

- قیمت، تخفیف و مبلغ پرداخت همیشه سمت سرور و از دیتابیس محاسبه می‌شوند؛ ورودی کاربر در مبلغ هیچ اثری ندارد.
- دانلود فقط برای مالک ثبت‌نام است و با توکن یک‌بارمصرف انجام می‌شود.
- دستورهای مخرب Artisan مثل `migrate:fresh` فقط روی دیتابیس تست اجرا می‌شوند؛ روی دیتابیس واقعی هرگز.
- سشن ۶۰ دقیقه‌ای فقط وقتی اعمال می‌شود که `SESSION_LIFETIME=60` در `.env` استقرار باشد.

## ساختار پروژه

```
app/
  Console/Commands/   # آزادسازی سفارش‌های منقضی
  Contracts/          # قرارداد درگاه پرداخت
  Enums/              # نقش، وضعیت سفارش/پرداخت، نوع محصول/کوپن
  Http/
    Controllers/      # فروشگاه، احراز هویت، Admin/*
    Middleware/       # اشتراک Inertia، remember-me
    Requests/         # اعتبارسنجی ورودی (از جمله Admin/*)
  Models/             # مدل‌های Eloquent — ۱۹ جدول فروشگاه
  Policies/           # مجوزها (ادمین، مالک سفارش)
  Services/           # منطق فروشگاه، احراز هویت، سبد، زرین‌پال
database/migrations/  # مایگریشن‌های ۱۹ جدول
resources/js/         # صفحه‌های React (فروشگاه + Admin/*)
routes/               # web.php، console.php (زمان‌بندی)
tests/                # تست‌های Pest
```

## لایسنس

MIT
