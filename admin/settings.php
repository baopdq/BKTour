<?php require_once __DIR__ . '/../includes/config.php';

// [Dòng 3 - 5]: Kiểm tra trạng thái đăng nhập và quyền Admin của người dùng. Nếu không hợp lệ, chuyển hướng đến trang đăng nhập.
if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/dang-nhap.php?redirect=admin/');
}

// [Dòng 7 - 8]: Kết nối CSDL và đọc thông tin phiên bản MySQL đang chạy.
$conn = getConnection();
$mysql_version = $conn->server_info;

// [Dòng 10 - 24]: Xử lý POST lưu cấu hình tỷ lệ đặt cọc tối thiểu/tối đa vào bảng tbl_site_business_settings.
$deposit_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_deposit'])) {
    $min = max(0, min(100, (float) ($_POST['deposit_pct_min'] ?? 50)));
    $max = max(0, min(100, (float) ($_POST['deposit_pct_max'] ?? 75)));
    if ($min > $max) {
        $t = $min;
        $min = $max;
        $max = $t;
    }
    $ms = $conn->real_escape_string((string) $min);
    $xs = $conn->real_escape_string((string) $max);
    $conn->query("INSERT INTO tbl_site_business_settings (k, v) VALUES ('deposit_pct_min', '$ms') ON DUPLICATE KEY UPDATE v = VALUES(v)");
    $conn->query("INSERT INTO tbl_site_business_settings (k, v) VALUES ('deposit_pct_max', '$xs') ON DUPLICATE KEY UPDATE v = VALUES(v)");
    $deposit_msg = 'Đã lưu giới hạn % đặt cọc.';
}

// [Dòng 26 - 27]: Lấy cấu hình tỷ lệ đặt cọc tối thiểu/tối đa hiện tại từ cơ sở dữ liệu.
$deposit_min = tour_business_get_setting($conn, 'deposit_pct_min', '50');
$deposit_max = tour_business_get_setting($conn, 'deposit_pct_max', '75');

// [Dòng 29 - 31]: Cấu hình tiêu đề trang, menu quản trị hiện tại và nạp tệp layout bắt đầu layout-start.php.
$pageTitle = 'Cài đặt - Admin';
$adminNav = 'settings';
require __DIR__ . '/includes/layout-start.php';
?>

            <style>
                .admin-container { max-width: 800px; margin: 0 auto; }
    .settings-section { background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 25px; margin-bottom: 25px; }
    .settings-item { margin-bottom: 20px; padding-bottom: 20px; border-bottom: 1px solid var(--border); }
    .settings-item:last-child { margin-bottom: 0; padding-bottom: 0; border-bottom: none; }
                .settings-label { font-weight: 600; margin-bottom: 8px; }
            </style>

            <div class="admin-container">
    <h1 style="margin-bottom: 30px;">Cài Đặt Hệ Thống</h1>

    <!-- Thông tin chung -->
    <div class="settings-section">
        <h2 style="margin-bottom: 20px; font-size: 20px;">Thông Tin Chung</h2>
        
        <div class="settings-item">
            <div class="settings-label">Tên Website</div>
            <p style="margin: 8px 0; color: var(--text-muted);">Du Lịch Tây Nam Bộ</p>
        </div>

        <div class="settings-item">
            <div class="settings-label">URL Website</div>
            <p style="margin: 8px 0; color: var(--text-muted);"><?= SITE_URL ?></p>
        </div>

        <div class="settings-item">
            <div class="settings-label">Email Liên Hệ</div>
            <p style="margin: 8px 0; color: var(--text-muted);">info@dulichtaynam.vn</p>
        </div>

        <div class="settings-item">
            <div class="settings-label">Số Điện Thoại</div>
            <p style="margin: 8px 0; color: var(--text-muted);">+84 (0) 912 345 678</p>
        </div>
    </div>

    <!-- Cài đặt bảo mật -->
    <div class="settings-section">
        <h2 style="margin-bottom: 20px; font-size: 20px;">Bảo Mật</h2>
        
        <div class="settings-item">
            <div class="settings-label">Xóa Bộ Nhớ Cache</div>
            <p style="margin: 8px 0 15px 0; color: var(--text-muted); font-size: 14px;">Xóa bộ nhớ cache để tăng tốc độ website</p>
            <button onclick="alert('Bộ nhớ cache đã xóa')" class="btn-outline" style="padding: 10px 20px;">
                Xóa Cache
            </button>
        </div>

        <div class="settings-item">
            <div class="settings-label">Sao Lưu Dữ Liệu</div>
            <p style="margin: 8px 0 15px 0; color: var(--text-muted); font-size: 14px;">Tạo bản sao lưu cơ sở dữ liệu</p>
            <button onclick="alert('Sao lưu đang được tạo')" class="btn-outline" style="padding: 10px 20px;">
                Sao Lưu Ngay
            </button>
        </div>
    </div>

    <!-- Cài đặt email -->
    <div class="settings-section">
        <h2 style="margin-bottom: 20px; font-size: 20px;">Email</h2>
        
        <div class="settings-item">
            <div class="settings-label">SMTP Server</div>
            <p style="margin: 8px 0; color: var(--text-muted);">smtp.gmail.com</p>
        </div>

        <div class="settings-item">
            <div class="settings-label">Cổng SMTP</div>
            <p style="margin: 8px 0; color: var(--text-muted);">587</p>
        </div>

        <div class="settings-item">
            <div class="settings-label">Email Gửi Đi</div>
            <p style="margin: 8px 0; color: var(--text-muted);">noreply@dulichtaynam.vn</p>
        </div>
    </div>

    <!-- Đặt cọc -->
    <div class="settings-section">
        <h2 style="margin-bottom: 20px; font-size: 20px;">Đặt cọc (toàn hệ thống)</h2>
        <?php if ($deposit_msg !== ''): ?>
            <div style="background:#d4edda;color:#155724;padding:12px;border-radius:8px;margin-bottom:16px;"><?= sanitize($deposit_msg) ?></div>
        <?php endif; ?>
        <form method="post" style="display:flex;gap:16px;flex-wrap:wrap;align-items:flex-end;">
            <div>
                <div class="settings-label">% cọc tối thiểu</div>
                <input type="number" name="deposit_pct_min" value="<?= htmlspecialchars($deposit_min, ENT_QUOTES, 'UTF-8') ?>" min="0" max="100" step="1" style="padding:10px;border:1px solid var(--border);border-radius:8px;width:120px;">
            </div>
            <div>
                <div class="settings-label">% cọc tối đa</div>
                <input type="number" name="deposit_pct_max" value="<?= htmlspecialchars($deposit_max, ENT_QUOTES, 'UTF-8') ?>" min="0" max="100" step="1" style="padding:10px;border:1px solid var(--border);border-radius:8px;width:120px;">
            </div>
            <button type="submit" name="save_deposit" value="1" class="btn-primary" style="padding:10px 20px;">Lưu</button>
        </form>
        <p style="margin-top:12px;font-size:13px;color:var(--text-muted);">Tỷ lệ cọc theo từng tour bị giới hạn trong khoảng này (mặc định 50–75%).</p>
    </div>

    <!-- Cài đặt thanh toán -->
    <div class="settings-section">
        <h2 style="margin-bottom: 20px; font-size: 20px;">Thanh Toán</h2>
        
        <div class="settings-item">
            <div class="settings-label">Cổng Thanh Toán</div>
            <p style="margin: 8px 0; color: var(--text-muted);">Chưa cấu hình</p>
        </div>

        <div class="settings-item">
            <div class="settings-label">Tiền Tệ</div>
            <p style="margin: 8px 0; color: var(--text-muted);">VND (₫)</p>
        </div>
    </div>

    <!-- Về hệ thống -->
    <div class="settings-section">
        <h2 style="margin-bottom: 20px; font-size: 20px;">Về Hệ Thống</h2>
        
        <div style="margin-bottom: 15px;">
            <div style="color: var(--text-muted); font-size: 13px;">Phiên Bản Website</div>
            <p style="margin: 5px 0; font-weight: 600;">v1.0.0</p>
        </div>

        <div style="margin-bottom: 15px;">
            <div style="color: var(--text-muted); font-size: 13px;">PHP Version</div>
            <p style="margin: 5px 0; font-weight: 600;"><?= phpversion() ?></p>
        </div>

        <div>
            <div style="color: var(--text-muted); font-size: 13px;">MySQL Version</div>
            <p style="margin: 5px 0; font-weight: 600;"><?= htmlspecialchars($mysql_version, ENT_QUOTES, 'UTF-8') ?></p>
        </div>
    </div>
            </div>

<?php require __DIR__ . '/includes/layout-end.php'; ?>
