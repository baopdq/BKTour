<?php
// [Dòng 1 - 6]: Nạp tệp cấu hình hệ thống, thiết lập kết nối cơ sở dữ liệu và kiểm tra trạng thái đăng nhập, chuyển hướng người dùng về trang chủ tương ứng nếu đã đăng nhập.
require_once __DIR__ . '/includes/config.php';
$conn = getConnection();

if (isLoggedIn()) {
    redirect_to_role_home();
}

$error = '';
$success = '';

// [Dòng 11 - 46]: Xử lý biểu mẫu đăng nhập khi có yêu cầu POST gửi lên: Kiểm tra tính hợp lệ của mã CAPTCHA, kiểm duyệt email và mật khẩu không được để trống, đối chiếu thông tin tài khoản từ bảng `tbl_customer`, xác minh mật khẩu mã hóa bằng `password_verify()`, thiết lập các biến Session quản lý phiên làm việc của người dùng (user_id, ho_ten, email, role, đối tác...) và thực hiện điều hướng chuyển trang.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!captcha_verify($_POST['captcha'] ?? null)) {
        $error = 'Mã xác thực không đúng hoặc đã hết hạn. Vui lòng làm mới mã và thử lại.';
    } else {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = 'Vui lòng nhập email và mật khẩu';
    } else {
        // Kiểm tra email
        $user = $conn->query("SELECT * FROM tbl_customer WHERE Cu_Email = '$email'")->fetch_assoc();
        
        if (!$user) {
            $error = 'Email không tồn tại';
        } elseif (!password_verify($password, $user['Cu_Password'])) {
            $error = 'Mật khẩu không chính xác';
        } else {
            // Đăng nhập thành công
            $_SESSION['user_id'] = $user['Cu_ID'];
            $_SESSION['ho_ten'] = $user['Cu_Name'];
            $_SESSION['email'] = $user['Cu_Email'];
            $r = $user['role'] ?? 'customer';
            $_SESSION['role'] = in_array($r, valid_user_roles(), true) ? $r : 'customer';
            $_SESSION['linked_nha_xe_id'] = (int) ($user['linked_nha_xe_id'] ?? 0);
            $_SESSION['linked_doi_tac_id'] = (int) ($user['linked_doi_tac_id'] ?? 0);

            $redirect = isset($_GET['redirect']) ? trim((string) $_GET['redirect']) : '';
            if ($redirect === '') {
                redirect_to_role_home();
            }
            redirect($redirect);
        }
    }
    }
}

// [Dòng 48 - 50]: Khai báo tiêu đề trang đăng nhập và nạp phần header của giao diện hệ thống.
$pageTitle = "Đăng Nhập";
require __DIR__ . '/includes/header.php';
?>

<!-- [Dòng 52 - 55]: Khối CSS nội bộ cấu hình bố cục của trang đăng nhập (độ rộng tối đa, bo góc, độ bóng đổ khối). -->
<style>
    .login-container { max-width: 450px; margin: 80px auto; }
    .login-form { background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 40px; box-shadow: var(--shadow-lg); }
</style>

<!-- [Dòng 57 - 91]: Cấu trúc HTML của trang Đăng nhập hiển thị tiêu đề, các thông báo lỗi đăng nhập (nếu có), biểu mẫu nhập dữ liệu tài khoản (Email, Mật khẩu), phần CAPTCHA bảo mật và liên kết điều hướng đăng ký tài khoản mới. -->
<div class="login-container">
    <h1 style="text-align: center; margin-bottom: 30px; font-size: 28px;">Đăng Nhập</h1>

    <?php if ($error): ?>
        <div style="background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 12px 16px; border-radius: var(--radius); margin-bottom: 20px;">
            <?= $error ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="login-form">
        <div style="margin-bottom: 20px;">
            <label style="display: block; font-weight: 600; margin-bottom: 8px;">Email</label>
            <input type="email" name="email" required style="width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: var(--radius-sm);" placeholder="your@email.com">
        </div>

        <div style="margin-bottom: 24px;">
            <label style="display: block; font-weight: 600; margin-bottom: 8px;">Mật Khẩu</label>
            <input type="password" name="password" required style="width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: var(--radius-sm);" placeholder="••••••••">
        </div>

        <?php
        $captchaFieldId = 'captchaLogin';
        $captchaBust = time();
        require __DIR__ . '/includes/captcha-widget.php';
        ?>

        <button type="submit" class="btn-primary" style="width: 100%; padding: 14px; font-size: 16px; margin-bottom: 16px;">
            Đăng Nhập
        </button>
    </form>

    <div style="text-align: center; margin-top: 20px; color: var(--text-muted);">
        Chưa có tài khoản? <a href="dang-ky.php" style="color: var(--primary); font-weight: 600;">Đăng ký ngay</a>
    </div>
</div>

<?php
// [Dòng 93 - 93]: Nạp tệp footer chung kết thúc giao diện HTML và đóng kết nối cơ sở dữ liệu.
require __DIR__ . '/includes/footer.php';
$conn->close();
?>

