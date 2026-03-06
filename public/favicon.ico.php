<?php
// 设置正确的 Content-Type
header('Content-Type: image/svg+xml');
header('Cache-Control: public, max-age=31536000'); // 缓存一年

// 输出 SVG favicon
echo '<?xml version="1.0" encoding="UTF-8"?>';
?>
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">
  <!-- 背景圆形 -->
  <circle cx="50" cy="50" r="48" fill="#1e3a8a"/>
  
  <!-- 月亮 -->
  <path d="M 30 50 A 20 20 0 0 1 50 30 A 20 20 0 0 0 30 50 Z" fill="#fbbf24" opacity="0.9"/>
  
  <!-- 星星 -->
  <path d="M 70 35 L 72 42 L 79 42 L 73 47 L 75 54 L 70 50 L 65 54 L 67 47 L 61 42 L 68 42 Z" fill="#ffffff"/>
  
  <!-- 文字 "星" 的简化表示 -->
  <text x="50" y="75" font-family="Arial, sans-serif" font-size="20" fill="#fbbf24" text-anchor="middle" font-weight="bold">星</text>
</svg>
