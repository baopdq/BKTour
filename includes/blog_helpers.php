<?php
/**
 * Hàm dùng cho trang tin / chi tiết bài viết.
 */

if (!function_exists('blog_excerpt_text')) {
    function blog_excerpt_text(?string $html, int $maxLen = 200): string
    {
        $plain = trim(strip_tags((string) $html));
        if ($plain === '') {
            return '';
        }
        if (function_exists('mb_strlen') && function_exists('mb_substr')) {
            if (mb_strlen($plain, 'UTF-8') > $maxLen) {
                return mb_substr($plain, 0, $maxLen, 'UTF-8') . '…';
            }
            return $plain;
        }
        if (strlen($plain) > $maxLen) {
            return substr($plain, 0, $maxLen) . '…';
        }
        return $plain;
    }
}

if (!function_exists('blog_post_thumb_src')) {
    /**
     * URL ảnh đại diện: tránh link profile Unsplash / URL không phải ảnh (gây vỡ layout).
     */
    function blog_post_thumb_src(?string $url, string $fallbackRelative = 'images/blog_1.jpg'): string
    {
        $base = rtrim(SITE_URL, '/');
        $u = trim((string) $url);
        if ($u === '') {
            return $base . '/' . ltrim($fallbackRelative, '/');
        }
        if (preg_match('#^https?://#i', $u)) {
            if (preg_match('#unsplash\.com/@#i', $u)) {
                return $base . '/' . ltrim($fallbackRelative, '/');
            }
            $looksLikeImage = (bool) preg_match('#\.(jpe?g|png|gif|webp|avif)(\?|#|$)#i', $u)
                || preg_match('#images\.unsplash\.com/photo#i', $u)
                || preg_match('#unsplash\.com/photos/#i', $u);
            if (!$looksLikeImage) {
                return $base . '/' . ltrim($fallbackRelative, '/');
            }
            return $u;
        }
        return $base . '/' . ltrim($u, '/');
    }
}
