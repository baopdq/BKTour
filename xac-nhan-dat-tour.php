<?php
// [Dòng 1 - 8]: Nạp cấu hình, kết nối CSDL, lấy mã đơn hàng từ GET. Chuyển về trang danh sách tour nếu mã đơn hàng trống.
require_once __DIR__ . '/includes/config.php';

$conn = getConnection();
$ma_don = trim((string) ($_GET['ma_don'] ?? ''));

if ($ma_don === '') {
    redirect(SITE_URL . PUBLIC_DANH_SACH_TOUR);
}

// [Dòng 10 - 28]: Truy vấn thông tin chi tiết đơn đặt tour kèm kết nối (JOIN) thông tin liên quan như xe du lịch, nhà xe vận chuyển, điểm đón chính, điểm tập trung và đối tác dịch vụ tại điểm đến.
// Lấy chi tiết đơn đặt
$ma_esc = $conn->real_escape_string($ma_don);
$booking = $conn->query("SELECT dt.*, t.ten_tour, t.Tour_Image, d.Dest_Name,
                        lk.ngay_khai_hanh, lk.gio_xuat_phat, lk.diem_don_chinh,
                        x.bien_so, nx.ten_nha_xe, dtd.ten_don_vi AS doi_tac_ten,
                        tdt.ten_diem AS diem_tap_ten, tdt.dia_chi AS diem_tap_dia_chi
                        FROM tbl_booking dt
                        JOIN tbl_tour t ON dt.Tour_ID = t.Tour_ID
                        LEFT JOIN tbl_destination d ON t.Dest_ID = d.Dest_ID
                        LEFT JOIN tbl_departure_schedule lk ON dt.schedule_id = lk.id
                        LEFT JOIN tbl_vehicle x ON lk.xe_id = x.id
                        LEFT JOIN tbl_transport_provider nx ON x.nha_xe_id = nx.id
                        LEFT JOIN tbl_destination_partner dtd ON lk.doi_tac_diem_id = dtd.id
                        LEFT JOIN tbl_tour_pickup_point tdt ON dt.diem_tap_trung_id = tdt.id
                        WHERE dt.ma_don = '$ma_esc'")->fetch_assoc();

if (!$booking) {
    redirect(SITE_URL . PUBLIC_DANH_SACH_TOUR);
}

// [Dòng 30 - 32]: Định cấu trúc tiêu đề trang xác nhận đơn đặt và nạp header.php.
$pageTitle = "Xác Nhận Đơn Đặt";
require __DIR__ . '/includes/header.php';
?>

<div class="container" style="margin-top: 100px; margin-bottom: 100px;">
    <div style="max-width: 700px; margin: 0 auto;">
        <?php
// [Dòng 34 - 42]: Hiển thị thông báo (nếu có) liên quan đến tiến trình thanh toán qua VNPAY lưu trong session và thực hiện xóa biến thông báo.
if (!empty($_SESSION['vnpay_notice'])): ?>
            <div style="background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 14px; border-radius: var(--radius); margin-bottom: 20px;">
                <?= htmlspecialchars($_SESSION['vnpay_notice'], ENT_QUOTES, 'UTF-8') ?>
                <?php unset($_SESSION['vnpay_notice']); ?>
            </div>
        <?php endif; ?>

        <?php
// [Dòng 44 - 55]: Hiển thị thẻ thông báo lớn (Thành công) báo hiệu đơn đặt chỗ của khách đã được tiếp nhận thành công.
?>
<!-- Success Card -->
        <?php
        $isPaid = ($booking['trang_thai_tt'] ?? '') === 'da_coc' || ($booking['trang_thai_tt'] ?? '') === 'da_thanh_toan';
        ?>
        <div style="background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%); border: 2px solid #28a745; border-radius: var(--radius); padding: 40px; text-align: center; margin-bottom: 40px;">
            <div style="font-size: 60px; margin-bottom: 15px;">✓</div>
            <h1 style="color: #155724; margin-bottom: 10px; font-size: 28px;">
                <?= $isPaid ? 'Thanh Toán Cọc Thành Công!' : 'Đặt Tour Thành Công!' ?>
            </h1>
            <p style="color: #155724; font-size: 16px; margin: 0;">
                <?= $isPaid ? 'Giao dịch thanh toán cọc đã được ghi nhận thành công' : 'Cảm ơn bạn đã đặt tour với chúng tôi' ?>
            </p>
        </div>

        <?php
// [Dòng 58 - 74]: Khối hiển thị chi tiết mã đơn hàng đặt tour và thời gian gửi đơn của khách.
?>
<!-- Booking Details -->
        <div style="background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 30px; margin-bottom: 30px;">
            <h2 style="margin-bottom: 25px; font-size: 20px;">Chi Tiết Đơn Đặt</h2>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 25px; padding-bottom: 25px; border-bottom: 1px solid var(--border);">
                <div>
                    <label style="color: var(--text-muted); font-size: 13px; text-transform: uppercase;">Mã Đơn</label>
                    <p style="font-weight: 700; font-size: 18px; color: var(--primary); margin: 8px 0;">
                        <?= sanitize($booking['ma_don']) ?>
                    </p>
                </div>
                <div>
                    <label style="color: var(--text-muted); font-size: 13px; text-transform: uppercase;">Ngày Đặt</label>
                    <p style="font-weight: 600; margin: 8px 0;">
                        <?= date('d/m/Y H:i', strtotime($booking['created_at'])) ?>
                    </p>
                </div>
            </div>

            <div style="margin-bottom: 25px;">
                <?php
// [Dòng 76 - 107]: Hiển thị thông tin hành trình tour du lịch đã chọn: Tên tour, điểm đến, ngày giờ chạy, thông tin xe đón khách, điểm tập trung chính và đối tác điểm đến phối hợp.
?>
<h3 style="margin-bottom: 15px; font-size: 16px;">Tour Đã Đặt</h3>
                <div style="background: var(--bg); padding: 15px; border-radius: var(--radius);">
                    <p style="font-weight: 600; margin: 0 0 8px 0;">
                        📍 <?= sanitize($booking['ten_tour']) ?>
                    </p>
                    <p style="margin: 0; color: var(--text-muted); font-size: 14px;">
                        Điểm đến: <?= sanitize($booking['Dest_Name'] ?? 'N/A') ?>
                    </p>
                    <?php if (!empty($booking['ngay_khai_hanh'])): ?>
                        <p style="margin: 10px 0 0; font-size: 14px; color: var(--text);">
                            Ngày chạy: <strong><?= date('d/m/Y', strtotime($booking['ngay_khai_hanh'])) ?></strong>
                            <?php if (!empty($booking['gio_xuat_phat'])): ?> · <?= sanitize($booking['gio_xuat_phat']) ?><?php endif; ?>
                        </p>
                    <?php endif; ?>
                    <?php if (!empty($booking['ten_nha_xe']) || !empty($booking['bien_so'])): ?>
                        <p style="margin: 6px 0 0; font-size: 14px; color: var(--text-muted);">
                            Xe: <?= sanitize(trim(($booking['ten_nha_xe'] ?? '') . ($booking['bien_so'] ? ' · ' . $booking['bien_so'] : ''))) ?>
                        </p>
                    <?php endif; ?>
                    <?php if (!empty($booking['diem_don_chinh'])): ?>
                        <p style="margin: 6px 0 0; font-size: 13px; color: var(--text-muted);">Đón: <?= nl2br(sanitize($booking['diem_don_chinh'])) ?></p>
                    <?php endif; ?>
                    <?php if (!empty($booking['diem_tap_ten'])): ?>
                        <p style="margin: 10px 0 0; font-size: 14px;"><strong>Điểm tập trung:</strong> <?= sanitize($booking['diem_tap_ten']) ?>
                        <?php if (!empty($booking['diem_tap_dia_chi'])): ?><br><span style="font-size:13px;color:var(--text-muted);"><?= nl2br(sanitize($booking['diem_tap_dia_chi'])) ?></span><?php endif; ?></p>
                    <?php endif; ?>
                    <?php if (!empty($booking['doi_tac_ten'])): ?>
                        <p style="margin: 6px 0 0; font-size: 13px; color: var(--text-muted);">Đối tác điểm: <?= sanitize($booking['doi_tac_ten']) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <?php
// [Dòng 109 - 119]: Hiển thị số lượng vé đăng ký phân tách theo nhóm người lớn và trẻ em.
?>
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <div>
                    <label style="color: var(--text-muted); font-size: 13px;">Người Lớn</label>
                    <p style="font-weight: 600; margin: 6px 0;"><?= $booking['so_nguoi_lon'] ?> người</p>
                </div>
                <div>
                    <label style="color: var(--text-muted); font-size: 13px;">Trẻ Em</label>
                    <p style="font-weight: 600; margin: 6px 0;"><?= $booking['so_tre_em'] ?> người</p>
                </div>
            </div>
        </div>

        <?php
// [Dòng 122 - 150]: Bảng tóm tắt giá vé chi tiết (giá nhân số người), tổng tiền hóa đơn, phần trăm tiền đặt cọc cần đóng và số tiền còn lại sau cọc.
?>
<!-- Price Summary -->
        <div style="background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 30px; margin-bottom: 30px;">
            <h2 style="margin-bottom: 20px; font-size: 16px;">Tóm Tắt Giá</h2>

            <div style="margin-bottom: 15px; padding-bottom: 15px; border-bottom: 1px solid var(--border);">
                <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                    <span>Giá người lớn × <?= $booking['so_nguoi_lon'] ?></span>
                    <span><?= formatPrice($booking['gia_nguoi_lon'] ?? 0) ?></span>
                </div>
                <?php if ($booking['so_tre_em'] > 0): ?>
                    <div style="display: flex; justify-content: space-between;">
                        <span>Giá trẻ em × <?= $booking['so_tre_em'] ?></span>
                        <span><?= formatPrice($booking['gia_tre_em'] ?? 0) ?></span>
                    </div>
                <?php endif; ?>
            </div>

            <div style="display: flex; justify-content: space-between; align-items: center; font-weight: 700; font-size: 18px;">
                <span>Tổng Cộng</span>
                <span style="color: var(--accent);">
                    <?= formatPrice($booking['tong_tien']) ?>
                </span>
            </div>
            <?php if (!empty($booking['tien_coc'])): ?>
            <div style="margin-top:14px;padding-top:14px;border-top:1px solid var(--border);font-size:14px;">
                <div style="display:flex;justify-content:space-between;"><span>Đặt cọc (<?= htmlspecialchars((string) ($booking['coc_phan_tram_ap_dung'] ?? ''), ENT_QUOTES, 'UTF-8') ?>%)</span><span><?= formatPrice($booking['tien_coc']) ?></span></div>
                <div style="display:flex;justify-content:space-between;color:var(--text-muted);margin-top:6px;"><span>Còn lại</span><span><?= formatPrice($booking['tien_con_lai'] ?? 0) ?></span></div>
            </div>
            <?php endif; ?>
        </div>

        <?php
// [Dòng 152 - 162]: Khối yêu cầu thanh toán cọc: Hiển thị nếu trạng thái đơn là chưa thanh toán và có yêu cầu cọc; đính kèm nút bấm dẫn tới trang thanh toán cọc VNPAY.
if ($booking['trang_thai_tt'] === 'chua_thanh_toan' && !empty($booking['tien_coc'])): ?>
            <div style="background: #fff3cd; border: 1px solid #ffeeba; border-radius: var(--radius); padding: 25px; margin-bottom: 30px; text-align: center;">
                <h3 style="margin-bottom: 12px; color: #856404; font-size: 16px; font-weight: 700;">Yêu Cầu Thanh Toán Đặt Cọc</h3>
                <p style="color: #856404; font-size: 14px; margin-bottom: 16px; line-height: 1.5;">
                    Đơn đặt tour của bạn yêu cầu thanh toán đặt cọc <strong><?= formatPrice($booking['tien_coc']) ?></strong> để chính thức giữ chỗ.
                </p>
                <a href="thanh-toan-coc-vnpay.php?ma_don=<?= urlencode($booking['ma_don']) ?>&return=xac_nhan" class="btn-primary" style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 24px; text-decoration: none; font-weight: bold; border-radius: var(--radius-sm);">
                    <i class="fas fa-credit-card"></i> Thanh Toán Cọc Qua VNPAY
                </a>
            </div>
        <?php endif; ?>

        <?php
// [Dòng 165 - 172]: Khối chỉ dẫn các bước tiếp theo (xác nhận trong 24 giờ, kiểm tra liên hệ và hoàn tất thanh toán) để khách hàng an tâm.
?>
<!-- Next Steps -->
        <div style="background: #e7f3ff; border: 1px solid #b3d9ff; border-radius: var(--radius); padding: 25px; margin-bottom: 30px;">
            <h3 style="margin-bottom: 15px; color: #0056b3; font-size: 16px;">Bước Tiếp Theo</h3>
            <ol style="margin: 0; padding-left: 20px; color: #0056b3;">
                <li style="margin-bottom: 10px;">Chúng tôi sẽ liên hệ with bạn để xác nhận đơn đặt trong 24 giờ</li>
                <li style="margin-bottom: 10px;">Vui lòng kiểm tra email hoặc sms để nhận thông báo</li>
                <li>Hoàn thành thanh toán để hoàn tất đặt tour</li>
            </ol>
        </div>

        <?php
// [Dòng 175 - 182]: Các nút bấm chuyển hướng nhanh hỗ trợ khách hàng về trang quản lý đơn đặt của tôi hoặc quay lại trang chủ khám phá tour khác.
?>
<!-- Action Buttons -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
            <a href="dat-tour-cua-toi.php" class="btn-primary" style="display: block; text-align: center; padding: 12px;">
                Xem Đơn Của Tôi
            </a>
            <a href="danh-sach-tour.php" class="btn-outline" style="display: block; text-align: center; padding: 12px;">
                Khám Phá Tour Khác
            </a>
        </div>

        <?php
// [Dòng 185 - 189]: Khối thông tin liên hệ trợ giúp nhanh (Hotline và Email hỗ trợ kỹ thuật/đặt dịch vụ) hiển thị ở cuối thẻ xác nhận.
?>
<!-- Contact Info -->
        <div style="background: var(--bg); padding: 20px; border-radius: var(--radius); margin-top: 30px; text-align: center; color: var(--text-muted); font-size: 14px;">
            <p style="margin: 0 0 8px 0;">Cần hỗ trợ? Liên hệ với chúng tôi</p>
            <p style="margin: 0;">📞 Hotline: (84+) 123 456 789 | 📧 Email: info@dulichtaynam.vn</p>
        </div>
    </div>
</div>

<?php // [Dòng 192 - 193]: Nhúng footer giao diện và ngắt kết nối cơ sở dữ liệu MySQL.
require __DIR__ . '/includes/footer.php'; $conn->close(); ?>
