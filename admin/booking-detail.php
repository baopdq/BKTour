<?php require_once __DIR__ . '/../includes/config.php';

// [Dòng 3 - 5]: Kiểm tra trạng thái đăng nhập và quyền truy cập Admin của người dùng. Nếu chưa đăng nhập hoặc không phải Admin, chuyển hướng sang trang đăng nhập.
if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/dang-nhap.php?redirect=admin/');
}

// [Dòng 8 - 12]: Khởi tạo kết nối CSDL và lấy/kiểm tra ID của đơn đặt hàng (booking) từ tham số URL. Nếu ID không hợp lệ, chuyển hướng sang trang danh sách đơn đặt.
$conn = getConnection();
$booking_id = (int) ($_GET['id'] ?? 0);

if ($booking_id <= 0) {
    redirect(SITE_URL . '/admin/bookings.php');
}

// [Dòng 14 - 37]: Xử lý cập nhật thông tin đơn đặt (trạng thái đơn, trạng thái thanh toán, ghi chú nội bộ) khi submit form POST. Chạy hàm sinh chia sẻ doanh thu nếu hoàn thành đơn hàng.
$allowed_don = ['pending', 'confirmed', 'cancelled', 'completed'];
$allowed_tt = ['chua_thanh_toan', 'da_coc', 'da_thanh_toan'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_booking'])) {
    $st = (string) ($_POST['trang_thai_don'] ?? '');
    $tt = (string) ($_POST['trang_thai_tt'] ?? '');
    $cs = trim((string) ($_POST['cs_ghi_chu'] ?? ''));
    if (!in_array($st, $allowed_don, true)) {
        $st = 'pending';
    }
    if (!in_array($tt, $allowed_tt, true)) {
        $tt = 'chua_thanh_toan';
    }
    $st_e = $conn->real_escape_string($st);
    $tt_e = $conn->real_escape_string($tt);
    $cs_e = $conn->real_escape_string($cs);
    $prev = $conn->query("SELECT trang_thai_don FROM tbl_booking WHERE B_ID = $booking_id")->fetch_assoc();
    $conn->query("UPDATE tbl_booking SET trang_thai_don = '$st_e', trang_thai_tt = '$tt_e', cs_ghi_chu = '$cs_e' WHERE B_ID = $booking_id");
    if ($st === 'completed' && ($prev['trang_thai_don'] ?? '') !== 'completed') {
        booking_generate_revenue_split($conn, $booking_id);
    }
    header('Location: booking-detail.php?id=' . $booking_id);
    exit();
}

// [Dòng 39 - 60]: Truy vấn thông tin chi tiết đơn hàng, liên kết thông tin khách hàng, tour, lịch trình xuất phát, xe chạy và đối tác điểm đến.
$booking = $conn->query(
    "SELECT dt.*, t.ten_tour, t.Tour_Image, d.Dest_Name, c.Cu_Name, c.Cu_Email, c.Cu_Phone,
    lk.ngay_khai_hanh, lk.diem_don_chinh, lk.gio_xuat_phat,
    x.bien_so, x.so_ghe AS xe_so_ghe, nx.ten_nha_xe,
    dtd.ten_don_vi AS doi_tac_ten, dtd.nguoi_lien_he AS doi_tac_lh, dtd.dien_thoai AS doi_tac_phone,
    tdt.ten_diem AS diem_tap_ten, tdt.dia_chi AS diem_tap_dia_chi
    FROM tbl_booking dt
    JOIN tbl_tour t ON dt.Tour_ID = t.Tour_ID
    LEFT JOIN tbl_destination d ON t.Dest_ID = d.Dest_ID
    JOIN tbl_customer c ON dt.Cu_ID = c.Cu_ID
    LEFT JOIN tbl_departure_schedule lk ON dt.schedule_id = lk.id
    LEFT JOIN tbl_vehicle x ON lk.xe_id = x.id
    LEFT JOIN tbl_transport_provider nx ON x.nha_xe_id = nx.id
    LEFT JOIN tbl_destination_partner dtd ON lk.doi_tac_diem_id = dtd.id
    LEFT JOIN tbl_tour_pickup_point tdt ON dt.diem_tap_trung_id = tdt.id
    WHERE dt.B_ID = $booking_id"
)->fetch_assoc();

if (!$booking) {
    redirect(SITE_URL . '/admin/bookings.php');
}

// [Dòng 62 - 66]: Lấy dữ liệu chia sẻ doanh thu dự kiến và nhãn danh sách xe của lịch trình tương ứng.
$splits = $conn->query(
    "SELECT part_key, so_tien FROM tbl_booking_revenue_split WHERE booking_id = $booking_id ORDER BY part_key"
)->fetch_all(MYSQLI_ASSOC);

$multi_xe = $booking['schedule_id'] ? schedule_xe_list_label($conn, (int) $booking['schedule_id']) : '';

// [Dòng 68 - 78]: Định nghĩa hàm hỗ trợ sinh cấu trúc HTML dạng thẻ (badge) hiển thị trạng thái của đơn đặt hàng.
function admin_booking_status_badge(string $status): string
{
    $badges = [
        'pending' => ['bg' => '#fff3cd', 'color' => '#856404', 'text' => 'Đang chờ'],
        'confirmed' => ['bg' => '#d4edda', 'color' => '#155724', 'text' => 'Đã xác nhận'],
        'cancelled' => ['bg' => '#f8d7da', 'color' => '#721c24', 'text' => 'Đã hủy'],
        'completed' => ['bg' => '#d6eaf8', 'color' => '#1a5276', 'text' => 'Hoàn thành'],
    ];
    $badge = $badges[$status] ?? $badges['pending'];
    return "<span style='background: {$badge['bg']}; color: {$badge['color']}; padding: 6px 12px; border-radius: 20px; font-weight: 600;'>{$badge['text']}</span>";
}

// [Dòng 80 - 82]: Cấu hình tiêu đề trang quản trị, thẻ định dạng menu hiện tại và gọi file layout-start.php để khởi tạo giao diện.
$pageTitle = 'Chi tiết đơn đặt - Admin';
$adminNav = 'bookings';
require __DIR__ . '/includes/layout-start.php';
?>

            <style>
                .admin-container { max-width: 900px; margin: 0 auto; }
            </style>

            <div class="admin-container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <h1>Chi Tiết Đơn Đặt</h1>
        <a href="bookings.php" style="color: var(--primary); text-decoration: none;">← Quay lại</a>
    </div>

    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px;">
        <main>
            <div style="background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 25px; margin-bottom: 25px;">
                <h2 style="margin-bottom: 20px; font-size: 18px;">Chăm sóc &amp; trạng thái</h2>
                <form method="post">
                    <input type="hidden" name="update_booking" value="1">
                    <div style="margin-bottom: 14px;">
                        <label style="display:block;font-weight:600;margin-bottom:6px;font-size:13px;">Trạng thái đơn</label>
                        <select name="trang_thai_don" style="width:100%;max-width:280px;padding:10px;border:1px solid var(--border);border-radius:8px;">
                            <?php foreach ($allowed_don as $v): ?>
                                <option value="<?= htmlspecialchars($v, ENT_QUOTES, 'UTF-8') ?>" <?= ($booking['trang_thai_don'] ?? '') === $v ? 'selected' : '' ?>><?= htmlspecialchars($v, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div style="margin-bottom: 14px;">
                        <label style="display:block;font-weight:600;margin-bottom:6px;font-size:13px;">Thanh toán</label>
                        <select name="trang_thai_tt" style="width:100%;max-width:280px;padding:10px;border:1px solid var(--border);border-radius:8px;">
                            <?php foreach ($allowed_tt as $v): ?>
                                <option value="<?= htmlspecialchars($v, ENT_QUOTES, 'UTF-8') ?>" <?= ($booking['trang_thai_tt'] ?? '') === $v ? 'selected' : '' ?>><?= htmlspecialchars($v, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div style="margin-bottom: 14px;">
                        <label style="display:block;font-weight:600;margin-bottom:6px;font-size:13px;">Ghi chú CSKH (nội bộ)</label>
                        <textarea name="cs_ghi_chu" rows="3" style="width:100%;padding:10px;border:1px solid var(--border);border-radius:8px;"><?= htmlspecialchars((string) ($booking['cs_ghi_chu'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>
                    <button type="submit" class="btn-primary" style="padding:10px 20px;">Lưu</button>
                </form>
                <p style="margin-top:12px;font-size:12px;color:var(--text-muted);">Khi chuyển đơn sang «completed», hệ thống tự sinh bản ghi chia doanh thu (một lần).</p>
            </div>

            <div style="background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 25px; margin-bottom: 25px;">
                <h2 style="margin-bottom: 20px; font-size: 18px;">Thông Tin Đơn Đặt</h2>
                <table style="width: 100%;">
                    <tr style="border-bottom: 1px solid var(--border);">
                        <td style="padding: 12px 0; width: 30%; color: var(--text-muted);">Mã Đơn</td>
                        <td style="padding: 12px 0; font-weight: 600;"><?= sanitize($booking['ma_don']) ?></td>
                    </tr>
                    <tr style="border-bottom: 1px solid var(--border);">
                        <td style="padding: 12px 0; color: var(--text-muted);">Ngày Đặt</td>
                        <td style="padding: 12px 0;"><?= date('d/m/Y H:i', strtotime($booking['created_at'])) ?></td>
                    </tr>
                    <tr style="border-bottom: 1px solid var(--border);">
                        <td style="padding: 12px 0; color: var(--text-muted);">Trạng Thái</td>
                        <td style="padding: 12px 0;"><?= admin_booking_status_badge($booking['trang_thai_don'] ?? 'pending') ?></td>
                    </tr>
                    <tr>
                        <td style="padding: 12px 0; color: var(--text-muted);">Tổng Giá</td>
                        <td style="padding: 12px 0; font-weight: 700; color: var(--accent);"><?= formatPrice($booking['tong_tien']) ?></td>
                    </tr>
                    <?php if (!empty($booking['tien_coc']) || !empty($booking['coc_phan_tram_ap_dung'])): ?>
                        <tr>
                            <td style="padding: 12px 0; color: var(--text-muted);">Cọc / còn lại</td>
                            <td style="padding: 12px 0;">
                                <?= formatPrice($booking['tien_coc'] ?? 0) ?> (<?= htmlspecialchars((string) ($booking['coc_phan_tram_ap_dung'] ?? ''), ENT_QUOTES, 'UTF-8') ?>%) —
                                <?= formatPrice($booking['tien_con_lai'] ?? 0) ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </table>
            </div>

            <?php if ($splits !== []): ?>
            <div style="background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 25px; margin-bottom: 25px;">
                <h2 style="margin-bottom: 16px; font-size: 18px;">Chia doanh thu (dự kiến)</h2>
                <table style="width:100%;font-size:14px;">
                    <?php foreach ($splits as $sp): ?>
                        <tr style="border-bottom:1px solid var(--border);">
                            <td style="padding:8px 0;"><?= sanitize($sp['part_key']) ?></td>
                            <td style="padding:8px 0;text-align:right;font-weight:600;"><?= formatPrice($sp['so_tien']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            </div>
            <?php endif; ?>

            <div style="background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 25px; margin-bottom: 25px;">
                <h2 style="margin-bottom: 20px; font-size: 18px;">Thông Tin Khách Hàng</h2>
                <p><strong><?= sanitize($booking['Cu_Name']) ?></strong></p>
                <p><a href="mailto:<?= sanitize($booking['Cu_Email']) ?>"><?= sanitize($booking['Cu_Email']) ?></a></p>
                <p><a href="tel:<?= sanitize($booking['Cu_Phone']) ?>"><?= sanitize($booking['Cu_Phone']) ?></a></p>
            </div>

            <div style="background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 25px;">
                <h2 style="margin-bottom: 20px; font-size: 18px;">Thông Tin Tour</h2>
                <h3 style="margin: 0 0 10px 0;"><?= sanitize($booking['ten_tour']) ?></h3>
                <p style="color: var(--text-muted);">Điểm đến: <?= sanitize($booking['Dest_Name'] ?? 'N/A') ?></p>
                <?php if (!empty($booking['ngay_khai_hanh'])): ?>
                    <p>Ngày chạy: <strong><?= date('d/m/Y', strtotime($booking['ngay_khai_hanh'])) ?></strong>
                    <?php if (!empty($booking['gio_xuat_phat'])): ?> · <?= sanitize($booking['gio_xuat_phat']) ?><?php endif; ?></p>
                <?php endif; ?>
                <?php if ($multi_xe !== ''): ?>
                    <p style="font-size:14px;color:var(--text-muted);"><strong>Xe:</strong> <?= nl2br(sanitize($multi_xe)) ?></p>
                <?php elseif (!empty($booking['ten_nha_xe']) || !empty($booking['bien_so'])): ?>
                    <p style="font-size:14px;color:var(--text-muted);">Xe: <?= sanitize(trim(($booking['ten_nha_xe'] ?? '') . ($booking['bien_so'] ? ' · ' . $booking['bien_so'] : ''))) ?></p>
                <?php endif; ?>
                <?php if (!empty($booking['diem_don_chinh'])): ?>
                    <p style="font-size:13px;">Đón: <?= nl2br(sanitize($booking['diem_don_chinh'])) ?></p>
                <?php endif; ?>
                <?php if (!empty($booking['diem_tap_ten'])): ?>
                    <p style="font-size:14px;margin-top:10px;padding:10px;background:var(--bg);border-radius:8px;">
                        <strong>Điểm tập trung khách chọn:</strong> <?= sanitize($booking['diem_tap_ten']) ?>
                        <?php if (!empty($booking['diem_tap_dia_chi'])): ?><br><small><?= nl2br(sanitize($booking['diem_tap_dia_chi'])) ?></small><?php endif; ?>
                    </p>
                <?php endif; ?>
                <p style="margin-top:10px;">Người lớn: <?= (int) $booking['so_nguoi_lon'] ?> | Trẻ em: <?= (int) $booking['so_tre_em'] ?></p>
            </div>
        </main>

        <aside>
            <div style="background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 25px; position: sticky; top: 120px;">
                <h2 style="margin-bottom: 20px; font-size: 16px;">Tóm Tắt Giá</h2>
                <div style="margin-bottom: 15px; padding-bottom: 15px; border-bottom: 1px solid var(--border); font-size: 14px;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                        <span>Người lớn × <?= (int) $booking['so_nguoi_lon'] ?></span>
                        <span><?= formatPrice($booking['gia_nguoi_lon'] ?? 0) ?></span>
                    </div>
                    <?php if ((int) $booking['so_tre_em'] > 0): ?>
                        <div style="display: flex; justify-content: space-between;">
                            <span>Trẻ em × <?= (int) $booking['so_tre_em'] ?></span>
                            <span><?= formatPrice($booking['gia_tre_em'] ?? 0) ?></span>
                        </div>
                    <?php endif; ?>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 25px; font-weight: 700; font-size: 16px;">
                    <span>Tổng Cộng</span>
                    <span style="color: var(--accent);"><?= formatPrice($booking['tong_tien']) ?></span>
                </div>
                <a href="bookings.php" class="btn-outline" style="display: block; text-align: center; padding: 10px;">Danh sách đơn</a>
            </div>
        </aside>
    </div>
            </div>

<?php require __DIR__ . '/includes/layout-end.php';
