<?php
// [Dòng 1 - 10]: Nạp các tệp cấu hình và tài liệu tour, kiểm tra trạng thái đăng nhập của người dùng và nhận mã số định danh đơn hàng ('id').
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/tour_documents.php';

if (!isLoggedIn()) {
    redirect(SITE_URL . '/dang-nhap.php');
}

$conn = getConnection();
$user_id = $_SESSION['user_id'];
$booking_id = intval($_GET['id'] ?? 0);

// [Dòng 13 - 33]: Thực hiện truy vấn JOIN lấy thông tin chi tiết đơn hàng, bao gồm: tên tour, ảnh, ngày xuất phát, biển số xe/nhà xe, đối tác điểm đến, địa điểm tập trung và khách hàng.
$query = "SELECT dt.*, t.ten_tour, t.Tour_Image, d.Dest_Name, c.Cu_Name, c.Cu_Email, c.Cu_Phone,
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
          WHERE dt.B_ID = $booking_id";

$booking = $conn->query($query)->fetch_assoc();

if (!$booking) {
    redirect(SITE_URL . '/dat-tour-cua-toi.php');
}

// [Dòng 36 - 52]: Tự động tính toán lại số tiền đặt cọc cần thanh toán (và số tiền còn lại) của tour nếu đơn hàng chưa thanh toán và số tiền cọc chưa được thiết lập.
if ((int) ($booking['tien_coc'] ?? 0) <= 0 && (float) ($booking['tong_tien'] ?? 0) > 0 && ($booking['trang_thai_tt'] ?? '') === 'chua_thanh_toan') {
    $tour_id = (int) $booking['Tour_ID'];
    $tour = $conn->query("SELECT * FROM tbl_tour WHERE Tour_ID = $tour_id")->fetch_assoc();
    if ($tour) {
        $dep = booking_compute_deposit_amounts($conn, $tour, (float) $booking['tong_tien']);
        $coc = (int) $dep['coc'];
        $con_lai = (int) $dep['con_lai'];
        $pct = (float) $dep['pct'];
        
        $bid = (int) $booking['B_ID'];
        $conn->query("UPDATE tbl_booking SET tien_coc = $coc, tien_con_lai = $con_lai, coc_phan_tram_ap_dung = $pct WHERE B_ID = $bid");
        
        $booking['tien_coc'] = $coc;
        $booking['tien_con_lai'] = $con_lai;
        $booking['coc_phan_tram_ap_dung'] = $pct;
    }
}

// [Dòng 55 - 57]: Kiểm tra phân quyền truy cập đơn hàng: Chỉ cho phép chính chủ sở hữu đơn hàng hoặc tài khoản quản trị (admin) xem chi tiết.
if ($booking['Cu_ID'] != $user_id && $_SESSION['role'] !== 'admin') {
    redirect(SITE_URL . '/dat-tour-cua-toi.php');
}

// [Dòng 59 - 68]: Kiểm tra quyền được viết đánh giá phản hồi cho tour (chỉ khả dụng sau khi hoàn thành chuyến đi và chưa gửi đánh giá trước đó). Nạp danh sách tài liệu và tiêu đề trang.
$multi_xe = !empty($booking['schedule_id']) ? schedule_xe_list_label($conn, (int) $booking['schedule_id']) : '';
$rv_chk = $conn->query('SELECT id FROM tbl_tour_review WHERE B_ID = ' . $booking_id . ' LIMIT 1');
$has_review = $rv_chk && $rv_chk->num_rows > 0;
$ngay_ok = empty($booking['ngay_khai_hanh']) || strtotime($booking['ngay_khai_hanh']) <= strtotime('today');
$can_review = ($booking['trang_thai_don'] ?? '') === 'completed' && !$has_review && $ngay_ok && (int) $booking['Cu_ID'] === (int) $user_id;

$docRegistry = tour_documents_for_booking((int) $booking['Cu_ID']);

$pageTitle = "Chi Tiết Đơn Đặt - " . $booking['ma_don'];
require __DIR__ . '/includes/header.php';

// [Dòng 70 - 79]: Hàm định dạng màu sắc và nhãn hiển thị trạng thái đơn đặt (Đang chờ, Đã xác nhận, Đã hủy, Hoàn thành).
function getStatusBadge($status) {
    $badges = [
        'pending' => ['bg' => '#fff3cd', 'color' => '#856404', 'text' => 'Đang chờ'],
        'confirmed' => ['bg' => '#d4edda', 'color' => '#155724', 'text' => 'Đã xác nhận'],
        'cancelled' => ['bg' => '#f8d7da', 'color' => '#721c24', 'text' => 'Đã hủy'],
        'completed' => ['bg' => '#d6eaf8', 'color' => '#1a5276', 'text' => 'Hoàn thành'],
    ];
    $badge = $badges[$status] ?? $badges['pending'];
    return "<span style='background: {$badge['bg']}; color: {$badge['color']}; padding: 6px 12px; border-radius: 20px; font-weight: 600;'>{$badge['text']}</span>";
}

// [Dòng 81 - 89]: Hàm định dạng nhãn trạng thái thanh toán (Chưa thanh toán, Đã đặt cọc, Đã thanh toán).
function getPaymentBadge($status) {
    $badges = [
        'chua_thanh_toan' => ['bg' => '#fff3cd', 'color' => '#856404', 'text' => 'Chưa thanh toán'],
        'da_coc' => ['bg' => '#e8daef', 'color' => '#6c3483', 'text' => 'Đã đặt cọc'],
        'da_thanh_toan' => ['bg' => '#d4edda', 'color' => '#155724', 'text' => 'Đã thanh toán'],
    ];
    $badge = $badges[$status] ?? $badges['chua_thanh_toan'];
    return "<span style='background: {$badge['bg']}; color: {$badge['color']}; padding: 6px 12px; border-radius: 20px; font-weight: 600;'>{$badge['text']}</span>";
}
?>

<!-- [Dòng 92 - 110]: Khối container chứa giao diện xem chi tiết đơn đặt và các thông báo phản hồi thanh toán thành công/thất bại (nếu có). -->
<div class="container" style="margin-top: 100px; margin-bottom: 100px;">
    <div style="max-width: 1100px; margin: 0 auto;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
            <h1>Chi Tiết Đơn Đặt</h1>
            <a href="dat-tour-cua-toi.php" style="color: var(--primary); text-decoration: none;">← Quay lại</a>
        </div>

        <?php if (!empty($_SESSION['vnpay_notice'])): ?>
            <div style="background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 12px 16px; border-radius: var(--radius); margin-bottom: 20px;">
                <?= htmlspecialchars($_SESSION['vnpay_notice'], ENT_QUOTES, 'UTF-8') ?>
                <?php unset($_SESSION['vnpay_notice']); ?>
            </div>
        <?php endif; ?>
        <?php if (isset($_GET['coc_paid'])): ?>
            <div style="background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 12px 16px; border-radius: var(--radius); margin-bottom: 20px;">
                ✓ Thanh toán đặt cọc thành công! Giao dịch của bạn đã được ghi nhận.
            </div>
        <?php endif; ?>

        <!-- [Dòng 111 - 283]: Bố cục lưới hiển thị thông tin chính ở cột trái và tóm tắt giá/các nút chức năng thanh toán ở cột phải. -->
        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px;">
            <!-- Chi tiết chính -->
            <div>
                <!-- Thông tin đơn -->
                <div style="background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 25px; margin-bottom: 25px;">
                    <h2 style="margin-bottom: 20px; font-size: 20px;">Thông Tin Đơn</h2>
                    
                    <table style="width: 100%;">
                        <tr style="border-bottom: 1px solid var(--border);">
                            <td style="padding: 12px 0; width: 35%; color: var(--text-muted);">Mã Đơn</td>
                            <td style="padding: 12px 0; font-weight: 600;"><?= sanitize($booking['ma_don']) ?></td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border);">
                            <td style="padding: 12px 0; color: var(--text-muted);">Ngày Đặt</td>
                            <td style="padding: 12px 0;"><?= date('d/m/Y H:i', strtotime($booking['created_at'])) ?></td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border);">
                            <td style="padding: 12px 0; color: var(--text-muted);">Trạng Thái</td>
                            <td style="padding: 12px 0;"><?= getStatusBadge($booking['trang_thai_don']) ?></td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border);">
                            <td style="padding: 12px 0; color: var(--text-muted);">Thanh Toán</td>
                            <td style="padding: 12px 0;"><?= getPaymentBadge($booking['trang_thai_tt']) ?></td>
                        </tr>
                        <?php if (!empty($booking['tien_coc'])): ?>
                        <tr>
                            <td style="padding: 12px 0; color: var(--text-muted);">Cọc / còn lại</td>
                            <td style="padding: 12px 0;"><?= formatPrice($booking['tien_coc']) ?> / <?= formatPrice($booking['tien_con_lai'] ?? 0) ?></td>
                        </tr>
                        <?php endif; ?>
                    </table>
                </div>

                <!-- Thông tin khách hàng -->
                <div style="background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 25px; margin-bottom: 25px;">
                    <h2 style="margin-bottom: 20px; font-size: 20px;">Thông Tin Khách Hàng</h2>
                    
                    <div style="margin-bottom: 16px;">
                        <label style="color: var(--text-muted); font-size: 14px;">Họ Tên</label>
                        <p style="font-weight: 600; margin: 6px 0;"><?= sanitize($booking['Cu_Name']) ?></p>
                    </div>
                    
                    <div style="margin-bottom: 16px;">
                        <label style="color: var(--text-muted); font-size: 14px;">Email</label>
                        <p style="margin: 6px 0;"><?= sanitize($booking['Cu_Email']) ?></p>
                    </div>
                    
                    <div style="margin-bottom: 16px;">
                        <label style="color: var(--text-muted); font-size: 14px;">Số Điện Thoại</label>
                        <p style="margin: 6px 0;"><?= sanitize($booking['Cu_Phone']) ?></p>
                    </div>
                </div>

                <!-- Thông tin tour -->
                <div style="background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 25px;">
                    <h2 style="margin-bottom: 20px; font-size: 20px;">Thông Tin Tour</h2>
                    
                    <div style="margin-bottom: 16px;">
                        <label style="color: var(--text-muted); font-size: 14px;">Tên Tour</label>
                        <p style="font-weight: 600; margin: 6px 0;"><?= sanitize($booking['ten_tour']) ?></p>
                    </div>
                    
                    <div style="margin-bottom: 16px;">
                        <label style="color: var(--text-muted); font-size: 14px;">Điểm Đến</label>
                        <p style="margin: 6px 0;"><?= sanitize($booking['Dest_Name'] ?? 'N/A') ?></p>
                    </div>

                    <?php if (!empty($booking['ngay_khai_hanh'])): ?>
                        <div style="margin-bottom: 16px; padding: 14px; background: var(--bg); border-radius: var(--radius-sm); font-size: 14px; line-height: 1.6;">
                            <strong>Lịch &amp; vận chuyển</strong>
                            <p style="margin: 8px 0 0;">Ngày chạy: <?= date('d/m/Y', strtotime($booking['ngay_khai_hanh'])) ?><?php if (!empty($booking['gio_xuat_phat'])): ?> · <?= sanitize($booking['gio_xuat_phat']) ?><?php endif; ?></p>
                            <?php if ($multi_xe !== ''): ?>
                                <p style="margin: 4px 0 0;">Xe: <?= nl2br(sanitize($multi_xe)) ?></p>
                            <?php elseif (!empty($booking['ten_nha_xe']) || !empty($booking['bien_so'])): ?>
                                <p style="margin: 4px 0 0;">Xe: <?= sanitize(trim(($booking['ten_nha_xe'] ?? '') . ($booking['bien_so'] ? ' · ' . $booking['bien_so'] : ''))) ?><?php if (!empty($booking['xe_so_ghe'])): ?> (<?= (int) $booking['xe_so_ghe'] ?> chỗ)<?php endif; ?></p>
                            <?php endif; ?>
                            <?php if (!empty($booking['diem_don_chinh'])): ?>
                                <p style="margin: 4px 0 0;">Đón: <?= nl2br(sanitize($booking['diem_don_chinh'])) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($booking['diem_tap_ten'])): ?>
                                <p style="margin: 8px 0 0;"><strong>Điểm tập trung:</strong> <?= sanitize($booking['diem_tap_ten']) ?>
                                <?php if (!empty($booking['diem_tap_dia_chi'])): ?><br><small><?= nl2br(sanitize($booking['diem_tap_dia_chi'])) ?></small><?php endif; ?></p>
                            <?php endif; ?>
                            <?php if (!empty($booking['doi_tac_ten'])): ?>
                                <p style="margin: 4px 0 0;">Đối tác điểm: <?= sanitize($booking['doi_tac_ten']) ?><?php if (!empty($booking['doi_tac_phone'])): ?> · <?= sanitize($booking['doi_tac_phone']) ?><?php endif; ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    
                    <div style="margin-bottom: 16px;">
                        <label style="color: var(--text-muted); font-size: 14px;">Người Lớn</label>
                        <p style="margin: 6px 0;"><?= $booking['so_nguoi_lon'] ?> người</p>
                    </div>
                    
                    <div>
                        <label style="color: var(--text-muted); font-size: 14px;">Trẻ Em</label>
                        <p style="margin: 6px 0;"><?= $booking['so_tre_em'] ?> người</p>
                    </div>
                </div>

                <?php if ($docRegistry !== []): ?>
                <div style="background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 25px; margin-top: 25px;">
                    <h2 style="margin-bottom: 8px; font-size: 20px;">Giấy tờ &amp; hợp đồng</h2>
                    <p style="color: var(--text-muted); font-size: 14px; margin-bottom: 16px; line-height: 1.6;">
                        Hợp đồng, phiếu xác nhận, biên nhận và các mẫu giấy tờ kèm đơn (<?= count($docRegistry) ?> mẫu).
                    </p>
                    <a href="<?= htmlspecialchars(tour_documents_order_page_url($booking_id), ENT_QUOTES, 'UTF-8') ?>" class="btn-primary" style="display: inline-flex; padding: 10px 20px;">
                        <i class="fas fa-file-contract"></i> Xem tất cả văn bản
                    </a>
                </div>
                <?php endif; ?>
            </div>

            <!-- Sidebar - Tóm tắt giá -->
            <div>
                <div style="background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 25px; position: sticky; top: 120px;">
                    <h2 style="margin-bottom: 20px; font-size: 18px;">Tóm Tắt Giá</h2>
                    
                    <div style="margin-bottom: 15px; padding-bottom: 15px; border-bottom: 1px solid var(--border);">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                            <span>Người lớn × <?= $booking['so_nguoi_lon'] ?></span>
                            <span><?= formatPrice($booking['gia_nguoi_lon'] ?? 0) ?></span>
                        </div>
                        <?php if ($booking['so_tre_em'] > 0): ?>
                            <div style="display: flex; justify-content: space-between;">
                                <span>Trẻ em × <?= $booking['so_tre_em'] ?></span>
                                <span><?= formatPrice($booking['gia_tre_em'] ?? 0) ?></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div style="display: flex; justify-content: space-between; margin-bottom: 20px;">
                        <strong>Tổng Cộng</strong>
                        <strong style="font-size: 20px; color: var(--accent);">
                            <?= formatPrice($booking['tong_tien']) ?>
                        </strong>
                    </div>

                    <?php if ($can_review): ?>
                        <a href="danh-gia-tour.php?booking_id=<?= (int) $booking_id ?>" class="btn-primary" style="display:block;text-align:center;padding:12px;margin-bottom:12px;">Đánh giá tour</a>
                    <?php endif; ?>

                    <?php if ($booking['trang_thai_tt'] === 'chua_thanh_toan' && $booking['trang_thai_don'] === 'confirmed'): ?>
                        <a href="thanh-toan-coc-vnpay.php?ma_don=<?= urlencode($booking['ma_don']) ?>&return=don" class="btn-primary" style="display: block; text-align: center; width: 100%; padding: 12px; text-decoration: none; font-weight: bold; border-radius: var(--radius-sm);">
                            Thanh Toán Ngay
                        </a>
                    <?php elseif ($booking['trang_thai_don'] === 'pending'): ?>
                        <div style="background: var(--bg); padding: 15px; border-radius: var(--radius); text-align: center; color: var(--text-muted);">
                            Đang chờ xác nhận từ admin
                        </div>
                    <?php elseif ($booking['trang_thai_don'] === 'cancelled'): ?>
                        <div style="background: #f8d7da; padding: 15px; border-radius: var(--radius); text-align: center; color: #721c24;">
                            Đơn này đã bị hủy
                        </div>
                    <?php elseif ($booking['trang_thai_tt'] === 'da_thanh_toan'): ?>
                        <div style="background: #d4edda; padding: 15px; border-radius: var(--radius); text-align: center; color: #155724;">
                            ✓ Đã thanh toán đủ
                        </div>
                    <?php elseif ($booking['trang_thai_tt'] === 'da_coc'): ?>
                        <div style="background: #e8daef; padding: 15px; border-radius: var(--radius); text-align: center; color: #6c3483;">
                            Đã đặt cọc — vui lòng hoàn tất phần còn lại theo hướng dẫn
                        </div>
                    <?php else: ?>
                        <div style="background: var(--bg); padding: 15px; border-radius: var(--radius); text-align: center; color: var(--text-muted);">
                            <?php
                            $ttp = (string) ($booking['trang_thai_tt'] ?? 'chua_thanh_toan');
                            echo $ttp === 'chua_thanh_toan' ? 'Chưa thanh toán' : htmlspecialchars($ttp, ENT_QUOTES, 'UTF-8');
                            ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// [Dòng 287 - 287]: Nạp tệp footer hệ thống và đóng kết nối cơ sở dữ liệu.
require __DIR__ . '/includes/footer.php';
$conn->close();
?>

