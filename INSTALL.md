# Muntada — installation guide / دليل التنصيب

English first, then the same guide in Arabic. / الدليل بالإنجليزية أولاً ثم نسخة عربية كاملة في النهاية.

---

# English

Muntada is a complete community forum: forums and sub-forums, threads, posts,
polls, tags and prefixes, attachments, conversations, alerts, watches,
reactions, search, moderation (reports, approval queue, warnings, bans, spam
cleaner), user groups and promotions, trophies, an admin control panel, email
notifications and a built-in web installer.

## Requirements

- PHP 8.3 or newer with the `pdo_mysql`, `mbstring`, `gd`, `openssl`, `tokenizer`,
  `xml`, `ctype`, `json` and `fileinfo` extensions
- MySQL 8.0+ or MariaDB 10.4+
- Apache with `mod_rewrite`, or Nginx (a config sample is below)
- About 200 MB of disk space for the code and a little more for uploads

The installer checks every requirement on its first screen and refuses to
continue while one is missing, so you do not have to guess.

## What you get

- `muntada-1.0.2.zip` — the full application **including** its PHP dependencies
  (`vendor/`), so it can be uploaded to shared hosting without Composer.
- If your host has Composer and you prefer to install dependencies yourself,
  delete `vendor/` and run `composer install --no-dev --optimize-autoloader`.

## Install in five steps

1. **Upload.** Extract the zip into your hosting account and choose one of the
   three layouts below. Whichever you pick, the whole `muntada` folder must be
   uploaded; the stylesheet, scripts and uploaded files live in `public/`.

   **A. Document root at `public/` (best).** Point the domain or subdomain at the
   `muntada/public` folder. Nothing else to change. On cPanel, set the document
   root of the domain in *Domains*; on a VPS, `root /var/www/muntada/public;` in
   nginx, or `DocumentRoot /var/www/muntada/public` in Apache.

   **B. Document root at the project root, Apache.** Upload with the folder
   layout intact and point the domain at the `muntada` folder. The included
   `.htaccess` and `index.php` forward every request into `public/`, so the board
   loads with its styles and the application files stay unreachable from the
   browser. This needs `mod_rewrite` and `AllowOverride All`; if your host shows
   unstyled pages or a 500 error, use layout A or C.

   **C. Everything in the web root (works on any server).** Move the contents of
   `public/` into the folder your domain points at, and edit that folder's
   `index.php` so both `require` lines point one level up:

   ```php
   require __DIR__.'/../vendor/autoload.php';
   $app = require_once __DIR__.'/../bootstrap/app.php';
   ```

   Then delete the `public` folder that is left behind.

2. **Create a database** and a MySQL user with all privileges on it. Note the
   host, port, database name, user and password. An empty database is enough;
   the installer creates every table itself.

3. **Set permissions.** These folders must be writable by PHP:

   ```
   storage/            (and everything inside it)
   bootstrap/cache/
   ```

   `chmod -R 775 storage bootstrap/cache` is usually enough on shared hosting.
   The folder that holds `.env` (the `muntada` folder itself) must be writable
   too, because the installer writes your database details and a fresh
   application key into `.env`. The first installer screen tells you if it is
   not.

4. **Open the installer.** Visit `https://your-domain.example/install` — the
   board sends every visitor there by itself until it is installed, so the plain
   domain works too. The wizard has four numbered steps:

   - **Server check** — PHP version, PDO MySQL, mbstring, GD and the three
     writable folders. Anything red blocks the next step.
   - **Database** — host, port, database name, user and password. The installer
     tests the connection before it touches anything, and shows the database
     error if it cannot connect.
   - **Administrator** — board title, admin username, email and password (at
     least 10 characters). This account owns the board.
   - **Finished** — the board is installed, `.env` is written, the tables are
     created and the installer locks itself.

   The **العربية** button in the top corner switches the whole wizard to Arabic
   with a right-to-left layout; **English** switches it back.

5. **Log in** with the admin account you created. The control panel lives at
   `/admin`.

## The installer locks itself

After a successful install the wizard writes `storage/installed.lock`. From then
on `/install` only shows a "Installer locked" page with the install date and
version, and every install route refuses to run, so nobody can re-install over
your board by accident.

To install again over the current data on purpose, delete
`storage/installed.lock` and open `/install` once more. That drops and recreates
every table, so take a database backup first.

## Troubleshooting

**The board loads but has no styling, no icons and no working buttons.** The
stylesheet and scripts are served from `public/assets`, so the web server cannot
see them. Re-read step 1 and pick a layout that fits your host: layout A (root at
`public/`) always works, layout B needs `mod_rewrite` and `AllowOverride All`.

**Every page returns 404 except the home page.** The rewrite rules are not
running. Enable `mod_rewrite` on Apache, or add the `try_files` line from the
nginx sample below.

**The installer says the application folder is not writable.** PHP cannot create
`.env`. Give the `muntada` folder write permission (`chmod 775`), or create
`.env` yourself from `.env.example` and fill in `APP_KEY` (`php artisan
key:generate` if you have shell access) and the `DB_*` values, then reload
`/install`.

**"SQLSTATE[HY000] [1045] Access denied".** The database details in `.env` do not
match the MySQL user. Check host, port, database, user and password, then run
`php artisan config:clear`.

**500 error with a blank page.** Make sure `storage/` and `bootstrap/cache/` are
writable by PHP (step 3), then check `storage/logs/laravel.log` for the reason.

**Uploads fail or avatars do not appear after uploading.** Files are written to
`storage/app`, which must be writable (step 3). Large files are also limited by
PHP: raise `upload_max_filesize` and `post_max_size` in `php.ini` to at least the
attachment limit set in the admin control panel.

**Logins do not stick and the theme resets on every page.** PHP sessions cannot
be written. Check the `storage/framework/sessions` permissions from step 3.

## Email

Go to **Admin → Options → Email** and enter your SMTP host, port, username,
password and encryption (TLS on port 587 is the common choice). Set the from
address to something on your own domain. Turn "Send notification email" on to
start sending reply, mention and conversation notifications. Leave the SMTP host
empty to use the server's own mail settings.

## Scheduled tasks

Four maintenance jobs run from the scheduler: group promotions, trophies,
expired bans and expired warnings. Add one cron entry on your host (once a
minute):

```
* * * * * cd /path/to/muntada && php artisan schedule:run >> /dev/null 2>&1
```

Without cron the board still works; promotions and trophies only run when an
admin presses "Run now", and expired bans and warnings are cleared the next time
a moderator opens the member list.

## Nginx sample

```nginx
server {
    listen 80;
    server_name forum.example.com;
    root /var/www/muntada/public;

    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* { deny all; }
}
```

## Upgrades

Upload the new files over the old ones (keep `.env` and `storage/`), then visit
`/install/upgrade`. It runs the database migrations and bumps the version stamp.
The page disappears by itself once the board is current.

## Backups

Back up the database and the `storage/app/` folder (uploads and avatars). That
is everything the board cannot rebuild.

---

## Credits

Third-party assets and their licences are listed in `CREDITS.md` in the package
root. The reaction images are Twemoji artwork used under CC BY 4.0.

# العربية

منتدى هو منصة مجتمع كاملة: أقسام وأقسام فرعية، مواضيع ومشاركات، استطلاعات،
وسوم وبادئات، مرفقات، محادثات خاصة، تنبيهات، متابعة، تفاعلات، بحث، إشراف
(بلاغات، قائمة موافقة، إنذارات، حظر، تنظيف الرسائل المزعجة)، مجموعات أعضاء
وترقيات، أوسمة، لوحة تحكم كاملة، إشعارات بريد، ومعالج تنصيب داخل المتصفح.

## المتطلبات

- PHP 8.3 أو أحدث مع الإضافات: `pdo_mysql` و`mbstring` و`gd` و`openssl`
  و`tokenizer` و`xml` و`ctype` و`json` و`fileinfo`
- MySQL 8.0 أو أحدث، أو MariaDB 10.4 أو أحدث
- Apache مع `mod_rewrite`، أو Nginx (نموذج الإعداد في نهاية الدليل)
- مساحة قرص نحو 200 ميجابايت للكود، وأكثر قليلاً للمرفقات

معالج التنصيب يفحص كل المتطلبات في أول شاشة، ولا يسمح بالمتابعة إذا كان أحدها
ناقصاً، فلن تحتاج إلى التخمين.

## ما ستجده في الحزمة

- `muntada-1.0.2.zip` — التطبيق كاملاً **بما فيه** مكتبات PHP (`vendor/`)،
  فيمكن رفعه إلى استضافة مشتركة دون الحاجة إلى Composer.
- إذا كانت استضافتك تدعم Composer وتفضّل تثبيت المكتبات بنفسك، احذف مجلد
  `vendor/` ثم نفّذ `composer install --no-dev --optimize-autoloader`.

## التنصيب في خمس خطوات

1. **الرفع.** فك ضغط الملف داخل حساب الاستضافة واختر واحداً من التخطيطات
   الثلاثة التالية. في كل الحالات يجب رفع مجلد `muntada` كاملاً، لأن ملفات
   التنسيق والسكربتات والمرفقات موجودة داخل `public/`.

   **أ. جعل جذر الموقع `public/` (الأفضل).** وجّه النطاق أو النطاق الفرعي إلى
   مجلد `muntada/public`. لا شيء آخر. في cPanel اضبط *Document Root* للنطاق من
   صفحة *Domains*؛ وعلى الخادم الخاص ضع `root /var/www/muntada/public;` في
   Nginx أو `DocumentRoot /var/www/muntada/public` في Apache.

   **ب. جذر الموقع هو مجلد المشروع (Apache).** ارفع الملفات مع الحفاظ على
   التخطيط، ووجّه النطاق إلى مجلد `muntada`. ملفا `.htaccess` و`index.php`
   المرفقان يحوّلان كل الطلبات إلى `public/`، فيظهر المنتدى بتنسيقه الكامل وتبقى
   ملفات التطبيق غير قابلة للوصول من المتصفح. هذا يحتاج `mod_rewrite` و
   `AllowOverride All`؛ وإذا ظهرت الصفحات بلا تنسيق أو ظهر خطأ 500 فاستخدم
   التخطيط أ أو ج.

   **ج. كل الملفات داخل جذر الموقع (يعمل على أي خادم).** انقل محتويات `public/`
   إلى المجلد الذي يشير إليه النطاق، وعدّل `index.php` في ذلك المجلد ليشير سطرا
   `require` إلى المستوى الأعلى:

   ```php
   require __DIR__.'/../vendor/autoload.php';
   $app = require_once __DIR__.'/../bootstrap/app.php';
   ```

   ثم احذف مجلد `public` المتبقي.

2. **إنشاء قاعدة البيانات.** أنشئ قاعدة بيانات فارغة ومستخدماً في MySQL له كل
   الصلاحيات عليها، وسجّل اسم الخادم والمنفذ واسم القاعدة والمستخدم وكلمة المرور.
   قاعدة فارغة تكفي؛ معالج التنصيب ينشئ كل الجداول بنفسه.

3. **ضبط الصلاحيات.** يجب أن تكون هذه المجلدات قابلة للكتابة من PHP:

   ```
   storage/            (وكل ما بداخله)
   bootstrap/cache/
   ```

   الأمر `chmod -R 775 storage bootstrap/cache` يكفي عادةً في الاستضافة
   المشتركة. كذلك يجب أن يكون المجلد الذي يحتوي `.env` (مجلد `muntada` نفسه)
   قابلاً للكتابة، لأن المعالج يكتب فيه بيانات قاعدة البيانات ومفتاح تشفير جديداً.
   أول شاشة في المعالج تخبرك إذا كان غير قابل للكتابة.

4. **فتح معالج التنصيب.** افتح `https://your-domain.example/install` — والمنتدى
   يحوّل كل الزوار إلى هناك تلقائياً قبل التنصيب، فيكفي فتح النطاق مباشرة.
   المعالج أربع خطوات مرقّمة:

   - **فحص السيرفر** — إصدار PHP، وPDO MySQL، وmbstring، وGD، والمجلدات الثلاثة
     القابلة للكتابة. أي بند أحمر يمنع المتابعة.
   - **قاعدة البيانات** — الخادم والمنفذ واسم القاعدة والمستخدم وكلمة المرور.
     يختبر المعالج الاتصال قبل أن يكتب أي شيء، ويعرض رسالة الخطأ إن لم يتصل.
   - **حساب المدير** — اسم المنتدى، واسم مستخدم المدير، وبريده، وكلمة مروره (10
     أحرف على الأقل). هذا الحساب يملك المنتدى بالكامل.
   - **انتهى** — تم التنصيب، وكُتب ملف `.env`، وأُنشئت الجداول، وأصبح المعالج
     مقفولاً.

   زر **English** في أعلى الصفحة يعيد المعالج إلى الإنجليزية، وزر **العربية**
   يحوّله كاملاً إلى العربية بتخطيط من اليمين إلى اليسار.

5. **تسجيل الدخول** بحساب المدير الذي أنشأته. لوحة التحكم على `/admin`.

## قفل المعالج بعد التنصيب

بعد نجاح التنصيب يكتب المعالج ملف `storage/installed.lock`. من تلك اللحظة لا
تعرض صفحة `/install` إلا رسالة «التنصيب مقفول» مع تاريخ التنصيب والإصدار، وترفض
كل مسارات التنصيب العمل، فلا يستطيع أحد إعادة التنصيب فوق منتداك بالخطأ.

إذا أردت التنصيب من جديد فوق البيانات الحالية عن قصد، احذف
`storage/installed.lock` وافتح `/install` مرة أخرى. هذا يحذف كل الجداول وينشئها
من جديد، فخُذ نسخة احتياطية من قاعدة البيانات أولاً.

## حل المشاكل

**المنتدى يظهر بلا تنسيق ولا أيقونات والأزرار لا تعمل.** ملفات التنسيق
والسكربتات تُقدَّم من `public/assets`، والخادم لا يراها. أعد قراءة الخطوة 1
واختر التخطيط المناسب لاستضافتك: التخطيط أ (الجذر على `public/`) يعمل دائماً،
والتخطيط ب يحتاج `mod_rewrite` و`AllowOverride All`.

**كل الصفحات ترجع 404 ما عدا الصفحة الرئيسية.** قواعد إعادة الكتابة لا تعمل.
فعّل `mod_rewrite` في Apache، أو أضف سطر `try_files` من نموذج Nginx أدناه.

**المعالج يقول إن مجلد التطبيق غير قابل للكتابة.** لا يستطيع PHP إنشاء `.env`.
أعط مجلد `muntada` صلاحية الكتابة (`chmod 775`)، أو أنشئ `.env` بنفسك من
`.env.example` وضع فيه `APP_KEY` (بأمر `php artisan key:generate` إن كان لديك
وصول إلى سطر الأوامر) وقيم `DB_*`، ثم أعد تحميل `/install`.

**رسالة «SQLSTATE[HY000] [1045] Access denied».** بيانات قاعدة البيانات في
`.env` لا تطابق مستخدم MySQL. راجع الخادم والمنفذ واسم القاعدة والمستخدم وكلمة
المرور، ثم نفّذ `php artisan config:clear`.

**خطأ 500 وصفحة فارغة.** تأكد أن `storage/` و`bootstrap/cache/` قابلان للكتابة
من PHP (الخطوة 3)، ثم اقرأ `storage/logs/laravel.log` لمعرفة السبب.

**فشل رفع المرفقات أو لا تظهر الصور الرمزية.** الملفات تُكتب في `storage/app`
الذي يجب أن يكون قابلاً للكتابة (الخطوة 3). كذلك يحدّ PHP من حجم الملفات: ارفع
`upload_max_filesize` و`post_max_size` في `php.ini` إلى حدّ لا يقل عن حد
المرفقات في لوحة التحكم.

**تسجيل الدخول لا يثبت والثيم يعود لكل صفحة.** جلسات PHP لا تُكتب. راجع صلاحيات
`storage/framework/sessions` من الخطوة 3.

## البريد

اذهب إلى **لوحة التحكم ← الخيارات ← البريد** وأدخل خادم SMTP والمنفذ واسم
المستخدم وكلمة المرور والتشفير (TLS على المنفذ 587 هو الشائع). اجعل عنوان المرسل
على نطاقك. فعّل «إرسال إشعارات بالبريد» لتبدأ رسائل الردود والإشارات والمحادثات.
اترك خادم SMTP فارغاً لاستخدام إعدادات بريد الخادم نفسه.

## المهام المجدولة

أربع مهام صيانة تعمل من المجدول: ترقيات المجموعات، والأوسمة، وانتهاء الحظر،
وانتهاء الإنذارات. أضف سطر cron واحداً على استضافتك (كل دقيقة):

```
* * * * * cd /path/to/muntada && php artisan schedule:run >> /dev/null 2>&1
```

بدون cron يظل المنتدى يعمل؛ الترقيات والأوسمة تعمل فقط عند ضغط المدير على
«تشغيل الآن»، وتُنظَّف الحظور والإنذارات المنتهية عند فتح أحد المشرفين لقائمة
الأعضاء.

## نموذج إعداد Nginx

```nginx
server {
    listen 80;
    server_name forum.example.com;
    root /var/www/muntada/public;

    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* { deny all; }
}
```

## الترقية

ارفع ملفات الإصدار الجديد فوق القديمة (مع الاحتفاظ بـ `.env` و`storage/`)، ثم
افتح `/install/upgrade`. يشغّل المعالج ترحيل قاعدة البيانات ويحدّث رقم الإصدار،
وتختفي الصفحة وحدها بعد أن يصبح المنتدى محدّثاً.

## النسخ الاحتياطي

خذ نسخة من قاعدة البيانات ومن مجلد `storage/app/` (المرفقات والصور الرمزية).
هذا كل ما لا يستطيع المنتدى إعادة إنشائه.

## الشكر والتقدير

رموز التفاعلات في الحزمة مأخوذة من Twemoji وتُستخدم بموجب ترخيص CC BY 4.0. التفاصيل الكاملة في ملف `CREDITS.md` في جذر الحزمة.
