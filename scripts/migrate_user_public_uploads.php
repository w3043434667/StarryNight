<?php
/**
 * 迁移“前端可访问资源”到按账号隔离目录
 *
 * - 头像：public/uploads/avatars/* -> public/uploads/users/{userId}/avatars/*
 * - 反馈附件：uploads/feedback/... 或 public/uploads/feedback/... -> public/uploads/users/{userId}/feedback/YYYY/MM/DD/*
 *
 * 默认 dry-run（只输出不写入/不移动）。
 *
 * 用法：
 *   php scripts/migrate_user_public_uploads.php            # dry-run
 *   php scripts/migrate_user_public_uploads.php --apply    # 实际执行
 */

require_once __DIR__ . '/../vendor/autoload.php';

use app\services\Database;
use app\services\UserAssetStorage;

$apply = in_array('--apply', $argv, true);

function println(string $s): void { echo $s . PHP_EOL; }

function normPath(string $p): string
{
    return str_replace('\\', '/', $p);
}

function joinPath(string ...$parts): string
{
    $p = implode('/', array_map(fn($x) => trim(normPath($x), '/'), $parts));
    return $p;
}

function safeMove(string $from, string $to, bool $apply): bool
{
    $from = normPath($from);
    $to = normPath($to);

    $toDir = dirname($to);
    if (!is_dir($toDir) && $apply) {
        @mkdir($toDir, 0755, true);
    }

    if (!$apply) {
        println("[dry-run] MOVE {$from} -> {$to}");
        return true;
    }

    // rename 跨盘可能失败
    if (@rename($from, $to)) return true;
    if (@copy($from, $to)) {
        @unlink($from);
        return true;
    }
    return false;
}

function startsWith(string $haystack, string $needle): bool
{
    if ($needle === '') return true;
    return strncmp($haystack, $needle, strlen($needle)) === 0;
}

println($apply ? "== 执行迁移（apply） ==" : "== 预览迁移（dry-run） ==");

$pdo = Database::pdo();
$prefix = Database::prefix();

// ------------------------------------------------------------
// 1) 迁移头像
// ------------------------------------------------------------
$publicRoot = UserAssetStorage::publicRoot();
$legacyAvatarDir = $publicRoot . '/uploads/avatars';

println("\n[1/2] 迁移头像目录: {$legacyAvatarDir}");
if (is_dir($legacyAvatarDir)) {
    $files = array_diff(scandir($legacyAvatarDir) ?: [], ['.', '..']);
    foreach ($files as $f) {
        $abs = $legacyAvatarDir . '/' . $f;
        if (!is_file($abs)) continue;

        // 兼容旧命名 avatar_{userId}_timestamp.ext
        if (!preg_match('/^avatar_(\d+)_/i', $f, $m)) {
            println("  - 跳过（无法解析用户ID）: {$f}");
            continue;
        }
        $userId = (int)$m[1];

        // 新位置（不分日期）
        $dirInfo = UserAssetStorage::userDir($userId, 'avatars', false);
        $destDir = normPath($dirInfo['dir']);
        $destAbs = $destDir . '/' . $f;

        $ok = safeMove($abs, $destAbs, $apply);
        println("  - {$f} -> /uploads/users/{$userId}/avatars/{$f}" . ($ok ? "" : "  [FAILED]"));

        // 更新 user_profiles.avatar（如果正好等于旧URL）
        $oldUrl = '/uploads/avatars/' . $f;
        $newUrl = '/uploads/users/' . $userId . '/avatars/' . $f;
        if ($apply) {
            $stmt = $pdo->prepare("UPDATE `{$prefix}user_profiles` SET avatar = :new WHERE user_id = :uid AND avatar = :old");
            $stmt->execute([':new' => $newUrl, ':uid' => $userId, ':old' => $oldUrl]);
        } else {
            println("    [dry-run] UPDATE {$prefix}user_profiles.avatar {$oldUrl} -> {$newUrl} (user_id={$userId})");
        }
    }
} else {
    println("  - 旧头像目录不存在，跳过。");
}

// ------------------------------------------------------------
// 2) 迁移反馈附件（以 DB 为准更新 JSON URL）
// ------------------------------------------------------------
println("\n[2/2] 迁移反馈附件（基于 {$prefix}user_feedback.attachments）");

$legacyRoots = [
    // 历史代码在项目根目录下写入 uploads/feedback/...
    realpath(__DIR__ . '/../uploads') ? normPath(realpath(__DIR__ . '/../uploads')) : normPath(__DIR__ . '/../uploads'),
    // 有些环境可能写在 public/uploads/feedback/...
    $publicRoot . '/uploads',
];

$stmt = $pdo->prepare("SELECT id, user_id, attachments FROM `{$prefix}user_feedback` WHERE attachments IS NOT NULL AND attachments <> ''");
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

foreach ($rows as $row) {
    $fid = (int)$row['id'];
    $userId = (int)($row['user_id'] ?? 0);
    if ($userId <= 0) continue;

    $attachments = json_decode((string)$row['attachments'], true);
    if (!is_array($attachments) || empty($attachments)) continue;

    $changed = false;
    foreach ($attachments as $i => $att) {
        $url = (string)($att['url'] ?? '');
        if ($url === '') continue;

        // 只处理旧前缀
        $urlNorm = $url;
        if (startsWith($urlNorm, 'http://') || startsWith($urlNorm, 'https://')) {
            // 如果是绝对 URL，先跳过（后续如需可扩展解析域名）
            continue;
        }

        $urlNorm = '/' . ltrim($urlNorm, '/');
        if (!startsWith($urlNorm, '/uploads/feedback/')) continue;

        // 旧相对路径：uploads/feedback/YYYY/MM/DD/xxx.ext
        $rel = ltrim($urlNorm, '/'); // uploads/feedback/...

        // 在多个 legacy root 下找文件
        $foundAbs = null;
        foreach ($legacyRoots as $root) {
            $candidate = normPath($root) . '/' . $rel;
            if (is_file($candidate)) {
                $foundAbs = $candidate;
                break;
            }
        }
        if (!$foundAbs) {
            println("  - 反馈#{$fid} 附件找不到文件：{$urlNorm}");
            continue;
        }

        $origName = (string)($att['name'] ?? basename($foundAbs));
        $saved = UserAssetStorage::saveLocalTempFile($userId, 'feedback', $foundAbs, $origName, true, 'fb');
        $newUrl = $saved['url'];

        // 注意：saveLocalTempFile 已经 move/copy+unlink 了文件，因此这里只需更新 json
        $attachments[$i]['url'] = $newUrl;
        $changed = true;

        println("  - 反馈#{$fid} 附件 {$urlNorm} -> {$newUrl}");
    }

    if ($changed) {
        $newJson = json_encode($attachments, JSON_UNESCAPED_UNICODE);
        if ($apply) {
            $u = $pdo->prepare("UPDATE `{$prefix}user_feedback` SET attachments = :a WHERE id = :id");
            $u->execute([':a' => $newJson, ':id' => $fid]);
        } else {
            println("    [dry-run] UPDATE {$prefix}user_feedback.attachments (id={$fid})");
        }
    }
}

println("\n完成。");

