<?php
/**
 * Nhập CSDL lần đầu (không cần database tour_du_lich đã tồn tại).
 * Trình duyệt: http://localhost/DuLichTayNamBo/import_db.php
 */
// [Dòng 1 - 7]: Khởi tạo đường dẫn gốc và nạp tệp cấu hình (config.php) của ứng dụng.
$baseDir = __DIR__;
require_once $baseDir . '/includes/config.php';

// [Dòng 9 - 24]: Định nghĩa hàm chạy tệp SQL bằng cách đọc nội dung tệp và thực thi các câu lệnh SQL đa dòng (multi_query).
function runSqlFile(mysqli $conn, string $path): void {
    if (!is_readable($path)) {
        throw new RuntimeException('Không đọc được file: ' . $path);
    }
    $sql = file_get_contents($path);
    if ($conn->multi_query($sql)) {
        do {
            if ($r = $conn->store_result()) {
                $r->free();
            }
        } while ($conn->more_results() && $conn->next_result());
    }
    if ($conn->errno) {
        throw new RuntimeException($conn->error);
    }
}

// [Dòng 26 - 27]: Thiết lập tiêu đề Content-Type định dạng UTF-8 để hiển thị các ký tự tiếng Việt chính xác trên trình duyệt.
header('Content-Type: text/html; charset=utf-8');

// [Dòng 28 - 39]: Bắt đầu khối xử lý ngoại lệ; khởi tạo kết nối MySQLi đến máy chủ dữ liệu với bộ mã ký tự utf8mb4.
try {
    $server = mysqli_init();
    if ($server === false) {
        throw new RuntimeException('Không khởi tạo được MySQLi');
    }
    $server->options(MYSQLI_INIT_COMMAND, "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
    if (!$server->real_connect(DB_HOST, DB_USER, DB_PASS)) {
        throw new RuntimeException('Kết nối MySQL thất bại: ' . $server->connect_error);
    }
    $server->set_charset('utf8mb4');
    @$server->query("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");

    // [Dòng 40 - 42]: Thực thi chạy tệp cấu trúc cơ sở dữ liệu chính database.sql và thông báo kết quả.
runSqlFile($server, $baseDir . '/database.sql');
    echo '<p>✅ Đã chạy <code>database.sql</code></p>';

    // [Dòng 43 - 45]: Lựa chọn cơ sở dữ liệu mục tiêu và thực thi chạy tệp mở rộng database_extensions.sql.
$server->select_db(DB_NAME);
    runSqlFile($server, $baseDir . '/database_extensions.sql');
    echo '<p>✅ Đã chạy <code>database_extensions.sql</code></p>';

    // [Dòng 47 - 51]: Kiểm tra và chạy tệp dữ liệu mẫu blog/tin tức (database_seed_blog.sql) nếu tệp này tồn tại.
if (is_readable($baseDir . '/database_seed_blog.sql')) {
        runSqlFile($server, $baseDir . '/database_seed_blog.sql');
        echo '<p>✅ Đã chạy <code>database_seed_blog.sql</code> (tin tức mẫu + ảnh)</p>';
    }

    // [Dòng 52 - 57]: Đóng kết nối máy chủ MySQL và xử lý hiển thị thông tin lỗi nếu có sự cố xảy ra trong khối catch.
$server->close();
    echo '<p><strong>Hoàn tất.</strong> Bạn có thể tải lại trang chủ. (Nên xóa hoặc bảo vệ file <code>import_db.php</code> trên máy chủ thật.)</p>';
} catch (Throwable $e) {
    echo '<p style="color:#c00"><strong>Lỗi:</strong> ' . htmlspecialchars($e->getMessage()) . '</p>';
    echo '<p>Nếu báo cột đã tồn tại, có thể bỏ qua hoặc chỉnh <code>database_extensions.sql</code>.</p>';
}
