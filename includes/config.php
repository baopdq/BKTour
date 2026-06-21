<?php
// =============================================
// CẤU HÌNH HỆ THỐNG - Website Du Lịch Tây Nam Bộ
// =============================================
// [Dòng 5 - 15]: Cấu hình Header và Encoding UTF-8 cho toàn hệ thống.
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

// [Dòng 16 - 24]: Định nghĩa các hằng số cấu hình cơ sở dữ liệu và thư mục tải lên hình ảnh.
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'tour_du_lich');
define('SITE_NAME', 'Du Lịch Tây Nam Bộ');
define('SITE_URL', 'http://localhost/DuLichTayNamBo');
define('UPLOAD_DIR', __DIR__ . '/../images/tours/');
define('UPLOAD_TOUR_RELATIVE_DIR', 'images/tours/');

// [Dòng 26 - 33]: Định nghĩa các hằng số liên kết tĩnh dùng cho điều hướng trên trang công cộng.
define('PUBLIC_DANH_SACH_TOUR', '/danh-sach-tour.php');
define('PUBLIC_CHI_TIET_TOUR', '/chi-tiet-tour.php');
define('PUBLIC_HO_SO', '/ho-so.php');
define('PUBLIC_DOI_MK', '/doi-mat-khau.php');
define('PUBLIC_XU_LY_DAT', '/xu-ly-dat-tour.php');
define('PUBLIC_XAC_NHAN_DAT', '/xac-nhan-dat-tour.php');
define('PUBLIC_CHI_TIET_DON_DAT', '/chi-tiet-don-dat.php');

// [Dòng 35 - 57]: Hàm getConnection khởi tạo kết nối MySQLi, thiết lập UTF-8mb4 và tự động kiểm tra/khởi tạo các cấu trúc bảng schema phụ.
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

// [Dòng 60 - 62]: Khởi động cơ chế Session của PHP nếu chưa được khởi chạy.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// [Dòng 65 - 71]: Định nghĩa hàm chuyển hướng trang (redirect) dựa trên địa chỉ URL truyền vào.
function redirect($url) {
    if (!preg_match('#^https?://#i', $url)) {
        $url = SITE_URL . '/' . ltrim($url, '/');
    }
    header("Location: $url");
    exit();
}

// [Dòng 73 - 75]: Hàm kiểm tra trạng thái đăng nhập của người dùng.
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// [Dòng 77 - 79]: Hàm kiểm tra xem tài khoản đang đăng nhập có quyền admin hay không.
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// [Dòng 81 - 85]: Khai báo danh sách các vai trò hợp lệ trong hệ thống.
function valid_user_roles(): array
{
    return ['admin', 'customer', 'nha_xe', 'doi_tac', 'dieu_phoi'];
}

// [Dòng 87 - 94]: Hàm current_user_role trả về vai trò hiện tại của người dùng đang đăng nhập hoặc mặc định.
function current_user_role(): string
{
    if (!isLoggedIn()) {
        return 'guest';
    }
    $r = (string) ($_SESSION['role'] ?? 'customer');
    return in_array($r, valid_user_roles(), true) ? $r : 'customer';
}

// [Dòng 96 - 99]: Lấy ID của nhà xe liên kết với tài khoản đang đăng nhập.
function linked_nha_xe_id(): int
{
    return (int) ($_SESSION['linked_nha_xe_id'] ?? 0);
}

// [Dòng 101 - 105]: Lấy ID của đối tác điểm đến liên kết với tài khoản đang đăng nhập.
function linked_doi_tac_diem_id(): int
{
    return (int) ($_SESSION['linked_doi_tac_id'] ?? 0);
}

// [Dòng 107 - 110]: Kiểm tra xem người dùng hiện tại có phải khách hàng (customer) hay không.
function is_customer_portal_user(): bool
{
    return isLoggedIn() && current_user_role() === 'customer';
}

// [Dòng 112 - 115]: Kiểm tra xem người dùng hiện tại có phải đại diện nhà xe (nha_xe) hay không.
function is_nha_xe_portal_user(): bool
{
    return isLoggedIn() && current_user_role() === 'nha_xe';
}

// [Dòng 117 - 120]: Kiểm tra xem người dùng hiện tại có phải đối tác điểm đến (doi_tac) hay không.
function is_doi_tac_portal_user(): bool
{
    return isLoggedIn() && current_user_role() === 'doi_tac';
}

// [Dòng 122 - 146]: Hàm redirect_to_role_home điều hướng người dùng tới trang quản trị hoặc trang chủ tương ứng với vai trò của họ.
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
            redirect('index.php');
    }
}

// [Dòng 148 - 172]: Hàm account_dashboard_href trả về đường dẫn URL tuyệt đối đến trang quản lý dựa theo vai trò của người dùng.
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
        return null;
    }
    return null;
}

// [Dòng 174 - 192]: Hàm account_dashboard_label trả về nhãn hiển thị tương ứng với trang quản lý (dashboard) của mỗi vai trò.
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
        return 'Nhân viên';
    }
    if (is_customer_portal_user()) {
        return 'Khu khách hàng';
    }
    return 'Tài khoản';
}

// [Dòng 194 - 200]: Hàm sanitize làm sạch dữ liệu chuỗi để ngăn chặn các lỗi bảo mật XSS.
function sanitize($data) {
    if ($data === null) {
        return '';
    }
    $s = trim((string) $data);
    return htmlspecialchars(strip_tags($s), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}

// [Dòng 202 - 204]: Hàm formatPrice định dạng số tiền tệ sang dạng chuỗi có ký hiệu VNĐ.
function formatPrice($price) {
    return number_format($price, 0, ',', '.') . ' VNĐ';
}

// [Dòng 206 - 225]: Hàm ensureTourImagesTable đảm bảo bảng chứa danh sách ảnh thư viện của tour (tbl_tour_images) luôn tồn tại.
function ensureTourImagesTable(mysqli $conn): bool {
    static $ready = false;
    if ($ready) {
        return true;
    }

    $sql = "CREATE TABLE IF NOT EXISTS tbl_tour_images (
                id INT(11) NOT NULL AUTO_INCREMENT,
                tour_id INT(11) NOT NULL,
                image_path VARCHAR(500) NOT NULL,
                sort_order INT(11) NOT NULL DEFAULT 0,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_tour_images_tour (tour_id),
                CONSTRAINT fk_tour_images_tour FOREIGN KEY (tour_id) REFERENCES tbl_tour(Tour_ID) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    $ready = $conn->query($sql) === true;
    return $ready;
}

// [Dòng 227 - 241]: Hàm getTourGallery truy vấn danh sách tất cả các ảnh trong thư viện của một tour.
function getTourGallery(mysqli $conn, int $tourId): array {
    if ($tourId <= 0 || !ensureTourImagesTable($conn)) {
        return [];
    }

    $tourId = (int) $tourId;
    $gallery = [];
    $result = $conn->query("SELECT id, image_path, sort_order FROM tbl_tour_images WHERE tour_id = $tourId ORDER BY sort_order ASC, id ASC");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $gallery[] = $row;
        }
    }
    return $gallery;
}

// [Dòng 243 - 251]: Hàm getTourDisplayImage trả về đường dẫn hình ảnh đại diện hiển thị cho một tour.
function getTourDisplayImage(array $tour): string {
    if (!empty($tour['gallery_cover'])) {
        return (string) $tour['gallery_cover'];
    }
    if (!empty($tour['Tour_Image'])) {
        return (string) $tour['Tour_Image'];
    }
    return 'images/placeholder.jpg';
}

// [Dòng 253 - 308]: Hàm saveTourGalleryUploads xử lý tải lên và lưu trữ các tệp tin ảnh trong thư viện hình ảnh của tour vào thư mục hệ thống.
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
        $conn->query("INSERT INTO tbl_tour_images (tour_id, image_path, sort_order) VALUES ($tourIdSql, '$escapedPath', 9999)");
        $result['saved']++;
    }

    return $result;
}

// [Dòng 310 - 335]: Hàm deleteTourGalleryImage thực hiện xóa thông tin ảnh khỏi cơ sở dữ liệu và đồng thời xóa tập tin ảnh tương ứng khỏi máy chủ.
function deleteTourGalleryImage(mysqli $conn, int $tourId, int $imageId): bool {
    if ($tourId <= 0 || $imageId <= 0 || !ensureTourImagesTable($conn)) {
        return false;
    }

    $tourId = (int) $tourId;
    $imageId = (int) $imageId;
    $row = $conn->query("SELECT image_path FROM tbl_tour_images WHERE id = $imageId AND tour_id = $tourId")->fetch_assoc();
    if (!$row) {
        return false;
    }

    $deleted = $conn->query("DELETE FROM tbl_tour_images WHERE id = $imageId AND tour_id = $tourId");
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

// [Dòng 337 - 338]: Yêu cầu nạp tập tin captcha.php chứa logic sinh mã bảo mật.
require_once __DIR__ . '/captcha.php';
