<?php

namespace Tests\Unit;

use App\Libraries\SystemBackup;
use CodeIgniter\Test\CIUnitTestCase;
use RuntimeException;
use ZipArchive;

final class SystemBackupTest extends CIUnitTestCase
{
    private string $workDir;
    private SystemBackup $backup;

    protected function setUp(): void
    {
        parent::setUp();
        $this->backup  = new SystemBackup();
        $this->workDir = sys_get_temp_dir() . '/otgest-backup-test-' . bin2hex(random_bytes(6));
        mkdir($this->workDir, 0755, true);
    }

    protected function tearDown(): void
    {
        $this->removeDir($this->workDir);
        parent::tearDown();
    }

    public function testCreateAndRestoreFullBackupZipRoundTrip(): void
    {
        $sourceDb      = $this->workDir . '/source.sqlite';
        $sourceUploads = $this->workDir . '/source_uploads';
        mkdir($sourceUploads . '/orders', 0755, true);
        mkdir($sourceUploads . '/pole_reports', 0755, true);

        $this->createSampleModernDb($sourceDb, 'tecnico_original');
        file_put_contents($sourceUploads . '/orders/foto1.jpg', 'jpg-bytes-1');
        file_put_contents($sourceUploads . '/pole_reports/mapa1.png', 'png-bytes-1');
        file_put_contents($sourceUploads . '/.DS_Store', 'ignored');

        $zipPath = $this->backup->createFullBackup($sourceDb, $sourceUploads, $this->workDir . '/full.zip');

        $this->assertFileExists($zipPath);
        $this->assertTrue($this->backup->isZipArchive($zipPath));

        // Verificar contenido del ZIP
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($zipPath) === true);
        $this->assertNotFalse($zip->locateName('database.sqlite'));
        $this->assertNotFalse($zip->locateName('manifest.json'));
        $this->assertNotFalse($zip->locateName('uploads/orders/foto1.jpg'));
        $this->assertNotFalse($zip->locateName('uploads/pole_reports/mapa1.png'));
        $this->assertFalse($zip->locateName('uploads/.DS_Store'));

        $manifest = json_decode((string) $zip->getFromName('manifest.json'), true);
        $this->assertSame('otgest-full-backup', $manifest['format']);
        $this->assertSame(2, $manifest['uploads_files_count']);
        $zip->close();

        // Preparar destino con datos distintos y un archivo obsoleto
        $destDb      = $this->workDir . '/dest.sqlite';
        $destUploads = $this->workDir . '/dest_uploads';
        mkdir($destUploads, 0755, true);
        $this->createSampleModernDb($destDb, 'tecnico_viejo');
        file_put_contents($destUploads . '/obsoleto.jpg', 'old');
        file_put_contents($destUploads . '/.htaccess', 'Options -Indexes');

        $result = $this->backup->restoreFullBackup($zipPath, $destDb, $destUploads);

        $this->assertSame(2, $result['restored_files']);
        $this->assertFileExists($destUploads . '/orders/foto1.jpg');
        $this->assertSame('jpg-bytes-1', file_get_contents($destUploads . '/orders/foto1.jpg'));
        $this->assertFileExists($destUploads . '/pole_reports/mapa1.png');
        $this->assertFileDoesNotExist($destUploads . '/obsoleto.jpg');
        $this->assertFileExists($destUploads . '/.htaccess');

        $sqlite = new \SQLite3($destDb, SQLITE3_OPEN_READONLY);
        $this->assertSame('tecnico_original', $sqlite->querySingle('SELECT username FROM users LIMIT 1'));
        $sqlite->close();
    }

    public function testRestoreFullBackupRejectsZipSlipTraversal(): void
    {
        $destDb      = $this->workDir . '/dest.sqlite';
        $destUploads = $this->workDir . '/dest_uploads';
        mkdir($destUploads, 0755, true);
        $this->createSampleModernDb($destDb, 'intacto');

        $maliciousZip = $this->workDir . '/zipslip.zip';
        $zip          = new ZipArchive();
        $zip->open($maliciousZip, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFile($destDb, 'database.sqlite');
        $zip->addFromString('uploads/../../escape.txt', 'pwn');
        $zip->close();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Ruta peligrosa');
        $this->backup->restoreFullBackup($maliciousZip, $destDb, $destUploads);
    }

    public function testRestoreFullBackupRejectsExecutableFilesInUploads(): void
    {
        $destDb      = $this->workDir . '/dest.sqlite';
        $destUploads = $this->workDir . '/dest_uploads';
        mkdir($destUploads, 0755, true);
        $this->createSampleModernDb($destDb, 'intacto');

        $maliciousZip = $this->workDir . '/shell.zip';
        $zip          = new ZipArchive();
        $zip->open($maliciousZip, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFile($destDb, 'database.sqlite');
        $zip->addFromString('uploads/orders/shell.php', '<?php echo 1;');
        $zip->close();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Tipo de archivo no permitido');
        $this->backup->restoreFullBackup($maliciousZip, $destDb, $destUploads);
    }

    public function testRestoreFullBackupRejectsZipWithoutDatabase(): void
    {
        $destDb      = $this->workDir . '/dest.sqlite';
        $destUploads = $this->workDir . '/dest_uploads';
        mkdir($destUploads, 0755, true);
        $this->createSampleModernDb($destDb, 'intacto');

        $invalidZip = $this->workDir . '/nodb.zip';
        $zip        = new ZipArchive();
        $zip->open($invalidZip, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('uploads/orders/foto.jpg', 'data');
        $zip->close();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('database.sqlite');
        $this->backup->restoreFullBackup($invalidZip, $destDb, $destUploads);
    }

    private function createSampleModernDb(string $path, string $username): void
    {
        $sqlite = new \SQLite3($path);
        $sqlite->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, username TEXT);');
        $sqlite->exec('CREATE TABLE settings (id INTEGER PRIMARY KEY, key TEXT, value TEXT);');
        $stmt = $sqlite->prepare('INSERT INTO users (username) VALUES (:u)');
        $stmt->bindValue(':u', $username, SQLITE3_TEXT);
        $stmt->execute();
        $sqlite->close();
    }

    private function removeDir(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($it as $item) {
            $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }
        @rmdir($dir);
    }
}
