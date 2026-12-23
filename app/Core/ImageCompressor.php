<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Kompresor & validator unggahan gambar otomatis berbasis GD PHP murni.
 * Memenuhi Tahap 2.3 Flowchart SIBUMDES: kompresi foto produk otomatis & aman.
 */
final class ImageCompressor
{
    /**
     * Validasi dan kompres foto unggahan ke direktori publik yang ditentukan.
     *
     * @param array<string, mixed> $file Array dari $_FILES['...']
     * @return array{sukses: bool, path?: string, pesan?: string}
     */
    public static function uploadAndCompress(array $file, string $subFolder = 'produk', int $maxWidth = 1100, int $quality = 80): array
    {
        if (!isset($file['error']) || (int) $file['error'] === UPLOAD_ERR_NO_FILE) {
            return ['sukses' => true, 'path' => null];
        }

        if ((int) $file['error'] !== UPLOAD_ERR_OK) {
            return ['sukses' => false, 'pesan' => 'Gagal mengunggah berkas foto. Pastikan ukuran foto tidak melebihi batas server.'];
        }

        $maxBytes = Env::getInt('MAX_UPLOAD_MB', 5) * 1024 * 1024;
        if ((int) ($file['size'] ?? 0) > $maxBytes) {
            return ['sukses' => false, 'pesan' => 'Ukuran foto terlalu besar. Maksimal ' . Env::getInt('MAX_UPLOAD_MB', 5) . ' MB.'];
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            return ['sukses' => false, 'pesan' => 'Berkas unggahan tidak valid.'];
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmpPath);
        $allowedMimes = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];

        if (!isset($allowedMimes[$mime])) {
            return ['sukses' => false, 'pesan' => 'Format foto harus berupa JPG, PNG, atau WEBP.'];
        }

        $targetDir = dirname(__DIR__, 2) . '/public/uploads/' . trim($subFolder, '/');
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0775, true);
        }

        $baseName = $subFolder . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(5));

        // Kompresi otomatis menggunakan ekstensi GD PHP bila tersedia
        if (extension_loaded('gd')) {
            $srcImage = match ($mime) {
                'image/jpeg' => @imagecreatefromjpeg($tmpPath),
                'image/png'  => @imagecreatefrompng($tmpPath),
                'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmpPath) : false,
                default      => false,
            };

            if ($srcImage !== false) {
                $origW = imagesx($srcImage);
                $origH = imagesy($srcImage);

                $newW = $origW;
                $newH = $origH;
                if ($origW > $maxWidth && $origW > 0) {
                    $ratio = $maxWidth / $origW;
                    $newW = $maxWidth;
                    $newH = max(1, (int) round($origH * $ratio));
                }

                $canvas = imagecreatetruecolor($newW, $newH);
                if ($canvas !== false) {
                    // Isi latar putih bersih jika PNG transparan dikonversi ke JPEG terkompresi
                    $white = imagecolorallocate($canvas, 255, 255, 255);
                    if ($white !== false) {
                        imagefilledrectangle($canvas, 0, 0, $newW, $newH, $white);
                    }
                    imagecopyresampled($canvas, $srcImage, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

                    $fileName = $baseName . '.jpg';
                    $destPath = $targetDir . '/' . $fileName;
                    $saved = imagejpeg($canvas, $destPath, $quality);

                    imagedestroy($canvas);
                    imagedestroy($srcImage);

                    if ($saved) {
                        return [
                            'sukses' => true,
                            'path'   => 'uploads/' . trim($subFolder, '/') . '/' . $fileName,
                        ];
                    }
                } else {
                    imagedestroy($srcImage);
                }
            }
        }

        // Fallback aman jika ekstensi GD belum diaktifkan di server lokal
        $ext = $allowedMimes[$mime];
        $fileName = $baseName . '.' . $ext;
        $destPath = $targetDir . '/' . $fileName;

        if (!move_uploaded_file($tmpPath, $destPath)) {
            return ['sukses' => false, 'pesan' => 'Gagal menyimpan berkas foto ke direktori unggahan.'];
        }

        return [
            'sukses' => true,
            'path'   => 'uploads/' . trim($subFolder, '/') . '/' . $fileName,
        ];
    }
}
