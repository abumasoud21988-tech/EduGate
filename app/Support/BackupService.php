<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use ZipArchive;

/**
 * النسخ الاحتياطي والاستعادة لمنصة EduGate.
 *
 * - SQLite: نسخ ملف قاعدة البيانات كما هو (db_format=file).
 * - MySQL/MariaDB: تفريغ SQL عبر mysqldump إن توفر، وإلا عبر مولّد PHP خالص
 *   (CREATE TABLE + INSERT) — لا حاجة لأي برنامج خارجي.
 * - جدول الجلسات (sessions) مستثنى من التفريغ عمداً حتى لا تُفقد جلسة
 *   المدير الحالية أثناء الاستعادة.
 */
class BackupService
{
    public const MAX_BACKUPS = 10;

    public const BACKUP_DIR = 'backups';

    public const MANIFEST = 'manifest.json';

    public function backupsPath(): string
    {
        return storage_path('app/'.self::BACKUP_DIR);
    }

    /** قائمة النسخ الاحتياطية الموجودة (الأحدث أولاً). */
    public function list(): array
    {
        $dir = $this->backupsPath();
        if (! is_dir($dir)) {
            return [];
        }
        $items = [];
        foreach (glob($dir.'/*.zip') ?: [] as $path) {
            $name = basename($path);
            if (str_starts_with($name, '.restore-upload-') || str_starts_with($name, '.restore-')) {
                continue;
            }
            $items[] = [
                'name' => $name,
                'size' => filesize($path),
                'size_human' => $this->humanSize(filesize($path)),
                'created_at' => date('Y-m-d H:i', filemtime($path)),
                'is_safety' => str_starts_with($name, 'edugate-safety-'),
            ];
        }
        usort($items, fn ($a, $b) => strcmp($b['name'], $a['name']));

        return $items;
    }

    /** إنشاء نسخة احتياطية جديدة (قاعدة البيانات + الملفات المرفوعة). */
    public function create(string $prefix = 'backup'): array
    {
        if (! class_exists(\ZipArchive::class)) {
            throw new \RuntimeException('إنشاء النسخ الاحتياطي غير متاح: إضافة Zip في PHP غير مثبّتة (ext-zip). فعّلها من إعدادات PHP ثم أعد المحاولة.');
        }
        File::ensureDirectoryExists($this->backupsPath());
        $stamp = now()->format('Ymd-His');
        $filename = "edugate-{$prefix}-{$stamp}.zip";
        $zipPath = $this->backupsPath().'/'.$filename;

        $tmp = $this->backupsPath().'/.tmp-'.uniqid();
        File::ensureDirectoryExists($tmp);

        try {
            $driver = config('database.default');
            $dbFormat = $driver === 'sqlite' ? 'file' : 'sql';
            $dbFile = $dbFormat === 'sql' ? 'database.sql' : 'database.sqlite';
            $this->dumpDatabase($tmp.'/'.$dbFile);

            $filesRoot = storage_path('app/public');
            $filesCount = 0;
            $filesSize = 0;
            if (is_dir($filesRoot)) {
                foreach ($this->allFiles($filesRoot) as $file) {
                    $filesCount++;
                    $filesSize += filesize($file);
                }
            }

            $manifest = [
                'app' => 'EduGate',
                'version' => '1.0',
                'created_at' => now()->toDateTimeString(),
                'driver' => $driver,
                'db_format' => $dbFormat,
                'database' => $driver === 'sqlite'
                    ? basename((string) config('database.connections.sqlite.database'))
                    : (string) config('database.connections.'.$driver.'.database'),
                'tables' => $this->tableNames(),
                'excluded_tables' => ['sessions'],
                'files_count' => $filesCount,
                'files_size' => $filesSize,
            ];
            file_put_contents($tmp.'/'.self::MANIFEST, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            $zip = new ZipArchive();
            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('تعذر إنشاء ملف النسخة الاحتياطية.');
            }
            $zip->addFile($tmp.'/'.self::MANIFEST, self::MANIFEST);
            $zip->addFile($tmp.'/'.$dbFile, $dbFile);
            if (is_dir($filesRoot)) {
                foreach ($this->allFiles($filesRoot) as $file) {
                    $zip->addFile($file, 'files/'.ltrim(str_replace($filesRoot, '', $file), '/\\'));
                }
            }
            $zip->close();
        } finally {
            File::deleteDirectory($tmp);
        }

        $this->prune();

        return [
            'name' => $filename,
            'path' => $zipPath,
            'size' => filesize($zipPath),
            'size_human' => $this->humanSize(filesize($zipPath)),
        ];
    }

    /** تفريغ قاعدة البيانات إلى ملف (حسب نوع الاتصال). */
    public function dumpDatabase(string $path): void
    {
        $driver = config('database.default');
        if ($driver === 'sqlite') {
            $dbPath = (string) config('database.connections.sqlite.database');
            if (! is_file($dbPath)) {
                throw new \RuntimeException('ملف قاعدة البيانات غير موجود: '.$dbPath);
            }
            copy($dbPath, $path);

            return;
        }
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            if ($this->dumpViaMysqldump($path)) {
                return;
            }
            $this->phpDumpMysql($path);

            return;
        }
        throw new \RuntimeException('نوع قاعدة البيانات غير مدعوم للنسخ الاحتياطي: '.$driver);
    }

    /** محاولة التفريغ عبر mysqldump (تُعيد false عند أي فشل ليُستخدم البديل). */
    public function dumpViaMysqldump(string $path): bool
    {
        try {
            $conn = config('database.connections.'.config('database.default'));
            $process = new Process([
                'mysqldump',
                '--host='.$conn['host'],
                '--port='.(string) $conn['port'],
                '--user='.$conn['username'],
                '--single-transaction',
                '--ignore-table='.$conn['database'].'.sessions',
                '--result-file='.$path,
                $conn['database'],
            ], null, ['MYSQL_PWD' => (string) $conn['password']]);
            $process->setTimeout(300);
            $process->run();

            return $process->isSuccessful()
                && is_file($path)
                && filesize($path) > 0
                && str_contains((string) file_get_contents($path, false, null, 0, 200000), 'CREATE TABLE');
        } catch (\Throwable) {
            return false;
        }
    }

    /** تفريغ MySQL خالص بـ PHP (بديل عند غياب mysqldump أو فشله). */
    public function phpDumpMysql(string $path): void
    {
        $pdo = DB::connection()->getPdo();
        $tables = collect(DB::select('SHOW TABLES'))
            ->map(fn ($r) => array_values((array) $r)[0])
            ->reject(fn ($t) => $t === 'sessions')
            ->values()
            ->all();

        $out = fopen($path, 'w');
        fwrite($out, "-- EduGate backup — ".now()->toDateTimeString()."\n");
        fwrite($out, "SET FOREIGN_KEY_CHECKS=0;\n\n");
        foreach ($tables as $table) {
            $create = DB::selectOne("SHOW CREATE TABLE `{$table}`");
            fwrite($out, "DROP TABLE IF EXISTS `{$table}`;\n".$create->{'Create Table'}.";\n\n");
            $offset = 0;
            $batch = 500;
            do {
                $rows = DB::select("SELECT * FROM `{$table}` LIMIT {$offset}, {$batch}");
                if (empty($rows)) {
                    break;
                }
                $cols = array_keys((array) $rows[0]);
                $valueSets = [];
                foreach ($rows as $row) {
                    $vals = [];
                    foreach ((array) $row as $v) {
                        $vals[] = $v === null ? 'NULL' : $pdo->quote($this->escapeForDump((string) $v));
                    }
                    $valueSets[] = '('.implode(',', $vals).')';
                }
                fwrite($out, "INSERT INTO `{$table}` (`".implode('`,`', $cols)."`) VALUES\n".implode(",\n", $valueSets).";\n");
                $offset += $batch;
            } while (count($rows) === $batch);
            fwrite($out, "\n");
        }
        fwrite($out, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($out);
    }

    /** استيراد ملف SQL (تنفيذ جملة جملة — PDO لا يقبل عدة جمل دفعة واحدة). */
    public function importSql(string $path): void
    {
        $driver = config('database.default');
        if ($driver === 'mysql' || $driver === 'mariadb') {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
        }
        $statement = '';
        foreach (explode("\n", (string) file_get_contents($path)) as $line) {
            $trim = trim($line);
            if ($statement === '' && ($trim === '' || str_starts_with($trim, '--') || str_starts_with($trim, '#'))) {
                continue;
            }
            if (str_starts_with($trim, 'DELIMITER')) {
                continue;
            }
            $statement .= $line."\n";
            if (str_ends_with($trim, ';')) {
                DB::statement($statement);
                $statement = '';
            }
        }
        if (trim($statement) !== '') {
            DB::statement($statement);
        }
        if ($driver === 'mysql' || $driver === 'mariadb') {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    /**
     * التحقق من ملف ZIP للاستعادة — يعيد بيانات التعريف أو يرمي استثناءً
     * برسالة عربية واضحة عند أي مشكلة.
     */
    public function validateZip(string $zipPath): array
    {
        if (! class_exists(\ZipArchive::class)) {
            throw new \InvalidArgumentException('قراءة النسخ الاحتياطي غير متاحة: إضافة Zip في PHP غير مثبّتة (ext-zip). فعّلها من إعدادات PHP ثم أعد المحاولة.');
        }
        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw new \InvalidArgumentException('الملف ليس نسخة احتياطية صالحة (تعذّر فتح ملف ZIP).');
        }
        $manifestRaw = $zip->getFromName(self::MANIFEST);
        if ($manifestRaw === false) {
            $zip->close();
            throw new \InvalidArgumentException('ملف النسخة الاحتياطية غير صالح: لا يحتوي على بيانات التعريف (manifest.json).');
        }
        $manifest = json_decode($manifestRaw, true);
        if (! is_array($manifest) || ($manifest['app'] ?? null) !== 'EduGate') {
            $zip->close();
            throw new \InvalidArgumentException('هذه النسخة الاحتياطية ليست من منصة EduGate.');
        }
        if (! in_array($manifest['db_format'] ?? null, ['sql', 'file'], true)) {
            $zip->close();
            throw new \InvalidArgumentException('ملف النسخة الاحتياطية غير صالح: نوع قاعدة البيانات غير معروف.');
        }
        $dbFile = $manifest['db_format'] === 'sql' ? 'database.sql' : 'database.sqlite';
        if ($zip->locateName($dbFile) === false) {
            $zip->close();
            throw new \InvalidArgumentException('النسخة الاحتياطية ناقصة: ملف قاعدة البيانات غير موجود داخلها.');
        }
        $zip->close();

        // لا يمكن استعادة نسخة MySQL على SQLite أو العكس
        $currentDriver = config('database.default');
        if (($manifest['driver'] ?? null) !== $currentDriver) {
            throw new \InvalidArgumentException('نوع قاعدة البيانات في النسخة الاحتياطية ('.($manifest['driver'] ?? '؟').') لا يطابق قاعدة البيانات الحالية ('.$currentDriver.') — لا يمكن الاستعادة.');
        }

        return $manifest;
    }

    /**
     * الاستعادة من ملف ZIP — تنشئ نسخة أمان تلقائياً قبل الاستبدال،
     * ثم تستعيد قاعدة البيانات والملفات المرفوعة.
     */
    public function restoreFromZip(string $zipPath): array
    {
        $manifest = $this->validateZip($zipPath);

        $tmp = $this->backupsPath().'/.restore-'.uniqid();
        File::ensureDirectoryExists($tmp);
        try {
            $zip = new ZipArchive();
            $zip->open($zipPath);
            $zip->extractTo($tmp);
            $zip->close();

            // نسخة أمان من الحالة الحالية قبل أي استبدال
            $safety = $this->create('safety');

            // استعادة قاعدة البيانات
            if (($manifest['db_format'] ?? '') === 'file') {
                $connection = config('database.default');
                $dbPath = (string) config("database.connections.{$connection}.database");
                DB::purge($connection);
                @unlink($dbPath.'-wal');
                @unlink($dbPath.'-shm');
                if (! copy($tmp.'/database.sqlite', $dbPath)) {
                    throw new \RuntimeException('تعذّر استبدال ملف قاعدة البيانات.');
                }
                DB::connection($connection)->getPdo(); // تأكيد إعادة الاتصال بالملف الجديد
            } else {
                $this->importSql($tmp.'/database.sql');
            }

            // استعادة الملفات المرفوعة
            $publicRoot = storage_path('app/public');
            $gitignoreKept = is_file($publicRoot.'/.gitignore') ? file_get_contents($publicRoot.'/.gitignore') : null;
            File::cleanDirectory($publicRoot);
            $filesDir = $tmp.'/files';
            if (is_dir($filesDir)) {
                File::copyDirectory($filesDir, $publicRoot);
            }
            if ($gitignoreKept !== null && ! is_file($publicRoot.'/.gitignore')) {
                file_put_contents($publicRoot.'/.gitignore', $gitignoreKept);
            }

            return ['manifest' => $manifest, 'safety' => $safety];
        } finally {
            File::deleteDirectory($tmp);
        }
    }

    /** حذف أقدم النسخ مع الإبقاء على أحدث 10. */
    public function prune(): void
    {
        $items = $this->list();
        foreach (array_slice($items, self::MAX_BACKUPS) as $old) {
            @unlink($this->backupsPath().'/'.$old['name']);
        }
    }

    /** أسماء الجداول (عدا الجلسات) — تُستخدم في بيانات التعريف. */
    public function tableNames(): array
    {
        $driver = config('database.default');
        if ($driver === 'sqlite') {
            return collect(DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' AND name != 'sessions'"))
                ->map(fn ($r) => $r->name)->values()->all();
        }
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            return collect(DB::select('SHOW TABLES'))
                ->map(fn ($r) => array_values((array) $r)[0])
                ->reject(fn ($t) => $t === 'sessions')->values()->all();
        }

        return [];
    }

    /** كل الملفات تحت مجلد (تكرارياً). */
    protected function allFiles(string $dir): array
    {
        $files = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );
        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $files[] = $file->getPathname();
            }
        }
        sort($files);

        return $files;
    }

    /** تهريب القيم النصية داخل التفريغ حتى لا تكسر أسطر الجمل (أسطر جديدة، \ ). */
    protected function escapeForDump(string $value): string
    {
        return str_replace(['\\', "\n", "\r"], ['\\\\', '\\n', '\\r'], $value);
    }

    public function humanSize(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes.' B';
        }
        if ($bytes < 1024 * 1024) {
            return round($bytes / 1024, 1).' KB';
        }

        return round($bytes / (1024 * 1024), 2).' MB';
    }
}
