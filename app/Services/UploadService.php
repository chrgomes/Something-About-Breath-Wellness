<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use RuntimeException;

/**
 * Secure image uploads.
 *  - Checks the upload error, size limit, real MIME type (finfo) and image dimensions.
 *  - Re-encodes every image with GD: strips metadata (incl. GPS) and anything hidden in the file.
 *  - Stores under a random name in uploads/YYYY/MM/ — the original filename is never used on disk.
 *  - Creates an 800px-wide thumbnail for responsive srcset.
 *  - uploads/.htaccess blocks script execution in that folder.
 */
final class UploadService
{
    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    private const MAX_DIMENSION = 2400;
    private const THUMB_WIDTH = 800;

    public function storeImage(array $file, ?string $altText, ?int $userId): int
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException(match ($file['error'] ?? 0) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The file is too large.',
                UPLOAD_ERR_PARTIAL => 'The upload was interrupted. Please try again.',
                UPLOAD_ERR_NO_FILE => 'Choose a file to upload.',
                default => 'The upload failed. Please try again.',
            });
        }
        if (!is_uploaded_file($file['tmp_name']) && PHP_SAPI !== 'cli') {
            throw new RuntimeException('Invalid upload.');
        }
        $maxBytes = (int) Config::get('security.upload_max_mb', 8) * 1024 * 1024;
        if ((int) $file['size'] > $maxBytes || filesize($file['tmp_name']) > $maxBytes) {
            throw new RuntimeException('Images must be ' . Config::get('security.upload_max_mb', 8) . ' MB or smaller.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset(self::TYPES[$mime])) {
            throw new RuntimeException('Only JPG, PNG, WebP or GIF images can be uploaded.');
        }
        $info = @getimagesize($file['tmp_name']);
        if ($info === false || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > 40_000_000) {
            throw new RuntimeException('That file is not a valid image (or it is too large in pixels).');
        }

        $src = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($file['tmp_name']),
            'image/png' => @imagecreatefrompng($file['tmp_name']),
            'image/webp' => @imagecreatefromwebp($file['tmp_name']),
            'image/gif' => @imagecreatefromgif($file['tmp_name']),
        };
        if (!$src) {
            throw new RuntimeException('The image could not be processed.');
        }
        if ($mime === 'image/jpeg') {
            $src = $this->autoRotate($src, $file['tmp_name']);
        }

        $ext = self::TYPES[$mime] === 'gif' ? 'png' : self::TYPES[$mime]; // GIFs are flattened to PNG
        $outMime = $ext === 'jpg' ? 'image/jpeg' : 'image/' . $ext;
        $sub = date('Y/m');
        $dir = Config::publicPath('uploads/' . $sub);
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException('Upload folder is not writable.');
        }
        $name = bin2hex(random_bytes(10));

        $main = $this->resize($src, self::MAX_DIMENSION);
        $mainFile = "$sub/$name.$ext";
        $this->save($main, Config::publicPath('uploads/' . $mainFile), $ext);
        $w = imagesx($main);
        $h = imagesy($main);

        $thumbFile = null;
        if ($w > self::THUMB_WIDTH) {
            $thumb = $this->resize($src, self::THUMB_WIDTH, true);
            $thumbFile = "$sub/{$name}-800.$ext";
            $this->save($thumb, Config::publicPath('uploads/' . $thumbFile), $ext);
            imagedestroy($thumb);
        }
        if ($main !== $src) {
            imagedestroy($main);
        }
        imagedestroy($src);

        return Database::insert('media', [
            'filename' => $mainFile,
            'thumb_filename' => $thumbFile,
            'original_name' => mb_substr(basename((string) $file['name']), 0, 190),
            'mime_type' => $outMime,
            'size_bytes' => (int) filesize(Config::publicPath('uploads/' . $mainFile)),
            'width' => $w,
            'height' => $h,
            'alt_text' => $altText !== null ? mb_substr(trim($altText), 0, 255) : null,
            'uploaded_by' => $userId,
        ]);
    }

    public function delete(int $id): void
    {
        $m = Database::fetch('SELECT * FROM media WHERE id = ?', [$id]);
        if (!$m) {
            return;
        }
        foreach ([$m['filename'], $m['thumb_filename']] as $f) {
            if ($f && preg_match('#^\d{4}/\d{2}/[a-f0-9]{20}(-800)?\.(jpg|png|webp)$#', $f)) {
                @unlink(Config::publicPath('uploads/' . $f));
            }
        }
        Database::delete('media', ['id' => $id]);
    }

    private function resize(\GdImage $src, int $max, bool $widthOnly = false): \GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);
        $scale = $widthOnly ? $max / $w : min($max / $w, $max / $h);
        if ($scale >= 1) {
            return $src;
        }
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        return $dst;
    }

    private function save(\GdImage $img, string $path, string $ext): void
    {
        $ok = match ($ext) {
            'jpg' => imagejpeg($img, $path, 82),
            'png' => imagepng($img, $path, 7),
            'webp' => imagewebp($img, $path, 80),
        };
        if (!$ok) {
            throw new RuntimeException('Could not save the image.');
        }
        @chmod($path, 0644);
    }

    private function autoRotate(\GdImage $img, string $path): \GdImage
    {
        if (!function_exists('exif_read_data')) {
            return $img;
        }
        $exif = @exif_read_data($path);
        $angle = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180, 6 => -90, 8 => 90, default => 0,
        };
        return $angle ? (imagerotate($img, $angle, 0) ?: $img) : $img;
    }
}
