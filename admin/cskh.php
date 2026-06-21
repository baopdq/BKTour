<?php
// [Dòng 2 - 7]: Nạp cấu hình hệ thống, logic sơ đồ CSKH và xác thực quyền quản trị viên Admin.
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/customer_care_schema.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/dang-nhap.php?redirect=admin/');
}

// [Dòng 9 - 10]: Khởi tạo kết nối CSDL và tự động kiểm tra, thiết lập các trường phục vụ CSKH trong bảng contact.
$conn = getConnection();
customer_care_schema_ensure($conn);

// [Dòng 12 - 13]: Lấy nhãn tiếng Việt cho các trạng thái và phân loại CSKH.
$statusLabels = customer_care_status_labels();
$loaiLabels = customer_care_loai_labels();

// [Dòng 15 - 23]: Xác minh và xây dựng mệnh đề WHERE để lọc danh sách theo trạng thái gửi từ URL (GET).
$filter = isset($_GET['status']) && customer_care_valid_status((string) $_GET['status'])
    ? (string) $_GET['status']
    : '';

$where = 'WHERE 1=1';
if ($filter !== '') {
    $fe = $conn->real_escape_string($filter);
    $where .= " AND trang_thai = '$fe'";
}

// [Dòng 25 - 31]: Tính toán phân trang, tổng số dòng và số lượng trang hiển thị dựa trên bộ lọc trạng thái.
$page = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$total = (int) $conn->query("SELECT COUNT(*) c FROM tbl_contact $where")->fetch_assoc()['c'];
$totalAll = (int) $conn->query('SELECT COUNT(*) c FROM tbl_contact')->fetch_assoc()['c'];
$pages = max(1, (int) ceil($total / $limit));

// [Dòng 33 - 38]: Thực hiện truy vấn lấy các yêu cầu liên hệ/CSKH, sắp xếp ưu tiên trạng thái "mới" trước, sau đó tới ngày tạo.
$rows = $conn->query(
    "SELECT Contact_ID, Ho_Ten, Email, Dien_Thoai, Tieu_De, loai, trang_thai, Ngay_Tao
     FROM tbl_contact $where
     ORDER BY FIELD(trang_thai, 'moi', 'dang_xu_ly', 'da_phan_hoi', 'dong'), Ngay_Tao DESC
     LIMIT $limit OFFSET $offset"
)->fetch_all(MYSQLI_ASSOC);

// [Dòng 40 - 41]: Đếm tổng số lượng yêu cầu mới chưa xử lý để hiển thị thông báo nổi bật.
$countMoi = customer_care_count_by_status($conn, 'moi');

// [Dòng 43 - 45]: Thiết lập tiêu đề trang quản trị, thẻ menu điều hướng và gọi file layout-start.php.
$pageTitle = 'Chăm sóc khách hàng';
$adminApp = 'main';
$adminNav = 'cskh';
require __DIR__ . '/includes/layout-start.php';
?>

            <style>.admin-container { max-width: 1200px; margin: 0 auto; }</style>
            <div class="admin-container">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:24px;">
                    <h1 style="margin:0;">Chăm sóc &amp; tư vấn KH</h1>
                    <?php if ($countMoi > 0): ?>
                        <span style="background:#fff3cd;color:#856404;padding:8px 14px;border-radius:20px;font-size:14px;font-weight:600;">
                            <?= $countMoi ?> yêu cầu mới
                        </span>
                    <?php endif; ?>
                </div>

                <div style="margin-bottom:20px;display:flex;flex-wrap:wrap;gap:8px;">
                    <a href="cskh.php" class="<?= $filter === '' ? 'btn-primary' : 'btn-outline' ?>" style="padding:8px 14px;">Tất cả (<?= $totalAll ?>)</a>
                    <?php foreach ($statusLabels as $code => $label): ?>
                        <?php
                        $cnt = customer_care_count_by_status($conn, $code);
                        ?>
                        <a href="?status=<?= rawurlencode($code) ?>" class="<?= $filter === $code ? 'btn-primary' : 'btn-outline' ?>" style="padding:8px 14px;">
                            <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?> (<?= $cnt ?>)
                        </a>
                    <?php endforeach; ?>
                </div>

                <div style="background:var(--white);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;">
                    <table style="width:100%;border-collapse:collapse;font-size:14px;">
                        <thead>
                            <tr style="background:var(--bg);border-bottom:1px solid var(--border);">
                                <th style="padding:12px;text-align:left;">#</th>
                                <th style="padding:12px;text-align:left;">Khách</th>
                                <th style="padding:12px;text-align:left;">Tiêu đề</th>
                                <th style="padding:12px;text-align:left;">Loại</th>
                                <th style="padding:12px;text-align:left;">Trạng thái</th>
                                <th style="padding:12px;text-align:left;">Ngày gửi</th>
                                <th style="padding:12px;text-align:center;">Chi tiết</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($rows === []): ?>
                                <tr><td colspan="7" style="padding:24px;text-align:center;color:var(--text-muted);">Chưa có yêu cầu nào.</td></tr>
                            <?php else: ?>
                                <?php foreach ($rows as $r): ?>
                                    <?php
                                    $st = (string) ($r['trang_thai'] ?? 'moi');
                                    $stColors = [
                                        'moi' => ['#fff3cd', '#856404'],
                                        'dang_xu_ly' => ['#e7f3ff', '#0056b3'],
                                        'da_phan_hoi' => ['#d4edda', '#155724'],
                                        'dong' => ['#ecf0f1', '#566573'],
                                    ];
                                    [$bg, $fg] = $stColors[$st] ?? $stColors['moi'];
                                    ?>
                                    <tr style="border-bottom:1px solid var(--border);">
                                        <td style="padding:12px;"><?= (int) $r['Contact_ID'] ?></td>
                                        <td style="padding:12px;">
                                            <strong><?= sanitize($r['Ho_Ten']) ?></strong><br>
                                            <small style="color:var(--text-muted);"><?= sanitize($r['Dien_Thoai']) ?> · <?= sanitize($r['Email']) ?></small>
                                        </td>
                                        <td style="padding:12px;"><?= sanitize($r['Tieu_De']) ?></td>
                                        <td style="padding:12px;"><?= sanitize($loaiLabels[$r['loai'] ?? 'lien_he'] ?? $r['loai']) ?></td>
                                        <td style="padding:12px;">
                                            <span style="background:<?= $bg ?>;color:<?= $fg ?>;padding:4px 10px;border-radius:12px;font-size:12px;font-weight:600;">
                                                <?= sanitize($statusLabels[$st] ?? $st) ?>
                                            </span>
                                        </td>
                                        <td style="padding:12px;color:var(--text-muted);"><?= date('d/m/Y H:i', strtotime($r['Ngay_Tao'])) ?></td>
                                        <td style="padding:12px;text-align:center;">
                                            <a href="cskh-detail.php?id=<?= (int) $r['Contact_ID'] ?>" style="color:var(--primary);">Xem</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($pages > 1): ?>
                    <div style="margin-top:24px;text-align:center;">
                        <?php for ($i = 1; $i <= min($pages, 8); $i++): ?>
                            <a href="?page=<?= $i ?><?= $filter !== '' ? '&status=' . rawurlencode($filter) : '' ?>"
                               class="<?= $i === $page ? 'btn-primary' : 'btn-outline' ?>" style="padding:8px 12px;margin:0 3px;"><?= $i ?></a>
                        <?php endfor; ?>
                    </div>
                <?php endif; ?>
            </div>

<?php
require __DIR__ . '/includes/layout-end.php';
$conn->close();
