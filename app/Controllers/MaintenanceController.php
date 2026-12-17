<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Libraries\SystemBackup;

class MaintenanceController extends BaseController
{
    protected SystemBackup $backup;

    public function __construct()
    {
        $this->backup = new SystemBackup();
    }
    // ---------------------------------------------------------------------
    // Mostrar vista de Mantenimiento del Sistema
    // ---------------------------------------------------------------------
    public function maintenance()
    {
        $data = [
            'title' => 'Mantenimiento del Sistema',
        ];

        echo view('template/header', $data);
        echo view('settings/maintenance', $data);
        echo view('template/footer');
    }

    // ---------------------------------------------------------------------
    // Limpieza de archivos de sesión de CodeIgniter
    // ---------------------------------------------------------------------
    public function clearSessions()
    {
        $count = $this->cleanDirectory(WRITEPATH . 'session');
        return redirect()->to(base_url('settings/maintenance'))->with('message', "Se limpiaron {$count} archivos de sesión inactivos.");
    }

    // ---------------------------------------------------------------------
    // Limpieza de archivos del Debugbar
    // ---------------------------------------------------------------------
    public function clearDebugbar()
    {
        $count = $this->cleanDirectory(WRITEPATH . 'debugbar');
        return redirect()->to(base_url('settings/maintenance'))->with('message', "Se limpiaron {$count} archivos de depuración del Debugbar.");
    }

    // ---------------------------------------------------------------------
    // Optimizar Base de Datos (VACUUM)
    // ---------------------------------------------------------------------
    public function optimizeDb()
    {
        try {
            $db = \Config\Database::connect();
            $db->query('VACUUM;');
            (new \App\Libraries\AuditLogger())->record('maintenance', 'maintenance_run', 'Ejecutó optimización de base de datos (VACUUM)');
            return redirect()->to(base_url('settings/maintenance'))->with('message', 'La base de datos SQLite ha sido desfragmentada y optimizada correctamente.');
        } catch (\Exception $e) {
            return redirect()->to(base_url('settings/maintenance'))->with('error', 'Error al optimizar la base de datos: ' . $e->getMessage());
        }
    }

    // ---------------------------------------------------------------------
    // Limpieza de archivos de logs
    // ---------------------------------------------------------------------
    public function clearLogs()
    {
        $count = $this->cleanDirectory(WRITEPATH . 'logs');
        return redirect()->to(base_url('settings/maintenance'))->with('message', "Se limpiaron {$count} archivos de logs de error.");
    }

    // ---------------------------------------------------------------------
    // Ejecutar todo el mantenimiento del sistema
    // ---------------------------------------------------------------------
    public function clearAll()
    {
        $sessionsCount = $this->cleanDirectory(WRITEPATH . 'session');
        $debugCount = $this->cleanDirectory(WRITEPATH . 'debugbar');
        $logsCount = $this->cleanDirectory(WRITEPATH . 'logs');

        (new \App\Libraries\AuditLogger())->record(
            'maintenance',
            'maintenance_run',
            "Ejecutó mantenimiento general ({$sessionsCount} sesiones, {$debugCount} debugs, {$logsCount} logs)"
        );

        return redirect()->to(base_url('settings/maintenance'))->with('message', "Mantenimiento general completado.<br><small class='text-muted'>{$sessionsCount} sesiones, {$debugCount} debugs y {$logsCount} logs eliminados.</small>");
    }

    // ---------------------------------------------------------------------
    // Descargar copia de seguridad de la base de datos (SQLite)
    // ---------------------------------------------------------------------
    public function downloadBackup()
    {
        $dbPath = config('Database')->default['database'];

        if (! file_exists($dbPath)) {
            return redirect()->to(base_url('settings/maintenance'))->with('error', 'El archivo de base de datos no existe.');
        }

        $filename = 'backup-otgest-db-' . date('Y-m-d_H-i-s') . '.db';

        try {
            $tempBackupPath = $this->backup->createDatabaseBackup($dbPath);
        } catch (\Throwable $e) {
            return redirect()->to(base_url('settings/maintenance'))->with('error', 'Error al generar la copia segura: ' . $e->getMessage());
        }

        register_shutdown_function(static function () use ($tempBackupPath): void {
            if (is_file($tempBackupPath)) {
                @unlink($tempBackupPath);
            }
        });

        (new \App\Libraries\AuditLogger())->record('maintenance', 'backup_downloaded', "Descargó copia de base de datos ({$filename})");

        return $this->response->download($tempBackupPath, null)->setFileName($filename);
    }

    // ---------------------------------------------------------------------
    // Descargar copia de seguridad completa (.zip: BD SQLite + public/uploads/)
    // ---------------------------------------------------------------------
    public function downloadFullBackup()
    {
        $dbPath     = config('Database')->default['database'];
        $uploadsDir = FCPATH . 'uploads';

        if (! file_exists($dbPath)) {
            return redirect()->to(base_url('settings/maintenance'))->with('error', 'El archivo de base de datos no existe.');
        }

        $filename = 'backup-otgest-completo-' . date('Y-m-d_H-i-s') . '.zip';

        try {
            $tempZipPath = $this->backup->createFullBackup($dbPath, $uploadsDir);
        } catch (\Throwable $e) {
            return redirect()->to(base_url('settings/maintenance'))->with('error', 'Error al generar la copia de seguridad completa: ' . $e->getMessage());
        }

        register_shutdown_function(static function () use ($tempZipPath): void {
            if (is_file($tempZipPath)) {
                @unlink($tempZipPath);
            }
        });

        (new \App\Libraries\AuditLogger())->record('maintenance', 'backup_downloaded', "Descargó copia completa del sistema ({$filename})");

        return $this->response->download($tempZipPath, null)->setFileName($filename);
    }

    // ---------------------------------------------------------------------
    // Restaurar copia de seguridad (.zip completo o .db/.sqlite)
    // ---------------------------------------------------------------------
    public function restoreBackup()
    {
        if ($this->request->getMethod() !== 'POST') {
            return redirect()->to(base_url('settings/maintenance'));
        }

        $file = $this->request->getFile('backup_file');

        if (! $file || ! $file->isValid()) {
            $maxUpload = ini_get('upload_max_filesize');
            $maxPost   = ini_get('post_max_size');
            if ($file && in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
                return redirect()->back()->with(
                    'error',
                    "El archivo supera el límite de subida de PHP (upload_max_filesize={$maxUpload}, post_max_size={$maxPost}). Aumenta estos valores en php.ini."
                );
            }
            $reason = $file ? $file->getErrorString() : "posiblemente supera post_max_size={$maxPost}";
            return redirect()->back()->with('error', "No se pudo subir el archivo de respaldo ({$reason}).");
        }

        $tempPath = $file->getRealPath();
        $dbPath   = config('Database')->default['database'];

        // Caso A: Copia de seguridad completa en formato ZIP (BD + public/uploads/)
        if ($this->backup->isZipArchive($tempPath)) {
            try {
                // Cerrar la conexión actual de CodeIgniter para liberar el archivo SQLite
                $db = \Config\Database::connect();
                $db->close();

                $result = $this->backup->restoreFullBackup($tempPath, $dbPath, FCPATH . 'uploads');

                $filesCount = (int) ($result['restored_files'] ?? 0);
                (new \App\Libraries\AuditLogger(\Config\Database::connect(null, false)))->record(
                    'maintenance',
                    'backup_restored',
                    "Restauró copia completa ZIP (BD + {$filesCount} archivos adjuntos)"
                );

                auth()->logout();

                return redirect()->to(base_url('login'))->with(
                    'message',
                    "Copia completa restaurada correctamente (base de datos y {$filesCount} archivo(s) adjunto(s)).<br><small class='text-muted'>Por razones de seguridad, tu sesión ha sido cerrada.</small>"
                );
            } catch (\Throwable $e) {
                return redirect()->back()->with('error', 'Error al restaurar la copia completa: ' . $e->getMessage());
            }
        }

        // Caso B: Respaldo de solo base de datos SQLite (.db / .sqlite)
        try {
            $schemaType = $this->backup->inspectSqliteSchema($tempPath);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        if ($schemaType === 'legacy') {
            $destDb = \Config\Database::connect();
            $destDb->query('PRAGMA foreign_keys = OFF;');
            $destDb->transBegin();

            try {
                $destDb->table('imagenes')->truncate();
                $destDb->table('ordenes')->truncate();
                $destDb->table('plantillas')->truncate();

                $sourceDb = new \SQLite3($tempPath, SQLITE3_OPEN_READONLY);

                $res = $sourceDb->query('SELECT * FROM plantillas');
                while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
                    $destDb->table('plantillas')->insert($row);
                }

                $res = $sourceDb->query('SELECT * FROM ordenes');
                while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
                    $destDb->table('ordenes')->insert($row);
                }

                $res = $sourceDb->query('SELECT * FROM imagenes');
                while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
                    $destDb->table('imagenes')->insert($row);
                }

                $sourceDb->close();

                if ($destDb->transStatus() === false) {
                    $destDb->transRollback();
                    $destDb->query('PRAGMA foreign_keys = ON;');
                    return redirect()->back()->with('error', 'Error al importar los datos heredados.');
                }

                $destDb->transCommit();
                $destDb->query('PRAGMA foreign_keys = ON;');
                return redirect()->to(base_url('settings/maintenance'))->with('message', '¡Base de datos antigua detectada! Se han importado correctamente las órdenes, imágenes y plantillas sin alterar el sistema actual.');
            } catch (\Throwable $e) {
                $destDb->transRollback();
                $destDb->query('PRAGMA foreign_keys = ON;');
                return redirect()->back()->with('error', 'Error durante la importación: ' . $e->getMessage());
            }
        }

        // Proceder con el reemplazo de la BD actual
        $backupPath = $dbPath . '.bak';

        // Cerrar la conexión actual de CodeIgniter para liberar el archivo sqlite
        $db = \Config\Database::connect();
        $db->close();

        // Crear respaldo temporal del archivo actual
        if (file_exists($dbPath)) {
            if (! copy($dbPath, $backupPath)) {
                return redirect()->back()->with('error', 'No se pudo crear una copia de seguridad temporal antes del reemplazo.');
            }
        }

        // Reemplazar la base de datos activa
        try {
            if (! copy($tempPath, $dbPath)) {
                throw new \Exception('Fallo al copiar el nuevo archivo de base de datos.');
            }

            // Eliminar copia de seguridad temporal tras éxito
            if (file_exists($backupPath)) {
                unlink($backupPath);
            }

            // Cerrar sesión para evitar inconsistencias de usuarios/permisos borrados
            (new \App\Libraries\AuditLogger(\Config\Database::connect(null, false)))->record(
                'maintenance',
                'backup_restored',
                'Restauró copia de base de datos SQLite'
            );
            auth()->logout();

            return redirect()->to(base_url('login'))->with('message', "Base de datos restaurada correctamente.<br><small class='text-muted'>Por razones de seguridad, tu sesión ha sido cerrada.</small>");
        } catch (\Throwable $e) {
            // Revertir en caso de fallo
            if (file_exists($backupPath)) {
                copy($backupPath, $dbPath);
                unlink($backupPath);
            }
            return redirect()->back()->with('error', 'Error al restaurar la base de datos: ' . $e->getMessage());
        }
    }

    // ---------------------------------------------------------------------
    // Helper privado para vaciar archivos de un directorio
    // ---------------------------------------------------------------------
    private function cleanDirectory($path)
    {
        $path = rtrim($path, '/') . '/';
        if (!is_dir($path)) {
            return 0;
        }

        $count = 0;
        $files = glob($path . '*');
        $currentSessionId = session_id();

        foreach ($files as $file) {
            if (is_file($file)) {
                $basename = basename($file);
                if ($basename === 'index.html' || $basename === '.gitignore' || $basename === '.htaccess') {
                    continue;
                }
                if ($currentSessionId && strpos($basename, $currentSessionId) !== false) {
                    continue;
                }
                if (@unlink($file)) {
                    $count++;
                }
            }
        }
        return $count;
    }
}
