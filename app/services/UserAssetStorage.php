<?php

namespace app\services;

/**
 * 用户前端资源存储（按账号隔离）
 *
 * 统一把“前端可直接访问”的用户资源存放在 public/uploads/users/{userId}/... 下，
 * 并返回可用于前端展示的 URL（以 /uploads/... 开头）。
 */
class UserAssetStorage
{
    /**
     * 获取 public 目录绝对路径
     */
    public static function publicRoot(): string
    {
        $root = realpath(__DIR__ . '/../../public');
        if (!$root) {
            // 在极端情况下 realpath 失败，退化为相对路径
            $root = __DIR__ . '/../../public';
        }
        return rtrim(str_replace('\\', '/', $root), '/');
    }

    /**
     * 生成用户资源目录（绝对路径）与 URL 前缀
     *
     * @return array{dir:string,urlPrefix:string}
     */
    public static function userDir(int $userId, string $category, bool $datePartition = true): array
    {
        $safeCategory = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $category) ?: 'misc';

        $parts = ['uploads', 'users', (string)$userId, $safeCategory];
        if ($datePartition) {
            $parts[] = date('Y');
            $parts[] = date('m');
            $parts[] = date('d');
        }

        $relDir = implode('/', $parts);
        $absDir = self::publicRoot() . '/' . $relDir;
        $urlPrefix = '/' . $relDir;

        return ['dir' => $absDir, 'urlPrefix' => $urlPrefix];
    }

    /**
     * 保存上传文件到用户资源目录（move_uploaded_file）
     *
     * @return array{absPath:string,url:string,filename:string}
     */
    public static function saveUploadedFile(int $userId, string $category, array $file, bool $datePartition = true, ?string $filenamePrefix = null): array
    {
        $dirInfo = self::userDir($userId, $category, $datePartition);
        $absDir = $dirInfo['dir'];
        $urlPrefix = $dirInfo['urlPrefix'];

        if (!is_dir($absDir) && !mkdir($absDir, 0755, true)) {
            throw new \RuntimeException('创建上传目录失败');
        }

        $origName = (string)($file['name'] ?? 'file');
        $safeOrig = self::sanitizeFilename($origName);
        $ext = pathinfo($safeOrig, PATHINFO_EXTENSION);
        $base = pathinfo($safeOrig, PATHINFO_FILENAME);

        $prefix = $filenamePrefix ? preg_replace('/[^a-zA-Z0-9_\-]/', '_', $filenamePrefix) : '';
        $uniq = time() . '_' . substr(bin2hex(random_bytes(6)), 0, 12);
        $name = ($prefix !== '' ? $prefix . '_' : '') . $base . '_' . $uniq . ($ext ? ('.' . $ext) : '');

        $absPath = rtrim(str_replace('\\', '/', $absDir), '/') . '/' . $name;
        if (!move_uploaded_file($file['tmp_name'], $absPath)) {
            throw new \RuntimeException('文件上传失败');
        }

        return [
            'absPath' => $absPath,
            'url' => $urlPrefix . '/' . $name,
            'filename' => $name,
        ];
    }

    /**
     * 保存临时文件到用户资源目录（rename/复制）
     *
     * @return array{absPath:string,url:string,filename:string}
     */
    public static function saveLocalTempFile(int $userId, string $category, string $tmpPath, string $originalName, bool $datePartition = true, ?string $filenamePrefix = null): array
    {
        $dirInfo = self::userDir($userId, $category, $datePartition);
        $absDir = $dirInfo['dir'];
        $urlPrefix = $dirInfo['urlPrefix'];

        if (!is_dir($absDir) && !mkdir($absDir, 0755, true)) {
            throw new \RuntimeException('创建上传目录失败');
        }

        $safeOrig = self::sanitizeFilename($originalName);
        $ext = pathinfo($safeOrig, PATHINFO_EXTENSION);
        $base = pathinfo($safeOrig, PATHINFO_FILENAME);

        $prefix = $filenamePrefix ? preg_replace('/[^a-zA-Z0-9_\-]/', '_', $filenamePrefix) : '';
        $uniq = time() . '_' . substr(bin2hex(random_bytes(6)), 0, 12);
        $name = ($prefix !== '' ? $prefix . '_' : '') . $base . '_' . $uniq . ($ext ? ('.' . $ext) : '');

        $absPath = rtrim(str_replace('\\', '/', $absDir), '/') . '/' . $name;

        // Windows 下 rename 也可用；跨分区失败则退化为 copy+unlink
        if (!@rename($tmpPath, $absPath)) {
            if (!@copy($tmpPath, $absPath)) {
                throw new \RuntimeException('移动文件失败');
            }
            @unlink($tmpPath);
        }

        return [
            'absPath' => $absPath,
            'url' => $urlPrefix . '/' . $name,
            'filename' => $name,
        ];
    }

    /**
     * 清洗文件名，避免路径穿越与特殊字符
     */
    public static function sanitizeFilename(string $name): string
    {
        $name = str_replace('\\', '/', $name);
        $name = basename($name);
        $name = preg_replace('/[^\p{L}\p{N}\.\-_]+/u', '_', $name);
        $name = trim($name, '._-');
        return $name !== '' ? $name : 'file';
    }
}

