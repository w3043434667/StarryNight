<?php
/**
 * 防止 /admin/ 因为是物理目录（public/admin）+ 禁止目录列表（Options -Indexes）而直接返回 403。
 *
 * 说明：
 * - 管理后台实际入口是 public/index.php 走路由（/admin/...）
 * - 这里做一个兜底的 front-controller shim，让 /admin/ 至少能进入应用路由
 * - 不影响 CLI：仍可通过 `php public/admin/cli/*.php` 执行
 */

// 保留原始 URI（通常就是 /admin/ 或 /admin）
// 直接交给主入口，由 Router 解析 REQUEST_URI
require __DIR__ . '/../index.php';

