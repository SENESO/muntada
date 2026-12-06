<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Environment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * Step-by-step web installer.
 *
 * Steps: requirements -> database -> administrator -> finished. The board
 * redirects here on its own while storage/installed.lock is missing, and every
 * step shows a locked notice once the lock exists.
 */
class InstallController extends Controller
{
    protected const APP_VERSION = '1.0.2';

    public function requirements(Request $request)
    {
        if ($locked = $this->lockedResponse()) {
            return $locked;
        }

        return $this->wizard('requirements', ['checks' => $this->checks()]);
    }

    public function database(Request $request)
    {
        if ($locked = $this->lockedResponse()) {
            return $locked;
        }

        return $this->wizard('database', ['db' => session('install.db', [])]);
    }

    public function storeDatabase(Request $request)
    {
        if ($locked = $this->lockedResponse()) {
            return $locked;
        }

        $validated = $request->validate([
            'db_host' => ['required', 'string'],
            'db_port' => ['required', 'integer'],
            'db_database' => ['required', 'string'],
            'db_username' => ['required', 'string'],
            'db_password' => ['nullable', 'string'],
        ]);

        try {
            $this->useInstallConnection($validated);
            DB::connection('install')->select('SELECT 1');
        } catch (\Throwable $e) {
            throw ValidationException::withMessages(['db_host' => 'Could not connect: '.$e->getMessage()]);
        }

        session(['install.db' => $validated]);

        return redirect()->route('install.admin');
    }

    public function administrator(Request $request)
    {
        if ($locked = $this->lockedResponse()) {
            return $locked;
        }
        if (! session('install.db')) {
            return redirect()->route('install.database');
        }

        return $this->wizard('administrator', ['db' => session('install.db')]);
    }

    public function storeAdministrator(Request $request)
    {
        if ($locked = $this->lockedResponse()) {
            return $locked;
        }

        $db = session('install.db');
        if (! $db) {
            return redirect()->route('install.database');
        }

        $validated = $request->validate([
            'board_title' => ['required', 'string', 'max:100'],
            'admin_username' => ['required', 'string', 'min:2', 'max:30', 'regex:/^[A-Za-z0-9_]+$/'],
            'admin_email' => ['required', 'email'],
            'admin_password' => ['required', 'confirmed', Password::min(10)],
        ]);

        Environment::write([
            'APP_KEY' => Environment::ensureAppKey(),
            'APP_ENV' => 'production',
            'APP_DEBUG' => 'false',
            'APP_URL' => $request->getSchemeAndHttpHost(),
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => $db['db_host'],
            'DB_PORT' => $db['db_port'],
            'DB_DATABASE' => $db['db_database'],
            'DB_USERNAME' => $db['db_username'],
            'DB_PASSWORD' => $db['db_password'] ?? '',
        ]);
        Artisan::call('config:clear');

        $this->useInstallConnection($db);

        Artisan::call('migrate:fresh', ['--seed' => true, '--force' => true, '--database' => 'install']);

        User::where('username', $validated['admin_username'])->delete();
        $admin = User::create([
            'username' => $validated['admin_username'],
            'email' => $validated['admin_email'],
            'password' => $validated['admin_password'],
            'user_state' => 'valid',
            'is_admin' => true,
            'is_staff' => true,
            'primary_group_id' => 2,
            'email_verified_at' => now(),
        ]);
        $admin->groups()->sync([3, 4]);

        app(\App\Support\OptionRepository::class)->set('boardTitle', $validated['board_title']);
        Cache::flush();

        File::put(storage_path('installed.lock'), json_encode([
            'version' => static::APP_VERSION,
            'installed_at' => now()->toIso8601String(),
        ]));

        $request->session()->forget('install.db');

        return redirect()->route('install.finish');
    }

    public function finish(Request $request)
    {
        $lock = $this->lockData();
        abort_unless($lock, 404);

        return $this->wizard('finished', ['lock' => $lock]);
    }

    public function showUpgrade()
    {
        $lock = $this->lockData();
        abort_unless($lock && ($lock['version'] ?? null) !== static::APP_VERSION, 404);

        return view('install.upgrade', ['from' => $lock['version'], 'to' => static::APP_VERSION]);
    }

    public function upgrade()
    {
        $lock = $this->lockData();
        abort_unless($lock && ($lock['version'] ?? null) !== static::APP_VERSION, 404);

        Artisan::call('migrate', ['--force' => true]);
        File::put(storage_path('installed.lock'), json_encode([
            'version' => static::APP_VERSION,
            'installed_at' => $lock['installed_at'] ?? now()->toIso8601String(),
            'upgraded_at' => now()->toIso8601String(),
        ]));

        return redirect()->route('home')->with('success', 'Upgrade complete.');
    }

    /** Switch the installer between English and Arabic. */
    public function language(Request $request, string $locale)
    {
        if (in_array($locale, ['en', 'ar'], true)) {
            $request->session()->put('install.lang', $locale);
        }

        return redirect()->route('install.show');
    }

    protected function wizard(string $step, array $data = [])
    {
        $locale = session('install.lang', 'en');
        $strings = $this->strings($locale);

        return response()->view('install.wizard', array_merge($data, [
            'step' => $step,
            'locale' => $locale,
            'dir' => $locale === 'ar' ? 'rtl' : 'ltr',
            't' => $strings,
            'checks' => $data['checks'] ?? $this->checks(),
        ]));
    }

    protected function lockedResponse()
    {
        if (! $this->installed()) {
            return null;
        }

        return response()->view('install.locked', [
            'lock' => $this->lockData(),
            'locale' => session('install.lang', 'en'),
        ], 200);
    }

    /** Point the install connection (and the default one) at the verified database. */
    protected function useInstallConnection(array $db): void
    {
        config([
            'database.connections.install' => [
                'driver' => 'mysql',
                'host' => $db['db_host'],
                'port' => $db['db_port'],
                'database' => $db['db_database'],
                'username' => $db['db_username'],
                'password' => $db['db_password'] ?? '',
                'charset' => 'utf8mb4',
                'collation' => 'utf8mb4_unicode_ci',
                'prefix' => '',
                'strict' => true,
                'engine' => null,
            ],
            'database.default' => 'install',
        ]);

        DB::purge('install');
    }

    protected function installed(): bool
    {
        return File::exists(storage_path('installed.lock'));
    }

    protected function lockData(): ?array
    {
        return $this->installed() ? json_decode(File::get(storage_path('installed.lock')), true) : null;
    }

    protected function checks(): array
    {
        return [
            'php' => version_compare(PHP_VERSION, '8.3.0', '>='),
            'pdo' => extension_loaded('pdo_mysql'),
            'mbstring' => extension_loaded('mbstring'),
            'gd' => extension_loaded('gd'),
            'storage' => is_writable(storage_path()),
            'cache' => is_writable(base_path('bootstrap/cache')),
            'env' => is_writable(base_path()),
        ];
    }

    /** Interface copy in both languages the client asked for. */
    protected function strings(string $locale): array
    {
        $en = [
            'title' => 'Muntada installation',
            'subtitle' => 'Four short steps: check the server, connect the database, create your administrator account, done.',
            'steps' => ['Server check', 'Database', 'Administrator', 'Finished'],
            'requirements_heading' => 'Server check',
            'requirements_intro' => 'These are the extensions and folders Muntada needs. Fix anything marked red before continuing.',
            'checks' => [
                'php' => 'PHP 8.3 or newer',
                'pdo' => 'PDO MySQL driver',
                'mbstring' => 'Mbstring extension',
                'gd' => 'GD image extension',
                'storage' => 'storage/ folder is writable',
                'cache' => 'bootstrap/cache folder is writable',
                'env' => 'Application folder is writable (for .env)',
            ],
            'ok' => 'Ready',
            'fail' => 'Missing',
            'requirements_blocked' => 'Fix the failing checks, then reload this page.',
            'continue' => 'Continue',
            'database_heading' => 'Database',
            'database_intro' => 'Create an empty database and a MySQL user that can write to it. The installer tests the connection before it touches anything.',
            'db_host' => 'Database host',
            'db_port' => 'Port',
            'db_database' => 'Database name',
            'db_username' => 'Database user',
            'db_password' => 'Database password',
            'admin_heading' => 'Administrator account',
            'admin_intro' => 'This account owns the board and can do anything. Use a real email address so password resets reach you.',
            'board_title' => 'Board title',
            'admin_username' => 'Administrator username',
            'admin_email' => 'Administrator email',
            'admin_password' => 'Password (at least 10 characters)',
            'admin_password_confirmation' => 'Repeat the password',
            'back' => 'Back',
            'install' => 'Install Muntada',
            'finish_heading' => 'Installation complete',
            'finish_intro' => 'The board is installed and the installer is now locked. Keep a backup of your database from here on.',
            'open_board' => 'Open the board',
            'open_admin' => 'Open the admin control panel',
            'locked_note' => 'This installer is locked because the board is already installed. Remove storage/installed.lock only if you intend to install again over the current data.',
            'language' => 'العربية',
            'language_url' => 'ar',
        ];

        $ar = [
            'title' => 'تنصيب منتدى',
            'subtitle' => 'أربع خطوات قصيرة: فحص السيرفر، ربط قاعدة البيانات، إنشاء حساب المدير، انتهى.',
            'steps' => ['فحص السيرفر', 'قاعدة البيانات', 'حساب المدير', 'انتهى'],
            'requirements_heading' => 'فحص السيرفر',
            'requirements_intro' => 'هذه الإضافات والمجلدات التي يحتاجها المنتدى. أصلح أي بند باللون الأحمر قبل المتابعة.',
            'checks' => [
                'php' => 'إصدار PHP 8.3 أو أحدث',
                'pdo' => 'إضافة PDO MySQL',
                'mbstring' => 'إضافة Mbstring',
                'gd' => 'إضافة GD للصور',
                'storage' => 'المجلد storage/ قابل للكتابة',
                'cache' => 'المجلد bootstrap/cache قابل للكتابة',
                'env' => 'مجلد التطبيق قابل للكتابة (لإنشاء ملف .env)',
            ],
            'ok' => 'جاهز',
            'fail' => 'ناقص',
            'requirements_blocked' => 'أصلح البنود الناقصة ثم أعد تحميل الصفحة.',
            'continue' => 'متابعة',
            'database_heading' => 'قاعدة البيانات',
            'database_intro' => 'أنشئ قاعدة بيانات فارغة ومستخدماً في MySQL له صلاحية الكتابة عليها. التنصيب يختبر الاتصال قبل أن يكتب أي شيء.',
            'db_host' => 'عنوان السيرفر',
            'db_port' => 'المنفذ',
            'db_database' => 'اسم قاعدة البيانات',
            'db_username' => 'اسم المستخدم',
            'db_password' => 'كلمة المرور',
            'admin_heading' => 'حساب المدير',
            'admin_intro' => 'هذا الحساب يملك المنتدى بالكامل. استخدم بريداً حقيقياً حتى تصلك رسائل استعادة كلمة المرور.',
            'board_title' => 'اسم المنتدى',
            'admin_username' => 'اسم مستخدم المدير',
            'admin_email' => 'بريد المدير',
            'admin_password' => 'كلمة المرور (10 أحرف على الأقل)',
            'admin_password_confirmation' => 'تأكيد كلمة المرور',
            'back' => 'رجوع',
            'install' => 'تنصيب منتدى',
            'finish_heading' => 'تم التنصيب',
            'finish_intro' => 'تم تنصيب المنتدى وأصبح التنصيب مقفولاً. احتفظ بنسخة احتياطية من قاعدة البيانات من الآن.',
            'open_board' => 'افتح المنتدى',
            'open_admin' => 'افتح لوحة التحكم',
            'locked_note' => 'هذا التنصيب مقفول لأن المنتدى منصَّب بالفعل. لا تحذف storage/installed.lock إلا إذا كنت تريد التنصيب من جديد فوق البيانات الحالية.',
            'language' => 'English',
            'language_url' => 'en',
        ];

        return $locale === 'ar' ? $ar : $en;
    }
}
