<?php

namespace Tests\Unit;

use App\Libraries\ImageOptimizer;
use CodeIgniter\Test\CIUnitTestCase;

final class ImageOptimizerTest extends CIUnitTestCase
{
    private string $workDir;
    private ImageOptimizer $optimizer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->optimizer = new ImageOptimizer();
        $this->workDir   = sys_get_temp_dir() . '/otgest-img-opt-' . bin2hex(random_bytes(6));
        mkdir($this->workDir, 0755, true);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->workDir)) {
            foreach (glob($this->workDir . '/*') ?: [] as $file) {
                @unlink($file);
            }
            @rmdir($this->workDir);
        }
        parent::tearDown();
    }

    public function testCalculateDimensionsPreservesAspectRatioAndNeverUpscales(): void
    {
        $this->assertSame([1920, 1280, true], $this->optimizer->calculateDimensions(3000, 2000, 1920));
        $this->assertSame([1280, 1920, true], $this->optimizer->calculateDimensions(2000, 3000, 1920));
        $this->assertSame([1200, 800, false], $this->optimizer->calculateDimensions(1200, 800, 1920));
        $this->assertSame([1920, 1920, false], $this->optimizer->calculateDimensions(1920, 1920, 1920));
    }

    public function testOptimizeResizesAndCompressesLargeJpeg(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('Extensión GD no disponible.');
        }

        $path = $this->workDir . '/large.jpg';
        $img  = imagecreatetruecolor(3000, 2000);
        // Rellenar con franjas de color para que el archivo tenga contenido real comprimible
        for ($y = 0; $y < 2000; $y += 20) {
            $color = imagecolorallocate($img, ($y * 3) % 255, ($y * 7) % 255, ($y * 11) % 255);
            imagefilledrectangle($img, 0, $y, 2999, $y + 19, $color);
        }
        imagejpeg($img, $path, 100);
        imagedestroy($img);

        $beforeSize = filesize($path);
        $result     = $this->optimizer->optimize($path, 1920, 80);

        $this->assertTrue($result['optimized']);
        $this->assertTrue($result['resized']);
        $this->assertSame(1920, $result['width']);
        $this->assertSame(1280, $result['height']);
        $this->assertLessThan($beforeSize, $result['final_size']);

        $info = getimagesize($path);
        $this->assertSame(1920, $info[0]);
        $this->assertSame(1280, $info[1]);
        $this->assertSame('image/jpeg', $info['mime']);
    }

    public function testOptimizeResizesLargePngAndPreservesTransparency(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('Extensión GD no disponible.');
        }

        $path = $this->workDir . '/large.png';
        $img  = imagecreatetruecolor(2400, 1200);
        imagealphablending($img, false);
        imagesavealpha($img, true);
        $transparent = imagecolorallocatealpha($img, 0, 0, 0, 127);
        imagefilledrectangle($img, 0, 0, 2399, 1199, $transparent);
        $blue = imagecolorallocate($img, 30, 120, 220);
        imagefilledrectangle($img, 400, 300, 2000, 900, $blue);
        imagepng($img, $path, 0);
        imagedestroy($img);

        $result = $this->optimizer->optimize($path, 1920, 80);

        $this->assertTrue($result['optimized']);
        $this->assertTrue($result['resized']);
        $this->assertSame(1920, $result['width']);
        $this->assertSame(960, $result['height']);

        $reloaded = imagecreatefrompng($path);
        $pixel    = imagecolorat($reloaded, 5, 5);
        $alpha    = ($pixel >> 24) & 0x7F;
        imagedestroy($reloaded);
        $this->assertSame(127, $alpha);
    }

    public function testOptimizeSkipsGifImages(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('Extensión GD no disponible.');
        }

        $path = $this->workDir . '/sample.gif';
        $img  = imagecreate(100, 100);
        imagecolorallocate($img, 255, 0, 0);
        imagegif($img, $path);
        imagedestroy($img);

        $beforeBytes = file_get_contents($path);
        $result      = $this->optimizer->optimize($path);

        $this->assertFalse($result['optimized']);
        $this->assertSame($beforeBytes, file_get_contents($path));
    }
}
