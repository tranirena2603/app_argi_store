<?php

declare(strict_types=1);

namespace App\Helpers;

use RuntimeException;

/**
 * Xu ly tai file anh an toan (kiem tra MIME thuc te, duoi file, dung luong)
 */
class Upload
{
    private const ALLOWED_MIME_MAP = [
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png' => ['png'],
        'image/webp' => ['webp'],
    ];

    public static function uploadImage(array $file, string $subDir = 'products'): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Tải tệp lên thất bại. Vui lòng thử lại.');
        }

        $maxMb = (int) env_val('UPLOAD_MAX_SIZE_MB', 5);
        $maxBytes = $maxMb * 1024 * 1024;
        if (($file['size'] ?? 0) <= 0 || ($file['size'] ?? 0) > $maxBytes) {
            throw new RuntimeException("Kích thước ảnh vượt quá giới hạn {$maxMb}MB.");
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            throw new RuntimeException('Tệp tải lên không hợp lệ.');
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo !== false ? (string) finfo_file($finfo, $tmpPath) : '';
        if ($finfo !== false) {
            finfo_close($finfo);
        }

        if (!array_key_exists($mime, self::ALLOWED_MIME_MAP)) {
            throw new RuntimeException('Định dạng ảnh không được hỗ trợ (chỉ nhận JPG, PNG, WEBP).');
        }

        $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($ext, self::ALLOWED_MIME_MAP[$mime], true)) {
            throw new RuntimeException('Phần mở rộng tệp không khớp với định dạng ảnh thực tế.');
        }

        $subDir = trim($subDir, '/\\');
        $targetDir = UPLOAD_PATH . DIRECTORY_SEPARATOR . $subDir;
        if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
            throw new RuntimeException('Không thể tạo thư mục lưu ảnh.');
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $ext;
        $destination = $targetDir . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($tmpPath, $destination)) {
            throw new RuntimeException('Không thể lưu tệp ảnh lên máy chủ.');
        }

        return 'uploads/' . $subDir . '/' . $filename;
    }

    public static function deleteFile(?string $relativePath): void
    {
        if ($relativePath === null || trim($relativePath) === '') {
            return;
        }
        $normalized = ltrim(str_replace(['..', '\\'], ['', '/'], $relativePath), '/');
        if (strpos($normalized, 'uploads/') !== 0) {
            return;
        }
        $fullPath = PUBLIC_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}
