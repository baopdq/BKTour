<?php
// [Dòng 1 - 5]: Nạp tệp cấu hình hệ thống (config.php) và kiểm tra người dùng đã đăng nhập chưa; nếu chưa thì chuyển hướng về dang-nhap.php.
require_once __DIR__ . '/includes/config.php';

if (!isLoggedIn()) {
    redirect(SITE_URL . '/dang-nhap.php');
}

// [Dòng 7 - 9]: Thiết lập kết nối cơ sở dữ liệu và truy vấn lấy thông tin cá nhân của khách hàng hiện tại từ bảng tbl_customer theo Cu_ID.
$conn = getConnection();
$user_id = $_SESSION['user_id'];
$customer = $conn->query("SELECT * FROM tbl_customer WHERE Cu_ID = $user_id")->fetch_assoc();

$error = '';
$success = '';

// [Dòng 11 - 34]: Xử lý cập nhật hồ sơ cá nhân khi người dùng gửi biểu mẫu (POST), bao gồm làm sạch dữ liệu đầu vào, kiểm tra hợp lệ, thực thi câu lệnh SQL UPDATE và cập nhật lại thông tin trong SESSION.
// Cập nhật profile
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ho_ten = sanitize($_POST['ho_ten'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $dia_chi = sanitize($_POST['dia_chi'] ?? '');
    
    if (empty($ho_ten) || empty($phone)) {
        $error = 'Vui lòng điền đầy đủ thông tin';
    } else {
        $update = "UPDATE tbl_customer SET Cu_Name = '$ho_ten', Cu_Phone = '$phone', Cu_Address = '$dia_chi' WHERE Cu_ID = $user_id";
        if ($conn->query($update)) {
            $success = 'Cập nhật thông tin thành công';
            $_SESSION['ho_ten'] = $ho_ten;
            $customer['Cu_Name'] = $ho_ten;
            $customer['Cu_Phone'] = $phone;
            $customer['Cu_Address'] = $dia_chi;
        } else {
            $error = 'Lỗi: ' . $conn->error;
        }
    }
}

// [Dòng 36 - 41]: Lấy danh sách các đơn đặt tour của khách hàng hiện tại, gán tiêu đề trang và nạp phần header của giao diện.
// Lấy danh sách đơn đặt tour
$bookings = $conn->query("SELECT * FROM tbl_booking WHERE Cu_ID = $user_id ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);

$pageTitle = "Hồ Sơ Cá Nhân";
require __DIR__ . '/includes/header.php';
?>

<?php
// [Dòng 43 - 46]: Khởi tạo container HTML hiển thị giao diện hồ sơ cá nhân với cấu trúc lưới (grid layout) chia thành hai cột chính.
?>
<div class="container" style="margin-top: 100px; margin-bottom: 100px;">
    <h1 style="margin-bottom: 40px;">Hồ Sơ Cá Nhân</h1>

    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px;">
        <?php
// [Dòng 47 - 62]: Cột trái: Khởi tạo phần hiển thị thông tin tài khoản và hiển thị các thông báo lỗi hoặc thông báo thành công (nếu có).
?>
<!-- Form cập nhật thông tin -->
        <div style="background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 30px;">
            <h2 style="margin-bottom: 20px; font-size: 22px;">Thông Tin Tài Khoản</h2>

            <?php if ($error): ?>
                <div style="background: #f8d7da; color: #721c24; padding: 12px; border-radius: var(--radius); margin-bottom: 15px;">
                    <?= $error ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div style="background: #d4edda; color: #155724; padding: 12px; border-radius: var(--radius); margin-bottom: 15px;">
                    <?= $success ?>
                </div>
            <?php endif; ?>

            <?php
// [Dòng 63 - 92]: Biểu mẫu HTML cho phép người dùng chỉnh sửa họ tên, số điện thoại, địa chỉ và gửi thông tin lên máy chủ qua phương thức POST. Email bị vô hiệu hóa (disabled) không cho chỉnh sửa.
?>
<form method="POST">
                <div style="margin-bottom: 16px;">
                    <label style="display: block; font-weight: 600; margin-bottom: 6px;">Họ Tên</label>
                    <input type="text" name="ho_ten" value="<?= sanitize($customer['Cu_Name']) ?>" required 
                           style="width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: var(--radius-sm);">
                </div>

                <div style="margin-bottom: 16px;">
                    <label style="display: block; font-weight: 600; margin-bottom: 6px;">Email</label>
                    <input type="email" value="<?= sanitize($customer['Cu_Email']) ?>" disabled 
                           style="width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: var(--radius-sm); background: var(--bg);">
                </div>

                <div style="margin-bottom: 16px;">
                    <label style="display: block; font-weight: 600; margin-bottom: 6px;">Số Điện Thoại</label>
                    <input type="tel" name="phone" value="<?= sanitize($customer['Cu_Phone']) ?>" required 
                           style="width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: var(--radius-sm);">
                </div>

                <div style="margin-bottom: 20px;">
                    <label style="display: block; font-weight: 600; margin-bottom: 6px;">Địa Chỉ</label>
                    <input type="text" name="dia_chi" value="<?= sanitize($customer['Cu_Address'] ?? '') ?>" 
                           style="width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: var(--radius-sm);" placeholder="123 Đường ABC, TP">
                </div>

                <button type="submit" class="btn-primary" style="width: 100%; padding: 12px;">
                    Lưu Thay Đổi
                </button>
            </form>

            <?php
// [Dòng 93 - 102]: Liên kết dẫn tới trang đổi mật khẩu để tăng tính bảo mật cho tài khoản của khách hàng.
?>
<hr style="margin: 30px 0; border: none; border-top: 1px solid var(--border);">

            <div>
                <h3 style="margin-bottom: 15px;">Bảo Mật</h3>
                <a href="doi-mat-khau.php" class="btn-outline" style="display: inline-block; padding: 10px 20px;">
                    Đổi Mật Khẩu
                </a>
            </div>
        </div>

        <?php
// [Dòng 103 - 128]: Cột phải (Sidebar): Thống kê tổng số đơn đặt tour, số lượng đơn đang chờ duyệt (pending) và đơn đã hoàn thành/xác nhận (confirmed) của khách hàng.
?>
<!-- Sidebar thống kê -->
        <div>
            <div style="background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 20px; margin-bottom: 20px;">
                <h3 style="margin-bottom: 20px;">Thống Kê</h3>
                
                <div style="background: var(--bg); padding: 15px; border-radius: var(--radius); margin-bottom: 15px;">
                    <div style="color: var(--text-muted); font-size: 14px;">Tổng Số Đơn</div>
                    <div style="font-size: 28px; font-weight: 700; color: var(--accent);">
                        <?= count($bookings) ?>
                    </div>
                </div>

                <div style="background: var(--bg); padding: 15px; border-radius: var(--radius); margin-bottom: 15px;">
                    <div style="color: var(--text-muted); font-size: 14px;">Đơn Đang Chờ</div>
                    <div style="font-size: 28px; font-weight: 700; color: var(--primary);">
                        <?= count(array_filter($bookings, fn($b) => $b['trang_thai_don'] === 'pending')) ?>
                    </div>
                </div>

                <div style="background: var(--bg); padding: 15px; border-radius: var(--radius);">
                    <div style="color: var(--text-muted); font-size: 14px;">Đơn Hoàn Thành</div>
                    <div style="font-size: 28px; font-weight: 700; color: #28a745;">
                        <?= count(array_filter($bookings, fn($b) => $b['trang_thai_don'] === 'confirmed')) ?>
                    </div>
                </div>
            </div>

            <?php
// [Dòng 130 - 135]: Nút bấm liên kết nhanh dẫn đến trang quản lý chi tiết các đơn đặt tour của tôi.
?>
<a href="dat-tour-cua-toi.php" class="btn-primary" style="display: block; text-align: center; padding: 12px;">
                Xem Đơn Đặt Tour
            </a>
        </div>
    </div>
</div>

<?php // [Dòng 137 - 138]: Nạp chân trang (footer.php) và đóng kết nối cơ sở dữ liệu MySQL.
require __DIR__ . '/includes/footer.php'; $conn->close(); ?>
