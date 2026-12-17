<?php

namespace App\Controllers;

use App\Controllers\BaseController;

class MaintenanceController extends BaseController
{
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

        return redirect()->to(base_url('settings/maintenance'))->with('message', "Mantenimiento general completado.<br><small class='text-muted'>{$sessionsCount} sesiones, {$debugCount} debugs y {$logsCount} logs eliminados.</small>");
    }

    // ---------------------------------------------------------------------
    // Descargar copia de seguridad de la base de datos (SQLite)
    // ---------------------------------------------------------------------
    public function downloadBackup()
    {
        $dbPath = config('Database')->default['database'];

        if (!file_exists($dbPath)) {
            return redirect()->to(base_url('settings/maintenance'))->with('error', 'El archivo de base de datos no existe.');
        }

        $filename = 'backup-otgest-' . date('Y-m-d_H-i-s') . '.db';
        $tempBackupPath = sys_get_temp_dir() . '/' . $filename;

        // Crear una copia segura usando VACUUM INTO para evitar corrupción si hay escrituras concurrentes
        try {
            $sqlite = new \SQLite3($dbPath);
            $sqlite->exec("VACUUM INTO '{$tempBackupPath}'");
            $sqlite->close();
        } catch (\Exception $e) {
            return redirect()->to(base_url('settings/maintenance'))->with('error', 'Error al generar la copia segura: ' . $e->getMessage());
        }

        $data = file_get_contents($tempBackupPath);
        unlink($tempBackupPath);

        return $this->response->download($filename, $data);
    }

    // ---------------------------------------------------------------------
    // Restaurar base de datos a partir de un archivo subido
    // ---------------------------------------------------------------------
    public function restoreBackup()
    {
        if ($this->request->getMethod() !== 'POST') {
            return redirect()->to(base_url('settings/maintenance'));
        }

        $file = $this->request->getFile('backup_file');

        if (!$file || !$file->isValid()) {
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

        // 1. Validar firma de cabecera de SQLite3
        $handle = fopen($tempPath, 'rb');
        if (!$handle) {
            return redirect()->back()->with('error', 'No se pudo leer el archivo temporal.');
        }
        $header = fread($handle, 15);
        fclose($handle);

        if ($header !== 'SQLite format 3') {
            return redirect()->back()->with('error', 'El archivo cargado no es una base de datos SQLite válida (cabecera incorrecta).');
        }

        // 2. Validar estructura de tablas de la app
        try {
            $sqlite = new \SQLite3($tempPath);
            // Comprobamos la existencia de las tablas básicas
            $tables = ['users', 'settings'];
            $missingTables = [];
            foreach ($tables as $table) {
                $check = $sqlite->querySingle("SELECT name FROM sqlite_master WHERE type='table' AND name='{$table}'");
                if (!$check) {
                    $missingTables[] = $table;
                }
            }

            if (!empty($missingTables)) {
                // Comprobar si es una base de datos antigua (legacy)
                $legacyTables = ['ordenes', 'plantillas', 'imagenes'];
                $isLegacy = true;
                foreach ($legacyTables as $lt) {
                    if (!$sqlite->querySingle("SELECT name FROM sqlite_master WHERE type='table' AND name='{$lt}'")) {
                        $isLegacy = false;
                        break;
                    }
                }

                if ($isLegacy) {
                    $sqlite->close();
                    
                    // Proceder a importar los datos heredados
                    $destDb = \Config\Database::connect();
                    $destDb->query("PRAGMA foreign_keys = OFF;");
                    $destDb->transBegin();

                    try {
                        $destDb->table('imagenes')->truncate();
                        $destDb->table('ordenes')->truncate();
                        $destDb->table('plantillas')->truncate();

                        $sourceDb = new \SQLite3($tempPath);
                        
                        $res = $sourceDb->query("SELECT * FROM plantillas");
                        while ($row = $res->fetchArray(SQLITE3_ASSOC)) { $destDb->table('plantillas')->insert($row); }
                        
                        $res = $sourceDb->query("SELECT * FROM ordenes");
                        while ($row = $res->fetchArray(SQLITE3_ASSOC)) { $destDb->table('ordenes')->insert($row); }
                        
                        $res = $sourceDb->query("SELECT * FROM imagenes");
                        while ($row = $res->fetchArray(SQLITE3_ASSOC)) { $destDb->table('imagenes')->insert($row); }

                        $sourceDb->close();

                        if ($destDb->transStatus() === false) {
                            $destDb->transRollback();
                            return redirect()->back()->with('error', 'Error al importar los datos heredados.');
                        } else {
                            $destDb->transCommit();
                            $destDb->query("PRAGMA foreign_keys = ON;");
                            return redirect()->to(base_url('settings/maintenance'))->with('message', '¡Base de datos antigua detectada! Se han importado correctamente las órdenes, imágenes y plantillas sin alterar el sistema actual.');
                        }
                    } catch (\Exception $e) {
                        $destDb->transRollback();
                        $destDb->query("PRAGMA foreign_keys = ON;");
                        return redirect()->back()->with('error', 'Error durante la importación: ' . $e->getMessage());
                    }
                }

                $sqlite->close();
                return redirect()->back()->with('error', "La base de datos cargada no es compatible (falta la tabla '{$missingTables[0]}').");
            }
            $sqlite->close();
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Error al verificar la estructura de la base de datos: ' . $e->getMessage());
        }

        // 3. Proceder con el reemplazo de la BD actual
        $dbPath = config('Database')->default['database'];
        $backupPath = $dbPath . '.bak';

        // Cerrar la conexión actual de CodeIgniter para liberar el archivo sqlite
        $db = \Config\Database::connect();
        $db->close();

        // Crear respaldo temporal del archivo actual
        if (file_exists($dbPath)) {
            if (!copy($dbPath, $backupPath)) {
                return redirect()->back()->with('error', 'No se pudo crear una copia de seguridad temporal antes del reemplazo.');
            }
        }

        // Reemplazar la base de datos activa
        try {
            if (!copy($tempPath, $dbPath)) {
                throw new \Exception('Fallo al copiar el nuevo archivo de base de datos.');
            }

            // Eliminar copia de seguridad temporal tras éxito
            if (file_exists($backupPath)) {
                unlink($backupPath);
            }
            
            // Cerrar sesión para evitar inconsistencias de usuarios/permisos borrados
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
