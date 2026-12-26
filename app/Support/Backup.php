<?php

namespace App\Support;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use PDO;
use RuntimeException;
use ZipArchive;

class Backup
{
    public static function create(?string $name = null): string
    {
        $folder = self::folder();
        $snapshot = "{$folder}/snapshot.sqlite";
        $path = $folder . '/' . ($name ?? 'tindahan-backup-' . now()->format('Y-m-d-His') . '.zip');

        File::delete($snapshot);
        DB::statement("VACUUM INTO '" . str_replace("'", "''", $snapshot) . "'");

        $zip = new ZipArchive();

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Could not create the backup.');
        }

        $zip->addFile($snapshot, 'database.sqlite');

        foreach (['products', 'logos'] as $directory) {
            foreach (Storage::disk('public')->files($directory) as $file) {
                $zip->addFile(Storage::disk('public')->path($file), $file);
            }
        }

        $zip->close();
        File::delete($snapshot);

        return $path;
    }

    public static function restore(string $zipPath): void
    {
        $zip = new ZipArchive();

        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('This is not a valid zip file.');
        }

        $data = $zip->getFromName('database.sqlite');

        if ($data === false || ! str_starts_with($data, "SQLite format 3\0")) {
            throw new RuntimeException('This is not a tindahan backup.');
        }

        $temp = self::folder() . '/restore.sqlite';
        File::put($temp, $data);

        $pdo = new PDO('sqlite:' . $temp);
        $tables = $pdo->query("select name from sqlite_master where type = 'table'")->fetchAll(PDO::FETCH_COLUMN);
        $pdo = null;

        if (array_diff(['users', 'products', 'sales'], $tables)) {
            File::delete($temp);
            throw new RuntimeException('This is not a tindahan backup.');
        }

        // Safety copy of the current data
        self::create('before-restore.zip');

        $database = DB::connection()->getDatabaseName();
        DB::purge();
        File::delete(["{$database}-wal", "{$database}-shm"]);
        File::copy($temp, $database);
        File::delete($temp);

        // Adds newer columns if the backup is old
        Artisan::call('migrate', ['--force' => true]);

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entry = $zip->getNameIndex($i);

            // Only image files directly inside products/logos
            if (preg_match('#^(products|logos)/[^/\\\\]+\.(jpe?g|png|gif|webp|avif|bmp)$#i', $entry)) {
                Storage::disk('public')->put($entry, $zip->getFromIndex($i));
            }
        }

        $zip->close();
    }

    protected static function folder(): string
    {
        File::ensureDirectoryExists(storage_path('app/backups'));

        return storage_path('app/backups');
    }
}
