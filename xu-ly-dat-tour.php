<?php
// [Dòng 1 - 6]: Nạp tệp cấu hình chính và xác minh người dùng đã đăng nhập vào hệ thống chưa.
require_once __DIR__ . '/includes/config.php';

if (!isLoggedIn()) {
    redirect(SITE_URL . '/dang-nhap.php');
}

// [Dòng 7 - 17]: Thiết lập kết nối cơ sở dữ liệu và lấy thông tin ID tour, ID lịch trình cùng số lượng hành khách gửi lên.
$conn = getConnection();

$tour_id = (int) ($_POST['tour_id'] ?? $_GET['tour_id'] ?? 0);
$schedule_id = (int) ($_POST['schedule_id'] ?? $_GET['schedule_id'] ?? 0);
$qty_adult = (int) ($_POST['qty_adult'] ?? $_GET['qty_adult'] ?? 1);
$qty_child = (int) ($_POST['qty_child'] ?? $_GET['qty_child'] ?? 0);

if ($tour_id === 0 || $schedule_id === 0) {
    redirect(SITE_URL . PUBLIC_DANH_SACH_TOUR);
}

// [Dòng 18 - 21]: Truy vấn thông tin của tour du lịch được chọn và kiểm tra sự tồn tại trong cơ sở dữ liệu.
$tour = $conn->query("SELECT * FROM tbl_tour WHERE Tour_ID = $tour_id")->fetch_assoc();
if (!$tour) {
    redirect(SITE_URL . PUBLIC_DANH_SACH_TOUR);
}

// [Dòng 23 - 36]: Truy vấn thông tin chi tiết của lịch khởi hành đã chọn kèm các thông tin liên kết (xe chạy, nhà xe vận chuyển, đối tác dịch vụ tại điểm đến) và đảm bảo lịch này chưa chốt.
$schedule = $conn->query("SELECT lk.*, x.bien_so, x.so_ghe AS xe_so_ghe, x.ten_loai_xe AS xe_loai,
    nx.ten_nha_xe,
    dtd.ten_don_vi AS doi_tac_ten, dtd.nguoi_lien_he AS doi_tac_lh, dtd.dien_thoai AS doi_tac_phone
    FROM tbl_departure_schedule lk
    LEFT JOIN tbl_vehicle x ON lk.xe_id = x.id
    LEFT JOIN tbl_transport_provider nx ON x.nha_xe_id = nx.id
    LEFT JOIN tbl_destination_partner dtd ON lk.doi_tac_diem_id = dtd.id
    WHERE lk.id = $schedule_id AND lk.tour_id = $tour_id
      AND COALESCE(lk.da_chot, 0) = 0
      AND lk.ngay_khai_hanh > CURDATE()")->fetch_assoc();
if (!$schedule) {
    redirect(SITE_URL . PUBLIC_CHI_TIET_TOUR . '?id=' . $tour_id);
}

// [Dòng 37 - 41]: Truy vấn thông tin tài khoản khách hàng hiện tại từ cơ sở dữ liệu và tính toán tổng số lượng vé đăng ký.
$customer = $conn->query('SELECT * FROM tbl_customer WHERE Cu_ID = ' . (int) $_SESSION['user_id'])->fetch_assoc();

$qty_adult = max(1, $qty_adult);
$qty_child = max(0, $qty_child);
$passengers = $qty_adult + $qty_child;

// [Dòng 43 - 45]: Tính toán tổng chi phí của đơn đặt và số tiền đặt cọc cần thanh toán trước dựa trên thiết lập của hệ thống.
$total_price = ($tour['Price_Adult'] * $qty_adult) + ($tour['Price_Child'] * $qty_child);
$dep = booking_compute_deposit_amounts($conn, $tour, (float) $total_price);

// [Dòng 46 - 53]: Truy vấn số lượng ghế còn trống thực tế trên lịch khởi hành và kiểm tra số lượng điểm tập trung đón khách của tour.
$cho_hien_tai = schedule_total_cho_con($conn, $schedule_id);
$xe_nhan_label = schedule_xe_list_label($conn, $schedule_id);
if ($xe_nhan_label === '' && !empty($schedule['ten_nha_xe'])) {
    $xe_nhan_label = trim(($schedule['ten_nha_xe'] ?? '') . ($schedule['bien_so'] ? ' · ' . $schedule['bien_so'] : ''));
}

// [Dòng 54 - 59]: Kiểm tra và tạo cảnh báo nếu số lượng khách đặt vượt quá số ghế còn lại của xe.
$pickupCount = (int) ($conn->query("SELECT COUNT(*) c FROM tbl_tour_pickup_point WHERE tour_id = $tour_id")->fetch_assoc()['c'] ?? 0);

$error = '';
$seat_warning = '';
if ($passengers > $cho_hien_tai) {
    $seat_warning = 'Số khách (' . $passengers . ') lớn hơn số chỗ còn hiển thị (' . $cho_hien_tai . '). Khi gửi đơn, hệ thống sẽ cố gắng bổ sung xe cùng nhà xe nếu còn xe trống; nếu vẫn không đủ chỗ, đơn sẽ không được tạo.';
}

// [Dòng 60 - 124]: Xử lý đặt tour khi người dùng gửi form (POST): Thực hiện giao dịch database transaction, khóa dòng lịch để tránh tranh chấp, thử tự động bổ sung xe nếu thiếu chỗ, xác thực captcha, tạo mã đơn hàng, chèn dữ liệu vào bảng tbl_booking, giảm số lượng chỗ trống và chuyển hướng trang.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    departure_schedule_apply_auto_chot($conn);

    $capErr = '';
    $conn->begin_transaction();
    try {
        $conn->query("SELECT id FROM tbl_departure_schedule WHERE id = $schedule_id AND tour_id = $tour_id FOR UPDATE");
        $live = $conn->query(
            "SELECT id, COALESCE(da_chot, 0) AS da_chot FROM tbl_departure_schedule
             WHERE id = $schedule_id AND tour_id = $tour_id AND COALESCE(da_chot, 0) = 0 AND ngay_khai_hanh > CURDATE()"
        )->fetch_assoc();
        if (!$live || (int) $live['da_chot'] !== 0) {
            throw new RuntimeException('Lịch này đã chốt hoặc không còn mở đặt chỗ. Vui lòng chọn ngày khác.');
        }

        schedule_try_expand_fleet_for_passengers($conn, $schedule_id, $passengers);
        $avail = schedule_total_cho_con($conn, $schedule_id);
        if ($passengers > $avail) {
            throw new RuntimeException('Không đủ chỗ sau khi cố gắng bổ sung xe (' . $avail . ' chỗ còn). Vui lòng giảm số khách hoặc chọn ngày khác.');
        }

        if (!captcha_verify($_POST['captcha'] ?? null)) {
            throw new RuntimeException('__CAPTCHA__');
        }

        $ma_don = 'DT-' . time();
        $ghi_chu_raw = (string) ($_POST['ghi_chu'] ?? '');
        $ghi_chu = $conn->real_escape_string(trim(strip_tags($ghi_chu_raw)));
        $ngay_dat = date('Y-m-d H:i:s');
        $pa = (float) $tour['Price_Adult'];
        $pc = (float) $tour['Price_Child'];
        $uid = (int) $_SESSION['user_id'];
        $coc = (int) $dep['coc'];
        $conlai = (int) $dep['con_lai'];
        $pct = (float) $dep['pct'];

        $ins = "INSERT INTO tbl_booking
            (ma_don, Cu_ID, Tour_ID, schedule_id, so_nguoi_lon, so_tre_em, tong_tien, tien_coc, tien_con_lai, coc_phan_tram_ap_dung,
             gia_nguoi_lon, gia_tre_em, ghi_chu, trang_thai_don, trang_thai_tt, created_at)
            VALUES
            ('$ma_don', $uid, $tour_id, $schedule_id, $qty_adult, $qty_child, $total_price, $coc, $conlai, $pct,
             $pa, $pc, '$ghi_chu', 'pending', 'chua_thanh_toan', '$ngay_dat')";
        if (!$conn->query($ins)) {
            throw new RuntimeException('Đặt tour thất bại: ' . $conn->error);
        }

        schedule_decrement_passengers($conn, $schedule_id, $passengers);
        departure_schedule_apply_auto_chot($conn);

        $conn->commit();

        if ($pickupCount > 0) {
            redirect(SITE_URL . '/chon-diem-tap-trung.php?ma_don=' . rawurlencode($ma_don));
        }
        redirect(SITE_URL . PUBLIC_XAC_NHAN_DAT . '?ma_don=' . rawurlencode($ma_don));
    } catch (Throwable $e) {
        $conn->rollback();
        $msg = $e->getMessage();
        if ($msg === '__CAPTCHA__') {
            $error = 'Mã xác thực không đúng hoặc đã hết hạn. Vui lòng làm mới mã và thử lại.';
        } else {
            $error = $msg;
        }
    }
}

// [Dòng 126 - 128]: Thiết lập tiêu đề trang Xác nhận và nhúng header.php giao diện.
$pageTitle = 'Xác Nhận Đặt Tour';
require __DIR__ . '/includes/header.php';
?>

<div class="container" style="margin: 100px auto; max-width: 900px;">
    <h1 style="font-size: 32px; margin-bottom: 40px; text-align: center;">Xác Nhận Đặt Tour</h1>

    <?php
// [Dòng 130 - 144]: Hiển thị các thông báo cảnh báo về việc thiếu chỗ ngồi hoặc các lỗi xác thực trong biểu mẫu.
if ($seat_warning !== ''): ?>
        <div style="background: #fff3cd; border: 1px solid #ffc107; padding: 15px; border-radius: var(--radius); margin-bottom: 20px; color: #856404;">
            <strong>Chú ý chỗ:</strong> <?= htmlspecialchars($seat_warning, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div style="background: #fff3cd; border: 1px solid #ffc107; padding: 15px; border-radius: var(--radius); margin-bottom: 20px; color: #856404;">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php
// [Dòng 145 - 151]: Cấu trúc layout trang chia thành hai cột chính (cột trái: form thông tin, cột phải: tóm tắt giá tiền).
?>
<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px;">
        <form method="POST">
            <input type="hidden" name="tour_id" value="<?= $tour_id ?>">
            <input type="hidden" name="schedule_id" value="<?= $schedule_id ?>">
            <input type="hidden" name="qty_adult" value="<?= $qty_adult ?>">
            <input type="hidden" name="qty_child" value="<?= $qty_child ?>">

            <div class="info-box" style="background: var(--white); border: 1px solid var(--border); padding: 20px; border-radius: var(--radius); margin-bottom: 20px;">
                <?php
// [Dòng 152 - 199]: Hiển thị các thông tin chi tiết về tour khởi hành, thời gian, phương tiện xe vận chuyển, điểm đón khách và số lượng vé đặt.
?>
<h3 style="margin-bottom: 15px;">Thông Tin Đặt Tour</h3>

                <div style="margin-bottom: 15px;">
                    <label style="display: block; font-weight: 600; margin-bottom: 5px;">Tour:</label>
                    <input type="text" value="<?= sanitize($tour['ten_tour']) ?>" disabled style="width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: var(--radius-sm); background: var(--bg);">
                </div>

                <div style="margin-bottom: 15px;">
                    <label style="display: block; font-weight: 600; margin-bottom: 5px;">Ngày Khởi Hành:</label>
                    <input type="text" value="<?= date('d/m/Y', strtotime($schedule['ngay_khai_hanh'])) ?>" disabled style="width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: var(--radius-sm); background: var(--bg);">
                </div>

                <div style="margin-bottom: 15px; padding: 14px; background: var(--bg); border-radius: var(--radius-sm); border: 1px solid var(--border); font-size: 14px; line-height: 1.6;">
                    <strong style="display:block;margin-bottom:8px;">Xe (tự chọn / bổ sung theo số khách)</strong>
                    <?php if ($xe_nhan_label !== ''): ?>
                        <div><?= nl2br(sanitize($xe_nhan_label)) ?></div>
                    <?php else: ?>
                        <div style="color:var(--text-muted);">Chưa gán xe — sẽ thông báo sau.</div>
                    <?php endif; ?>
                    <div style="margin-top:8px;"><strong>Chỗ còn (ước tính trước khi gửi):</strong> <?= (int) $cho_hien_tai ?> chỗ</div>
                    <?php if (!empty($schedule['gio_xuat_phat'])): ?>
                        <div>Giờ xuất phát dự kiến: <?= sanitize($schedule['gio_xuat_phat']) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($schedule['diem_don_chinh'])): ?>
                        <div>Điểm đón gợi ý: <?= nl2br(sanitize($schedule['diem_don_chinh'])) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($schedule['doi_tac_ten'])): ?>
                        <div style="margin-top:8px;padding-top:8px;border-top:1px solid var(--border);">
                            <strong>Đối tác tại điểm:</strong> <?= sanitize($schedule['doi_tac_ten']) ?>
                            <?php if (!empty($schedule['doi_tac_lh'])): ?> — <?= sanitize($schedule['doi_tac_lh']) ?><?php endif; ?>
                            <?php if (!empty($schedule['doi_tac_phone'])): ?> · <?= sanitize($schedule['doi_tac_phone']) ?><?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                    <div>
                        <label style="display: block; font-weight: 600; margin-bottom: 5px;">Số Người Lớn:</label>
                        <input type="text" value="<?= $qty_adult ?>" disabled style="width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: var(--radius-sm); background: var(--bg);">
                    </div>
                    <div>
                        <label style="display: block; font-weight: 600; margin-bottom: 5px;">Số Trẻ Em:</label>
                        <input type="text" value="<?= $qty_child ?>" disabled style="width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: var(--radius-sm); background: var(--bg);">
                    </div>
                </div>
            </div>

            <div class="info-box" style="background: var(--white); border: 1px solid var(--border); padding: 20px; border-radius: var(--radius); margin-bottom: 20px;">
                <?php
// [Dòng 200 - 215]: Hiển thị thông tin liên hệ của khách hàng đặt tour (họ tên, email, số điện thoại) lấy tự động từ tài khoản đã đăng nhập.
?>
<h3 style="margin-bottom: 15px;">Thông Tin Khách Hàng</h3>
                <div style="margin-bottom: 15px;">
                    <label style="display: block; font-weight: 600; margin-bottom: 5px;">Họ Tên:</label>
                    <input type="text" value="<?= sanitize($customer['Cu_Name']) ?>" disabled style="width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: var(--radius-sm); background: var(--bg);">
                </div>
                <div style="margin-bottom: 15px;">
                    <label style="display: block; font-weight: 600; margin-bottom: 5px;">Email:</label>
                    <input type="email" value="<?= sanitize($customer['Cu_Email']) ?>" disabled style="width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: var(--radius-sm); background: var(--bg);">
                </div>
                <div style="margin-bottom: 15px;">
                    <label style="display: block; font-weight: 600; margin-bottom: 5px;">Số Điện Thoại:</label>
                    <input type="text" value="<?= sanitize($customer['Cu_Phone']) ?>" disabled style="width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: var(--radius-sm); background: var(--bg);">
                </div>
            </div>

            <div class="info-box" style="background: var(--white); border: 1px solid var(--border); padding: 20px; border-radius: var(--radius); margin-bottom: 20px;">
                <?php
// [Dòng 216 - 220]: Ô nhập ghi chú thêm cho phép khách hàng gửi các yêu cầu đặc biệt khi đặt tour.
?>
<h3 style="margin-bottom: 15px;">Ghi Chú Thêm</h3>
                <textarea name="ghi_chu" style="width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: var(--radius-sm); min-height: 100px; font-family: var(--font-body);" placeholder="Nhu cầu đặc biệt, yêu cầu thêm..."></textarea>
            </div>

            <p style="font-size:13px;color:var(--text-muted);margin-bottom:12px;">
                <?php
// [Dòng 221 - 230]: Khối tích hợp mã xác nhận Captcha chống gửi dữ liệu tự động rác (Spam bot) khi đăng ký đặt dịch vụ.
?>
Kiểm tra số chỗ và số khách <strong>trước</strong> khi nhập mã xác thực. Nếu không đủ chỗ, bạn sẽ nhận thông báo mà không cần nhập captcha.
            </p>

            <?php
            $captchaFieldId = 'captchaBook';
            $captchaBust = time();
            require __DIR__ . '/includes/captcha-widget.php';
            ?>

            <?php
// [Dòng 231 - 240]: Nút bấm Xác nhận đặt tour chính thức gửi biểu mẫu và liên kết quay trở lại trang chi tiết trước đó.
?>
<div style="display: flex; gap: 15px;">
                <button type="submit" class="btn-primary" style="flex: 1; padding: 14px; font-size: 16px;">
                    Xác Nhận Đặt Tour
                </button>
                <a href="<?= SITE_URL . PUBLIC_CHI_TIET_TOUR ?>?id=<?= $tour_id ?>" class="btn-outline" style="flex: 1; padding: 14px; text-align: center;">
                    Quay Lại
                </a>
            </div>
        </form>

        <div>
            <?php
// [Dòng 242 - 278]: Cột phải: Bảng chi tiết tóm tắt đơn giá vé, tổng tiền tạm tính, số tiền cọc quy định và số tiền còn lại sau cọc.
?>
<div class="info-box" style="background: var(--white); border: 1px solid var(--border); padding: 20px; border-radius: var(--radius); position: sticky; top: 100px;">
                <h3 style="margin-bottom: 20px; border-bottom: 1px solid var(--border); padding-bottom: 15px;">Tóm Tắt Giá</h3>

                <div style="margin-bottom: 15px;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                        <span>Người lớn (<?= $qty_adult ?> × <?= formatPrice($tour['Price_Adult']) ?>):</span>
                        <span><?= formatPrice($tour['Price_Adult'] * $qty_adult) ?></span>
                    </div>
                    <?php if ($qty_child > 0): ?>
                        <div style="display: flex; justify-content: space-between;">
                            <span>Trẻ em (<?= $qty_child ?> × <?= formatPrice($tour['Price_Child']) ?>):</span>
                            <span><?= formatPrice($tour['Price_Child'] * $qty_child) ?></span>
                        </div>
                    <?php endif; ?>
                </div>

                <div style="border-top: 1px solid var(--border); padding-top: 12px; margin-bottom: 12px; font-size: 14px;">
                    <div style="display:flex;justify-content:space-between;margin-bottom:6px;">
                        <span>Đặt cọc (<?= htmlspecialchars((string) $dep['pct'], ENT_QUOTES, 'UTF-8') ?>%)</span>
                        <span style="font-weight:600;"><?= formatPrice($dep['coc']) ?></span>
                    </div>
                    <div style="display:flex;justify-content:space-between;color:var(--text-muted);">
                        <span>Còn lại sau cọc</span>
                        <span><?= formatPrice($dep['con_lai']) ?></span>
                    </div>
                    <p style="margin:10px 0 0;font-size:12px;color:var(--text-muted);">Tỷ lệ cọc theo tour, giới hạn toàn hệ thống <?= htmlspecialchars(tour_business_get_setting($conn, 'deposit_pct_min', '50'), ENT_QUOTES, 'UTF-8') ?>–<?= htmlspecialchars(tour_business_get_setting($conn, 'deposit_pct_max', '75'), ENT_QUOTES, 'UTF-8') ?>% (admin chỉnh trong Cài đặt).</p>
                </div>

                <div style="border-top: 2px solid var(--border); padding-top: 15px;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span style="font-weight: 700; font-size: 16px;">Tổng Cộng:</span>
                        <span style="font-size: 24px; font-weight: 700; color: var(--accent);"><?= formatPrice($total_price) ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php // [Dòng 280 - 283]: Nhúng chân trang footer của trang và đóng kết nối cơ sở dữ liệu MySQL.
require __DIR__ . '/includes/footer.php';
$conn->close();
