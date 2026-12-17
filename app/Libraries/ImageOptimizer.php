<?php

namespace App\Libraries;

class ImageOptimizer
{
    public const DEFAULT_MAX_DIMENSION = 1920;
    public const DEFAULT_QUALITY       = 80;

    // ---------------------------------------------------------------------
    // Optimizar una imagen en disco (redimensionado proporcional + compresión)
    // ---------------------------------------------------------------------
    public function optimize(
        string $filePath,
        int $maxDimension = self::DEFAULT_MAX_DIMENSION,
        int $quality = self::DEFAULT_QUALITY
    ): array {
        $result = [
            'optimized'     => false,
            'resized'       => false,
            'original_size' => is_file($filePath) ? (int) filesize($filePath) : 0,
            'final_size'    => is_file($filePath) ? (int) filesize($filePath) : 0,
            'width'         => null,
            'height'        => null,
        ];

        if (! is_file($filePath) || ! extension_loaded('gd')) {
            return $result;
        }

        $info = @getimagesize($filePath);
        if (! is_array($info) || empty($info[0]) || empty($info[1])) {
            return $result;
        }

        $mime = (string) ($info['mime'] ?? '');
        $result['width']  = (int) $info[0];
        $result['height'] = (int) $info[1];

        // No tocar GIFs para preservar posibles animaciones
        if ($mime === 'image/gif') {
            return $result;
        }

        $source = $this->createImageResource($filePath, $mime);
        if (! $source) {
            return $result;
        }

        $target = null;

        try {
            // Corregir orientación EXIF en fotos tomadas desde móvil (JPEG)
            $rotated = false;
            if ($mime === 'image/jpeg') {
                [$source, $rotated] = $this->autoOrientJpeg($source, $filePath);
            }

            $srcWidth  = imagesx($source);
            $srcHeight = imagesy($source);

            $safeMax = max(1, $maxDimension);
            [$dstWidth, $dstHeight, $resized] = $this->calculateDimensions($srcWidth, $srcHeight, $safeMax);

            if ($resized) {
                $target = imagecreatetruecolor($dstWidth, $dstHeight);
                if (! $target) {
                    return $result;
                }

                if ($mime === 'image/png' || $mime === 'image/webp') {
                    imagealphablending($target, false);
                    imagesavealpha($target, true);
                    $transparent = imagecolorallocatealpha($target, 0, 0, 0, 127);
                    imagefilledrectangle($target, 0, 0, $dstWidth, $dstHeight, $transparent);
                }

                imagecopyresampled(
                    $target,
                    $source,
                    0,
                    0,
                    0,
                    0,
                    $dstWidth,
                    $dstHeight,
                    $srcWidth,
                    $srcHeight
                );
            } else {
                $target = $source;
                if ($mime === 'image/png' || $mime === 'image/webp') {
                    imagealphablending($target, false);
                    imagesavealpha($target, true);
                }
            }

            $tempPath = $filePath . '.opt-' . bin2hex(random_bytes(4));
            $written  = $this->writeImageResource($target, $tempPath, $mime, max(10, min(100, $quality)));

            if (! $written || ! is_file($tempPath)) {
                @unlink($tempPath);
                return $result;
            }

            $newSize = (int) filesize($tempPath);

            // Si no se redimensionó ni rotó y la re-codificación pesa más (ej. PNG ya optimizado), conservar original
            if (! $resized && ! $rotated && $newSize >= $result['original_size']) {
                @unlink($tempPath);
                return $result;
            }

            if (! @rename($tempPath, $filePath)) {
                @copy($tempPath, $filePath);
                @unlink($tempPath);
            }

            $result['optimized']  = true;
            $result['resized']    = $resized;
            $result['final_size'] = (int) filesize($filePath);
            $result['width']      = $dstWidth;
            $result['height']     = $dstHeight;

            return $result;
        } catch (\Throwable $e) {
            return $result;
        } finally {
            if ($target && $target !== $source) {
                imagedestroy($target);
            }
            imagedestroy($source);
        }
    }

    // ---------------------------------------------------------------------
    // Calcular nuevas dimensiones respetando proporción sin ampliar nunca
    // ---------------------------------------------------------------------
    public function calculateDimensions(int $width, int $height, int $maxDimension): array
    {
        if ($width <= $maxDimension && $height <= $maxDimension) {
            return [$width, $height, false];
        }

        if ($width >= $height) {
            $newWidth  = $maxDimension;
            $newHeight = max(1, (int) round(($height * $maxDimension) / $width));
        } else {
            $newHeight = $maxDimension;
            $newWidth  = max(1, (int) round(($width * $maxDimension) / $height));
        }

        return [$newWidth, $newHeight, true];
    }

    // ---------------------------------------------------------------------
    // Abrir recurso GD según MIME real
    // ---------------------------------------------------------------------
    private function createImageResource(string $filePath, string $mime)
    {
        return match ($mime) {
            'image/jpeg', 'image/jpg' => @imagecreatefromjpeg($filePath),
            'image/png'               => @imagecreatefrompng($filePath),
            'image/webp'              => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($filePath) : false,
            default                   => false,
        };
    }

    // ---------------------------------------------------------------------
    // Guardar recurso GD comprimido según MIME
    // ---------------------------------------------------------------------
    private function writeImageResource($resource, string $destPath, string $mime, int $quality): bool
    {
        if ($mime === 'image/jpeg' || $mime === 'image/jpg') {
            imageinterlace($resource, true);
            return @imagejpeg($resource, $destPath, $quality);
        }

        if ($mime === 'image/webp' && function_exists('imagewebp')) {
            return @imagewebp($resource, $destPath, $quality);
        }

        if ($mime === 'image/png') {
            return @imagepng($resource, $destPath, 7);
        }

        return false;
    }

    // ---------------------------------------------------------------------
    // Corregir rotación EXIF en fotos JPEG de móviles
    // ---------------------------------------------------------------------
    private function autoOrientJpeg($image, string $filePath): array
    {
        if (! function_exists('exif_read_data')) {
            return [$image, false];
        }

        $exif = @exif_read_data($filePath);
        if (! is_array($exif) || empty($exif['Orientation'])) {
            return [$image, false];
        }

        $angle = match ((int) $exif['Orientation']) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle === 0) {
            return [$image, false];
        }

        $rotated = @imagerotate($image, $angle, 0);
        if (! $rotated) {
            return [$image, false];
        }

        imagedestroy($image);
        return [$rotated, true];
    }
}
