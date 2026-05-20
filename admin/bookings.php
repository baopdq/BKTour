<?php require_once __DIR__ . '/../includes/config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/dang-nhap.php?redirect=admin/');
}

$conn = getConnection();

$allowed_status = ['pending', 'confirmed', 'cancelled', 'completed'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking_id'], $_POST['trang_thai'])) {
    $booking_id = (int) $_POST['booking_id'];
    $trang_thai = $_POST['trang_thai'];
    if ($booking_id > 0 && in_array($trang_thai, $allowed_status, true)) {
        $st = $conn->real_escape_string($trang_thai);
        $conn->query("UPDATE tblbooking SET trang_thai_don = '$st' WHERE B_ID = $booking_id");
    }
    header('Location: bookings.php');
    exit();
}

$trang_thai_filter = isset($_GET['status']) && in_array($_GET['status'], $allowed_status, true) ? $_GET['status'] : '';
$where = 'WHERE 1=1';
if ($trang_thai_filter !== '') {
    $f = $conn->real_escape_string($trang_thai_filter);
    $where .= " AND dt.trang_thai_don = '$f'";
}

$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 15;
$offset = ($page - 1) * $limit;

$total = (int) $conn->query("SELECT COUNT(*) c FROM tblbooking dt $where")->fetch_assoc()['c'];
$total_all = (int) $conn->query('SELECT COUNT(*) c FROM tblbooking')->fetch_assoc()['c'];
$pages = (int) ceil($total / $limit);

$bookings = $conn->query("SELECT dt.*, t.ten_tour, c.Cu_Name, c.Cu_Email, c.Cu_Phone, lk.ngay_khai_hanh
                         FROM tblbooking dt 
                         JOIN tbtour t ON dt.Tour_ID = t.Tour_ID 
                         JOIN tblcustomer c ON dt.Cu_ID = c.Cu_ID
                         LEFT JOIN lich_khai_hanh lk ON dt.schedule_id = lk.id
                         $where 
                         ORDER BY dt.created_at DESC 
                         LIMIT $limit OFFSET $offset")->fetch_all(MYSQLI_ASSOC);

$status_colors = [
    'pending' => '#fff3cd',
    'confirmed' => '#d4edda',
    'cancelled' => '#f8d7da',
    'completed' => '#d6eaf8',
];

$status_text = [
    'pending' => 'Đang chờ',
    'confirmed' => 'Đã xác nhận',
    'cancelled' => 'Đã hủy',
    'completed' => 'Hoàn thành',
];

$pageTitle = 'Quản lý đơn đặt - Admin';
$adminNav = 'bookings';
require __DIR__ . '/includes/layout-start.php';
?>

            <style>
                .admin-container { max-width: 1200px; margin: 0 auto; }
            </style>

            <div class="admin-container">
    <h1 style="margin-bottom: 30px;">Quản Lý Đơn Đặt Tour</h1>

    <!-- Bộ lọc -->
    <div style="margin-bottom: 20px; display: flex; gap: 10px;">
        <a href="bookings.php" class="<?= $trang_thai_filter === '' ? 'btn-primary' : 'btn-outline' ?>" style="padding: 8px 16px;">Tất cả (<?= $total_all ?>)</a>
        <a href="?status=pending" class="<?= $trang_thai_filter === 'pending' ? 'btn-primary' : 'btn-outline' ?>" style="padding: 8px 16px;">Đang chờ</a>
        <a href="?status=confirmed" class="<?= $trang_thai_filter === 'confirmed' ? 'btn-primary' : 'btn-outline' ?>" style="padding: 8px 16px;">Đã xác nhận</a>
        <a href="?status=cancelled" class="<?= $trang_thai_filter === 'cancelled' ? 'btn-primary' : 'btn-outline' ?>" style="padding: 8px 16px;">Đã hủy</a>
        <a href="?status=completed" class="<?= $trang_thai_filter === 'completed' ? 'btn-primary' : 'btn-outline' ?>" style="padding: 8px 16px;">Hoàn thành</a>
    </div>

    <!-- Bảng đơn -->
    <div style="background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); overflow: hidden;">
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="background: var(--bg); border-bottom: 1px solid var(--border);">
                    <th style="padding: 15px; text-align: left; font-weight: 600;">Mã Đơn</th>
                    <th style="padding: 15px; text-align: left; font-weight: 600;">Khách Hàng</th>
                    <th style="padding: 15px; text-align: left; font-weight: 600;">Tour</th>
                    <th style="padding: 15px; text-align: left; font-weight: 600;">Ngày chạy</th>
                    <th style="padding: 15px; text-align: left; font-weight: 600;">Ngày Đặt</th>
                    <th style="padding: 15px; text-align: left; font-weight: 600;">Giá Tiền</th>
                    <th style="padding: 15px; text-align: left; font-weight: 600;">Trạng Thái</th>
                    <th style="padding: 15px; text-align: center; font-weight: 600;">Hành Động</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bookings as $booking): ?>
                    <tr style="border-bottom: 1px solid var(--border);">
                        <td style="padding: 15px; font-weight: 600; color: var(--primary);">
                            <?= sanitize($booking['ma_don']) ?>
                        </td>
                        <td style="padding: 15px;">
                            <strong><?= sanitize($booking['Cu_Name']) ?></strong>
                            <br>
                            <small style="color: var(--text-muted);"><?= sanitize($booking['Cu_Email']) ?></small>
                        </td>
                        <td style="padding: 15px;">
                            <?= sanitize($booking['ten_tour']) ?>
                        </td>
                        <td style="padding: 15px; color: var(--text-muted); font-size: 14px;">
                            <?= !empty($booking['ngay_khai_hanh']) ? date('d/m/Y', strtotime($booking['ngay_khai_hanh'])) : '—' ?>
                        </td>
                        <td style="padding: 15px; color: var(--text-muted);">
                            <?= date('d/m/Y H:i', strtotime($booking['created_at'])) ?>
                        </td>
                        <td style="padding: 15px; font-weight: 600; color: var(--accent);">
                            <?= formatPrice($booking['tong_tien']) ?>
                        </td>
                        <td style="padding: 15px;">
                            <form method="POST" style="display: inline-flex; gap: 5px;">
                                <input type="hidden" name="booking_id" value="<?= $booking['B_ID'] ?>">
                                <select name="trang_thai" onchange="this.form.submit()" style="padding: 6px 10px; border: 1px solid var(--border); border-radius: 4px; font-size: 13px;">
                                    <option value="pending" <?= $booking['trang_thai_don'] === 'pending' ? 'selected' : '' ?>>Đang chờ</option>
                                    <option value="confirmed" <?= $booking['trang_thai_don'] === 'confirmed' ? 'selected' : '' ?>>Đã xác nhận</option>
                                    <option value="cancelled" <?= $booking['trang_thai_don'] === 'cancelled' ? 'selected' : '' ?>>Đã hủy</option>
                                    <option value="completed" <?= $booking['trang_thai_don'] === 'completed' ? 'selected' : '' ?>>Hoàn thành</option>
                                </select>
                            </form>
                        </td>
                        <td style="padding: 15px; text-align: center;">
                            <a href="booking-detail.php?id=<?= (int) $booking['B_ID'] ?>" style="color: var(--primary); font-size: 14px;">Chi tiết</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Phân trang -->
    <?php if ($pages > 1): ?>
        <div style="margin-top: 30px; text-align: center;">
            <?php if ($page > 1): ?>
                <a href="?page=<?= $page - 1 ?><?= $trang_thai_filter ? '&status=' . $trang_thai_filter : '' ?>" class="btn-outline" style="padding: 8px 16px;">← Trước</a>
            <?php endif; ?>
            
            <?php for ($i = 1; $i <= min($pages, 5); $i++): ?>
                <a href="?page=<?= $i ?><?= $trang_thai_filter ? '&status=' . $trang_thai_filter : '' ?>" 
                   class="<?= $i === $page ? 'btn-primary' : 'btn-outline' ?>" style="padding: 8px 16px; margin: 0 5px;">
                    <?= $i ?>
                </a>
            <?php endfor; ?>
            
            <?php if ($page < $pages): ?>
                <a href="?page=<?= $page + 1 ?><?= $trang_thai_filter ? '&status=' . $trang_thai_filter : '' ?>" class="btn-outline" style="padding: 8px 16px;">Tiếp →</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
            </div>

<?php require __DIR__ . '/includes/layout-end.php'; ?>
