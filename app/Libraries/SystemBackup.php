<?php

namespace App\Libraries;

use RuntimeException;
use ZipArchive;

class SystemBackup
{
    /**
     * Extensiones ejecutables prohibidas dentro de uploads/ al restaurar un ZIP.
     *
     * @var list<string>
     */
    private const BLOCKED_UPLOAD_EXTENSIONS = [
        'php', 'phtml', 'php3', 'php4', 'php5', 'php7', 'php8', 'phar',
        'sh', 'bash', 'zsh', 'bat', 'cmd', 'exe', 'dll', 'so', 'cgi', 'pl', 'py', 'rb', 'js', 'jsp', 'asp', 'aspx',
    ];

    // ---------------------------------------------------------------------
    // Crear copia consistente de la base de datos SQLite usando VACUUM INTO
    // ---------------------------------------------------------------------
    public function createDatabaseBackup(string $dbPath, ?string $targetPath = null): string
    {
        if (! is_file($dbPath)) {
            throw new RuntimeException('El archivo de base de datos no existe.');
        }

        $tempPath = $targetPath ?? $this->createTempFilePath('backup-otgest-db-', '.db');
        if (is_file($tempPath)) {
            @unlink($tempPath);
        }

        $sqlite = new \SQLite3($dbPath);
        try {
            $escaped = str_replace("'", "''", $tempPath);
            if ($sqlite->exec("VACUUM INTO '{$escaped}'") === false) {
                throw new RuntimeException('No se pudo ejecutar VACUUM INTO: ' . $sqlite->lastErrorMsg());
            }
        } finally {
            $sqlite->close();
        }

        if (! is_file($tempPath)) {
            throw new RuntimeException('No se generó el archivo temporal de la base de datos.');
        }

        return $tempPath;
    }

    // ---------------------------------------------------------------------
    // Crear copia de seguridad completa (.zip) con BD SQLite + public/uploads/
    // ---------------------------------------------------------------------
    public function createFullBackup(string $dbPath, string $uploadsDir, ?string $targetZipPath = null): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('La extensión PHP ZipArchive no está disponible en el servidor.');
        }

        $tempDbPath = $this->createDatabaseBackup($dbPath);
        $zipPath    = $targetZipPath ?? $this->createTempFilePath('backup-otgest-full-', '.zip');
        if (is_file($zipPath)) {
            @unlink($zipPath);
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tempDbPath);
            throw new RuntimeException('No se pudo crear el archivo ZIP de respaldo.');
        }

        try {
            if (! $zip->addFile($tempDbPath, 'database.sqlite')) {
                throw new RuntimeException('No se pudo añadir la base de datos al archivo ZIP.');
            }

            $uploadsCount = 0;
            $realUploads  = is_dir($uploadsDir) ? realpath($uploadsDir) : false;

            if ($realUploads !== false) {
                $iterator = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($realUploads, \FilesystemIterator::SKIP_DOTS),
                    \RecursiveIteratorIterator::SELF_FIRST
                );

                foreach ($iterator as $item) {
                    if ($item->isLink()) {
                        continue;
                    }

                    $basename = $item->getBasename();
                    if ($basename === '.DS_Store' || $basename === 'Thumbs.db') {
                        continue;
                    }

                    $fullPath     = $item->getRealPath();
                    $relativePath = ltrim(str_replace('\\', '/', substr($fullPath, strlen($realUploads))), '/');
                    if ($relativePath === '') {
                        continue;
                    }

                    $zipEntry = 'uploads/' . $relativePath;
                    if ($item->isDir()) {
                        $zip->addEmptyDir($zipEntry);
                    } elseif ($item->isFile()) {
                        if ($zip->addFile($fullPath, $zipEntry)) {
                            $uploadsCount++;
                        }
                    }
                }
            }

            $manifest = [
                'format'              => 'otgest-full-backup',
                'version'             => 1,
                'created_at'          => date('c'),
                'database_file'       => 'database.sqlite',
                'uploads_files_count' => $uploadsCount,
            ];

            $zip->addFromString('manifest.json', (string) json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            $zip->close();
        } catch (\Throwable $e) {
            $zip->close();
            @unlink($zipPath);
            throw $e;
        } finally {
            @unlink($tempDbPath);
        }

        return $zipPath;
    }

    // ---------------------------------------------------------------------
    // Detectar si un archivo subido es un ZIP por su firma mágica
    // ---------------------------------------------------------------------
    public function isZipArchive(string $filePath): bool
    {
        $handle = @fopen($filePath, 'rb');
        if (! $handle) {
            return false;
        }
        $magic = fread($handle, 4);
        fclose($handle);

        return $magic === "PK\x03\x04";
    }

    // ---------------------------------------------------------------------
    // Detectar si un archivo es una base de datos SQLite3 válida
    // ---------------------------------------------------------------------
    public function isSqliteDatabase(string $filePath): bool
    {
        $handle = @fopen($filePath, 'rb');
        if (! $handle) {
            return false;
        }
        $header = fread($handle, 15);
        fclose($handle);

        return $header === 'SQLite format 3';
    }

    // ---------------------------------------------------------------------
    // Validar tablas mínimas de una BD SQLite de OtGest
    // Retorna: 'modern', 'legacy' o lanza RuntimeException si es inválida
    // ---------------------------------------------------------------------
    public function inspectSqliteSchema(string $sqlitePath): string
    {
        if (! $this->isSqliteDatabase($sqlitePath)) {
            throw new RuntimeException('El archivo cargado no es una base de datos SQLite válida (cabecera incorrecta).');
        }

        $sqlite = new \SQLite3($sqlitePath, SQLITE3_OPEN_READONLY);
        try {
            $requiredModern = ['users', 'settings'];
            $missingModern  = [];
            foreach ($requiredModern as $table) {
                $found = $sqlite->querySingle("SELECT name FROM sqlite_master WHERE type='table' AND name='{$table}'");
                if (! $found) {
                    $missingModern[] = $table;
                }
            }

            if ($missingModern === []) {
                return 'modern';
            }

            $requiredLegacy = ['ordenes', 'plantillas', 'imagenes'];
            $isLegacy       = true;
            foreach ($requiredLegacy as $lt) {
                if (! $sqlite->querySingle("SELECT name FROM sqlite_master WHERE type='table' AND name='{$lt}'")) {
                    $isLegacy = false;
                    break;
                }
            }

            if ($isLegacy) {
                return 'legacy';
            }

            throw new RuntimeException("La base de datos cargada no es compatible (falta la tabla '{$missingModern[0]}').");
        } finally {
            $sqlite->close();
        }
    }

    // ---------------------------------------------------------------------
    // Restaurar copia de seguridad completa (.zip): BD SQLite + public/uploads/
    // ---------------------------------------------------------------------
    public function restoreFullBackup(string $zipPath, string $dbPath, string $uploadsDir): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('La extensión PHP ZipArchive no está disponible en el servidor.');
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('No se pudo abrir el archivo ZIP de respaldo.');
        }

        $stagingDir = sys_get_temp_dir() . '/otgest-restore-' . bin2hex(random_bytes(8));
        if (! @mkdir($stagingDir, 0755, true) && ! is_dir($stagingDir)) {
            $zip->close();
            throw new RuntimeException('No se pudo crear el directorio temporal para restaurar el respaldo.');
        }

        $stagedDbPath     = null;
        $stagedUploadsDir = $stagingDir . '/uploads';
        $restoredFiles    = 0;
        $zipOpen          = true;

        try {
            // 1. Validar TODAS las entradas del ZIP antes de extraer nada
            $hasDatabase = false;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entryName = $zip->getNameIndex($i);
                if ($entryName === false) {
                    continue;
                }

                $normalized = $this->validateZipEntryName($entryName);
                if ($normalized === 'database.sqlite') {
                    $hasDatabase = true;
                    continue;
                }

                if ($normalized === 'manifest.json') {
                    continue;
                }

                if (str_starts_with($normalized, 'uploads/')) {
                    $this->validateUploadZipEntry($normalized);
                    continue;
                }

                throw new RuntimeException("El archivo ZIP contiene una entrada no permitida: {$entryName}");
            }

            if (! $hasDatabase) {
                throw new RuntimeException('El archivo ZIP no contiene database.sqlite.');
            }

            // 2. Extraer database.sqlite y archivos de uploads/ en staging seguro
            $stagedDbPath = $stagingDir . '/database.sqlite';
            $this->extractEntryToFile($zip, 'database.sqlite', $stagedDbPath);

            // Validar que database.sqlite sea una BD moderna válida de OtGest
            $schemaType = $this->inspectSqliteSchema($stagedDbPath);
            if ($schemaType !== 'modern') {
                throw new RuntimeException('La copia completa ZIP debe contener una base de datos OtGest moderna válida.');
            }

            @mkdir($stagedUploadsDir, 0755, true);

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entryName = $zip->getNameIndex($i);
                if ($entryName === false) {
                    continue;
                }

                $normalized = str_replace('\\', '/', $entryName);
                if (! str_starts_with($normalized, 'uploads/')) {
                    continue;
                }

                $relative = substr($normalized, strlen('uploads/'));
                if ($relative === '' || str_ends_with($relative, '/')) {
                    $dirTarget = $stagedUploadsDir . '/' . rtrim($relative, '/');
                    if (! is_dir($dirTarget)) {
                        @mkdir($dirTarget, 0755, true);
                    }
                    continue;
                }

                $targetFile = $stagedUploadsDir . '/' . $relative;
                $parentDir  = dirname($targetFile);
                if (! is_dir($parentDir)) {
                    @mkdir($parentDir, 0755, true);
                }

                $this->extractEntryToFile($zip, $entryName, $targetFile);
                $restoredFiles++;
            }

            $zip->close();
            $zipOpen = false;

            // Preservar .htaccess actual de public/uploads/ si el respaldo no trae uno
            $existingHtaccess = rtrim($uploadsDir, '/') . '/.htaccess';
            $stagedHtaccess   = $stagedUploadsDir . '/.htaccess';
            if (! is_file($stagedHtaccess) && is_file($existingHtaccess)) {
                @copy($existingHtaccess, $stagedHtaccess);
            }

            // 3. Reemplazar BD y uploads/ con respaldo temporal y rollback en caso de error
            $this->swapDatabaseAndUploads($stagedDbPath, $stagedUploadsDir, $dbPath, $uploadsDir);

            return [
                'restored_files' => $restoredFiles,
            ];
        } catch (\Throwable $e) {
            if ($zipOpen) {
                @$zip->close();
            }
            throw $e;
        } finally {
            $this->deleteDirectory($stagingDir);
        }
    }

    // ---------------------------------------------------------------------
    // Intercambio seguro de BD y carpeta uploads/ con rollback si algo falla
    // ---------------------------------------------------------------------
    private function swapDatabaseAndUploads(
        string $stagedDbPath,
        string $stagedUploadsDir,
        string $dbPath,
        string $uploadsDir
    ): void {
        $dbBackupPath      = $dbPath . '.bak-' . bin2hex(random_bytes(4));
        $uploadsCleanPath  = rtrim($uploadsDir, '/');
        $uploadsBackupPath = $uploadsCleanPath . '.bak-' . bin2hex(random_bytes(4));

        $dbBackedUp      = false;
        $uploadsBackedUp = false;

        try {
            if (is_file($dbPath)) {
                if (! @copy($dbPath, $dbBackupPath)) {
                    throw new RuntimeException('No se pudo crear una copia de seguridad temporal de la base de datos.');
                }
                $dbBackedUp = true;
            }

            if (is_dir($uploadsCleanPath)) {
                if (! @rename($uploadsCleanPath, $uploadsBackupPath)) {
                    throw new RuntimeException('No se pudo respaldar temporalmente la carpeta public/uploads/.');
                }
                $uploadsBackedUp = true;
            }

            if (! @copy($stagedDbPath, $dbPath)) {
                throw new RuntimeException('Fallo al reemplazar el archivo de base de datos.');
            }

            if (! @rename($stagedUploadsDir, $uploadsCleanPath)) {
                // Fallback si staging está en otro filesystem (ej. /tmp vs /var/www)
                $this->copyDirectory($stagedUploadsDir, $uploadsCleanPath);
            }

            // Éxito: eliminar backups temporales
            if ($dbBackedUp && is_file($dbBackupPath)) {
                @unlink($dbBackupPath);
            }
            if ($uploadsBackedUp && is_dir($uploadsBackupPath)) {
                $this->deleteDirectory($uploadsBackupPath);
            }
        } catch (\Throwable $e) {
            // Rollback completo
            if ($dbBackedUp && is_file($dbBackupPath)) {
                @copy($dbBackupPath, $dbPath);
                @unlink($dbBackupPath);
            }
            if ($uploadsBackedUp && is_dir($uploadsBackupPath)) {
                if (is_dir($uploadsCleanPath)) {
                    $this->deleteDirectory($uploadsCleanPath);
                }
                @rename($uploadsBackupPath, $uploadsCleanPath);
            }
            throw $e;
        }
    }

    // ---------------------------------------------------------------------
    // Validar ruta de entrada dentro del ZIP contra Zip-Slip / Path Traversal
    // ---------------------------------------------------------------------
    private function validateZipEntryName(string $entryName): string
    {
        if ($entryName === '' || str_contains($entryName, "\0")) {
            throw new RuntimeException('Nombre de archivo inválido dentro del ZIP.');
        }

        $normalized = str_replace('\\', '/', $entryName);

        if (str_starts_with($normalized, '/') || preg_match('/^[a-zA-Z]:\//', $normalized)) {
            throw new RuntimeException("Ruta absoluta no permitida en el ZIP: {$entryName}");
        }

        $segments = explode('/', rtrim($normalized, '/'));
        foreach ($segments as $segment) {
            if ($segment === '..' || $segment === '.') {
                throw new RuntimeException("Ruta peligrosa detectada en el ZIP: {$entryName}");
            }
        }

        return $normalized;
    }

    // ---------------------------------------------------------------------
    // Validar archivo dentro de uploads/ (bloquear scripts ejecutables)
    // ---------------------------------------------------------------------
    private function validateUploadZipEntry(string $normalizedEntry): void
    {
        if (str_ends_with($normalizedEntry, '/')) {
            return;
        }

        $basename = basename($normalizedEntry);
        if ($basename === '.htaccess') {
            return;
        }

        $ext = strtolower(pathinfo($basename, PATHINFO_EXTENSION));
        if ($ext !== '' && in_array($ext, self::BLOCKED_UPLOAD_EXTENSIONS, true)) {
            throw new RuntimeException("Tipo de archivo no permitido en uploads/: {$basename}");
        }
    }

    // ---------------------------------------------------------------------
    // Extraer una entrada concreta de un ZipArchive a disco sin usar extractTo
    // ---------------------------------------------------------------------
    private function extractEntryToFile(ZipArchive $zip, string $entryName, string $destPath): void
    {
        $stream = $zip->getStream($entryName);
        if (! is_resource($stream)) {
            throw new RuntimeException("No se pudo leer la entrada '{$entryName}' del archivo ZIP.");
        }

        $out = @fopen($destPath, 'wb');
        if (! is_resource($out)) {
            fclose($stream);
            throw new RuntimeException("No se pudo escribir el archivo temporal para '{$entryName}'.");
        }

        try {
            stream_copy_to_stream($stream, $out);
        } finally {
            fclose($stream);
            fclose($out);
        }
    }

    // ---------------------------------------------------------------------
    // Copiar un directorio recursivamente (fallback cross-filesystem)
    // ---------------------------------------------------------------------
    private function copyDirectory(string $source, string $dest): void
    {
        if (! is_dir($dest) && ! @mkdir($dest, 0755, true) && ! is_dir($dest)) {
            throw new RuntimeException("No se pudo crear el directorio destino: {$dest}");
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $item) {
            $relative = substr($item->getPathname(), strlen($source) + 1);
            $target   = $dest . '/' . $relative;
            if ($item->isDir()) {
                if (! is_dir($target)) {
                    @mkdir($target, 0755, true);
                }
            } elseif ($item->isFile()) {
                if (! @copy($item->getPathname(), $target)) {
                    throw new RuntimeException("No se pudo copiar el archivo: {$relative}");
                }
            }
        }
    }

    // ---------------------------------------------------------------------
    // Eliminar un directorio y todo su contenido recursivamente
    // ---------------------------------------------------------------------
    private function deleteDirectory(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $item) {
            if ($item->isDir()) {
                @rmdir($item->getPathname());
            } else {
                @unlink($item->getPathname());
            }
        }

        @rmdir($dir);
    }

    // ---------------------------------------------------------------------
    // Generar ruta temporal única en el directorio temporal del sistema
    // ---------------------------------------------------------------------
    private function createTempFilePath(string $prefix, string $extension): string
    {
        return sys_get_temp_dir() . '/' . $prefix . date('Y-m-d_H-i-s') . '-' . bin2hex(random_bytes(4)) . $extension;
    }
}
