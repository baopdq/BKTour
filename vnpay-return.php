<?php
// [Dòng 1 - 19]: Nạp cấu hình, thư viện VNPAY, thiết lập múi giờ Việt Nam, lọc dữ liệu GET và trích xuất các thông tin giao dịch cọc thanh toán.
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/vnpay.php';

vnpay_timezone_hcm();

$get = array_map(static function ($v) {
    return is_string($v) ? $v : '';
}, $_GET);

$ma_don = trim((string) ($get['vnp_TxnRef'] ?? ''));
$sigOk = vnpay_verify_secure_hash($get);
$responseCode = (string) ($get['vnp_ResponseCode'] ?? '');
$transactionStatus = (string) ($get['vnp_TransactionStatus'] ?? '');
$vnpAmountRaw = (string) ($get['vnp_Amount'] ?? '0');
$vnpAmountX100 = (int) preg_replace('/\D/', '', $vnpAmountRaw);
$vnpTxnNo = (string) ($get['vnp_TransactionNo'] ?? '');
$vnpPayDate = (string) ($get['vnp_PayDate'] ?? '');

// [Dòng 20 - 38]: Xác minh chữ ký bảo mật; nếu hợp lệ, tiến hành cập nhật trạng thái thanh toán cọc trong cơ sở dữ liệu (tương tự như xử lý ở IPN để đảm bảo đồng bộ).
$dbUpdated = false;
$dbMessage = '';
if ($sigOk && $ma_don !== '') {
    $conn = getConnection();
    $res = vnpay_apply_deposit_success(
        $conn,
        $ma_don,
        $vnpAmountX100,
        $responseCode,
        $transactionStatus,
        $vnpTxnNo,
        $vnpPayDate
    );
    $conn->close();
    $dbUpdated = ($res['ok'] === true && ($res['rsp'] === '00' || $res['rsp'] === '02'));
    $dbMessage = (string) ($res['message'] ?? '');
} else {
    $sigOk = false;
}

// [Dòng 40 - 47]: Xác định trạng thái cuối của giao dịch thanh toán. Nếu thành công và có session chuyển tiếp sau thanh toán, thực hiện chuyển hướng khách hàng ngay lập tức.
$payOk = $sigOk && $responseCode === '00' && $transactionStatus === '00' && $dbUpdated;

$next = (string) ($_SESSION['vnpay_after_pay'] ?? '');
unset($_SESSION['vnpay_after_pay']);
if ($payOk && $next !== '' && strncmp($next, rtrim(SITE_URL, '/'), strlen(rtrim(SITE_URL, '/'))) === 0) {
    header('Location: ' . $next);
    exit();
}

// [Dòng 49 - 51]: Định nghĩa tiêu đề trang kết quả thanh toán và tải tệp header.php.
$pageTitle = 'Kết quả thanh toán VNPAY';
require __DIR__ . '/includes/header.php';
?>

<div class="container" style="margin: 100px auto; max-width: 640px;">
    <?php
// [Dòng 53 - 63]: Bố cục giao diện hiển thị thông báo thanh toán thành công (màu xanh lá) kèm mã đơn hàng và nút xem đơn đặt.
if ($payOk): ?>
        <div style="background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%); border: 2px solid #28a745; border-radius: var(--radius); padding: 32px; text-align: center;">
            <div style="font-size: 48px; margin-bottom: 12px;">✓</div>
            <h1 style="color: #155724; font-size: 24px; margin-bottom: 12px;">Thanh toán cọc thành công</h1>
            <p style="color: #155724; margin: 0 0 16px;">Cảm ơn bạn. Giao dịch đã được ghi nhận.</p>
            <?php if ($ma_don !== ''): ?>
                <p style="margin: 0 0 20px; font-weight: 600;">Mã đơn: <?= sanitize($ma_don) ?></p>
            <?php endif; ?>
            <a href="<?= SITE_URL ?>/dat-tour-cua-toi.php" class="btn-primary" style="display:inline-block;padding:12px 24px;">Xem đơn của tôi</a>
        </div>
    <?php
// [Dòng 64 - 82]: Bố cục giao diện hiển thị thông báo lỗi thanh toán không thành công/chưa hoàn tất (màu đỏ) kèm mô tả chi tiết lỗi.
else: ?>
        <div style="background: #f8d7da; border: 1px solid #f5c6cb; border-radius: var(--radius); padding: 28px;">
            <h1 style="color: #721c24; font-size: 22px; margin-bottom: 12px;">Thanh toán chưa hoàn tất</h1>
            <p style="color: #721c24; margin: 0 0 12px;">
                <?php if (!$sigOk): ?>
                    Chữ ký giao dịch không hợp lệ hoặc thiếu tham số. Vui lòng liên hệ hỗ trợ nếu tiền đã trừ.
                <?php elseif ($responseCode !== '00' || $transactionStatus !== '00'): ?>
                    Cổng thanh toán báo không thành công (mã: <?= sanitize($responseCode) ?>). Bạn có thể thử lại sau.
                <?php else: ?>
                    Không cập nhật được đơn hàng (<?= sanitize($dbMessage !== '' ? $dbMessage : 'vui lòng kiểm tra đơn trong tài khoản') ?>).
                <?php endif; ?>
            </p>
            <?php if ($ma_don !== ''): ?>
                <p style="margin: 0 0 16px;"><a href="<?= SITE_URL . PUBLIC_XAC_NHAN_DAT ?>?ma_don=<?= rawurlencode($ma_don) ?>">Quay lại xác nhận đơn</a></p>
            <?php endif; ?>
            <a href="<?= SITE_URL ?>/dat-tour-cua-toi.php" class="btn-outline" style="display:inline-block;padding:10px 20px;">Đơn của tôi</a>
        </div>
    <?php endif; ?>
</div>

<?php
// [Dòng 84 - 85]: Tải tệp footer.php kết thúc giao diện kết quả thanh toán.
require __DIR__ . '/includes/footer.php';
