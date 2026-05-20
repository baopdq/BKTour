<?php
// =============================================
// CẤU HÌNH HỆ THỐNG - Website Du Lịch Tây Nam Bộ
// =============================================
if (PHP_SAPI !== 'cli' && !headers_sent() && !defined('NO_HTML_CONTENT_TYPE')) {
    header('Content-Type: text/html; charset=UTF-8');
}
ini_set('default_charset', 'UTF-8');
if (function_exists('mb_internal_encoding')) {
    mb_internal_encoding('UTF-8');
}
if (function_exists('mb_http_output')) {
    mb_http_output('UTF-8');
}

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'tour_du_lich');
define('SITE_NAME', 'Du Lịch Tây Nam Bộ');
define('SITE_URL', 'http://localhost/DuLichTayNamBo');
define('UPLOAD_DIR', __DIR__ . '/../images/tours/');
define('UPLOAD_TOUR_RELATIVE_DIR', 'images/tours/');

/** Định danh file public (đồng bộ slug tiếng Việt) — dùng cho redirect/link PHP */
define('PUBLIC_DANH_SACH_TOUR', '/danh-sach-tour.php');
define('PUBLIC_CHI_TIET_TOUR', '/chi-tiet-tour.php');
define('PUBLIC_HO_SO', '/ho-so.php');
define('PUBLIC_DOI_MK', '/doi-mat-khau.php');
define('PUBLIC_XU_LY_DAT', '/xu-ly-dat-tour.php');
define('PUBLIC_XAC_NHAN_DAT', '/xac-nhan-dat-tour.php');
define('PUBLIC_CHI_TIET_DON_DAT', '/chi-tiet-don-dat.php');

// Kết nối CSDL (UTF-8 đầy đủ — tránh chữ Việt lỗi trên một số bản XAMPP/MySQL)
function getConnection() {
    $conn = mysqli_init();
    if ($conn === false) {
        die('Không khởi tạo được MySQLi');
    }
    // Thiết lập ngay khi mở phiên (ổn định hơn chỉ gọi set_charset sau khi connect)
    $conn->options(MYSQLI_INIT_COMMAND, "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
    if (!$conn->real_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME)) {
        die('Kết nối thất bại: ' . $conn->connect_error);
    }
    if (!$conn->set_charset('utf8mb4')) {
        $conn->set_charset('utf8');
    }
    // Đảm bảo session ký tự (một số máy chưa áp dụng INIT_COMMAND)
    @$conn->query("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
    require_once __DIR__ . '/transport_schema.php';
    transport_partner_schema_ensure($conn);
    require_once __DIR__ . '/user_roles_schema.php';
    user_roles_schema_ensure($conn);
    require_once __DIR__ . '/tour_business_schema.php';
    tour_business_schema_ensure($conn);
    return $conn;
}

// Khởi động session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Hàm tiện ích
function redirect($url) {
    if (!preg_match('#^https?://#i', $url)) {
        $url = SITE_URL . '/' . ltrim($url, '/');
    }
    header("Location: $url");
    exit();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/** Vai trò hợp lệ trong DB / session */
function valid_user_roles(): array
{
    return ['admin', 'customer', 'nha_xe', 'doi_tac', 'dieu_phoi'];
}

function current_user_role(): string
{
    if (!isLoggedIn()) {
        return 'guest';
    }
    $r = (string) ($_SESSION['role'] ?? 'customer');
    return in_array($r, valid_user_roles(), true) ? $r : 'customer';
}

function linked_nha_xe_id(): int
{
    return (int) ($_SESSION['linked_nha_xe_id'] ?? 0);
}

/** ID bản ghi doi_tac_diem_den gắn với tài khoản đối tác */
function linked_doi_tac_diem_id(): int
{
    return (int) ($_SESSION['linked_doi_tac_id'] ?? 0);
}

function is_customer_portal_user(): bool
{
    return isLoggedIn() && current_user_role() === 'customer';
}

function is_nha_xe_portal_user(): bool
{
    return isLoggedIn() && current_user_role() === 'nha_xe';
}

function is_doi_tac_portal_user(): bool
{
    return isLoggedIn() && current_user_role() === 'doi_tac';
}

/**
 * Trang chủ “khu quản lý” theo vai trò (sau đăng nhập hoặc khi không khớp portal).
 */
function redirect_to_role_home(): void
{
    if (!isLoggedIn()) {
        redirect('dang-nhap.php');
    }
    switch (current_user_role()) {
        case 'admin':
            redirect('admin/');
            return;
        case 'nha_xe':
            redirect('portal/nha-xe/');
            return;
        case 'doi_tac':
            redirect('portal/doi-tac/');
            return;
        case 'dieu_phoi':
            redirect('portal/dieu-phoi/');
            return;
        default:
            redirect('portal/khach/');
    }
}

/**
 * URL tuyệt đối tới bảng điều khiển theo vai trò (menu website).
 */
function account_dashboard_href(): ?string
{
    if (!isLoggedIn()) {
        return null;
    }
    if (isAdmin()) {
        return SITE_URL . '/admin/';
    }
    if (is_nha_xe_portal_user()) {
        return SITE_URL . '/portal/nha-xe/';
    }
    if (is_doi_tac_portal_user()) {
        return SITE_URL . '/portal/doi-tac/';
    }
    if (isLoggedIn() && current_user_role() === 'dieu_phoi') {
        return SITE_URL . '/portal/dieu-phoi/';
    }
    if (is_customer_portal_user()) {
        return SITE_URL . '/portal/khach/';
    }
    return null;
}

function account_dashboard_label(): string
{
    if (isAdmin()) {
        return 'Quản trị';
    }
    if (is_nha_xe_portal_user()) {
        return 'Khu nhà xe';
    }
    if (is_doi_tac_portal_user()) {
        return 'Khu đối tác';
    }
    if (isLoggedIn() && current_user_role() === 'dieu_phoi') {
        return 'Điều phối';
    }
    if (is_customer_portal_user()) {
        return 'Tổng quan tài khoản';
    }
    return 'Tài khoản';
}

function sanitize($data) {
    if ($data === null) {
        return '';
    }
    $s = trim((string) $data);
    return htmlspecialchars(strip_tags($s), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}

function formatPrice($price) {
    return number_format($price, 0, ',', '.') . ' VNĐ';
}

function ensureTourImagesTable(mysqli $conn): bool {
    static $ready = false;
    if ($ready) {
        return true;
    }

    $sql = "CREATE TABLE IF NOT EXISTS tbtour_images (
                id INT(11) NOT NULL AUTO_INCREMENT,
                tour_id INT(11) NOT NULL,
                image_path VARCHAR(500) NOT NULL,
                sort_order INT(11) NOT NULL DEFAULT 0,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_tour_images_tour (tour_id),
                CONSTRAINT fk_tour_images_tour FOREIGN KEY (tour_id) REFERENCES tbtour(Tour_ID) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    $ready = $conn->query($sql) === true;
    return $ready;
}

function getTourGallery(mysqli $conn, int $tourId): array {
    if ($tourId <= 0 || !ensureTourImagesTable($conn)) {
        return [];
    }

    $tourId = (int) $tourId;
    $gallery = [];
    $result = $conn->query("SELECT id, image_path, sort_order FROM tbtour_images WHERE tour_id = $tourId ORDER BY sort_order ASC, id ASC");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $gallery[] = $row;
        }
    }
    return $gallery;
}

function getTourDisplayImage(array $tour): string {
    if (!empty($tour['gallery_cover'])) {
        return (string) $tour['gallery_cover'];
    }
    if (!empty($tour['Tour_Image'])) {
        return (string) $tour['Tour_Image'];
    }
    return 'images/placeholder.jpg';
}

function saveTourGalleryUploads(mysqli $conn, int $tourId, array $files): array {
    $result = ['saved' => 0, 'errors' => []];
    if ($tourId <= 0 || empty($files) || !isset($files['name']) || !is_array($files['name'])) {
        return $result;
    }
    if (!ensureTourImagesTable($conn)) {
        $result['errors'][] = 'Không khởi tạo được bảng lưu ảnh tour.';
        return $result;
    }

    if (!is_dir(UPLOAD_DIR) && !@mkdir(UPLOAD_DIR, 0777, true) && !is_dir(UPLOAD_DIR)) {
        $result['errors'][] = 'Không tạo được thư mục lưu ảnh tour.';
        return $result;
    }

    $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $total = count($files['name']);
    for ($i = 0; $i < $total; $i++) {
        $err = (int) ($files['error'][$i] ?? UPLOAD_ERR_NO_FILE);
        if ($err === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if ($err !== UPLOAD_ERR_OK) {
            $result['errors'][] = 'Một ảnh tải lên bị lỗi (' . $err . ').';
            continue;
        }

        $tmpName = (string) ($files['tmp_name'][$i] ?? '');
        $origName = (string) ($files['name'][$i] ?? '');
        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            $result['errors'][] = 'Tệp tải lên không hợp lệ.';
            continue;
        }

        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExt, true)) {
            $result['errors'][] = 'Định dạng ảnh không hỗ trợ: ' . sanitize($origName);
            continue;
        }

        $newName = 'tour-' . $tourId . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
        $target = rtrim(UPLOAD_DIR, '/\\') . DIRECTORY_SEPARATOR . $newName;
        if (!move_uploaded_file($tmpName, $target)) {
            $result['errors'][] = 'Không lưu được ảnh: ' . sanitize($origName);
            continue;
        }

        $relativePath = UPLOAD_TOUR_RELATIVE_DIR . $newName;
        $escapedPath = $conn->real_escape_string($relativePath);
        $tourIdSql = (int) $tourId;
        $conn->query("INSERT INTO tbtour_images (tour_id, image_path, sort_order) VALUES ($tourIdSql, '$escapedPath', 9999)");
        $result['saved']++;
    }

    return $result;
}

function deleteTourGalleryImage(mysqli $conn, int $tourId, int $imageId): bool {
    if ($tourId <= 0 || $imageId <= 0 || !ensureTourImagesTable($conn)) {
        return false;
    }

    $tourId = (int) $tourId;
    $imageId = (int) $imageId;
    $row = $conn->query("SELECT image_path FROM tbtour_images WHERE id = $imageId AND tour_id = $tourId")->fetch_assoc();
    if (!$row) {
        return false;
    }

    $deleted = $conn->query("DELETE FROM tbtour_images WHERE id = $imageId AND tour_id = $tourId");
    if (!$deleted) {
        return false;
    }

    $imagePath = (string) ($row['image_path'] ?? '');
    if ($imagePath !== '' && strpos(str_replace('\\', '/', $imagePath), UPLOAD_TOUR_RELATIVE_DIR) === 0) {
        $fullPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $imagePath);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
    return true;
}

require_once __DIR__ . '/captcha.php';
