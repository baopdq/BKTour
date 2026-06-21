<?php
/**
 * VNPAY PAY (redirect) — sandbox/production theo cấu hình.
 * @see https://sandbox.vnpayment.vn/apis/docs/thanh-toan-pay/pay.html
 */

declare(strict_types=1);

if (is_file(__DIR__ . '/vnpay_secrets.php')) {
    require_once __DIR__ . '/vnpay_secrets.php';
}

// [Dòng 13 - 16]: Hàm vnpay_timezone_hcm cấu hình múi giờ hệ thống thành múi giờ Việt Nam (Asia/Ho_Chi_Minh) để đồng bộ thời gian giao dịch.
function vnpay_timezone_hcm(): void
{
    date_default_timezone_set('Asia/Ho_Chi_Minh');
}

// [Dòng 18 - 23]: Hàm vnpay_is_configured kiểm tra xem mã Merchant ID và khóa bí mật băm bảo mật VNPAY đã được khai báo hằng số hay chưa.
function vnpay_is_configured(): bool
{
    $t = defined('VNPAY_TMN_CODE') ? trim((string) VNPAY_TMN_CODE) : '';
    $h = defined('VNPAY_HASH_SECRET') ? trim((string) VNPAY_HASH_SECRET) : '';
    return $t !== '' && $h !== '';
}

// [Dòng 26 - 33]: Hàm booking_needs_online_deposit kiểm duyệt đơn đặt xem có cần khách hàng thực hiện cọc trực tuyến hay không (tiền cọc > 0, chưa bị hủy và chưa thanh toán).
function booking_needs_online_deposit(array $booking): bool
{
    $coc = (int) round((float) ($booking['tien_coc'] ?? 0));
    return $coc > 0
        && vnpay_is_configured()
        && ($booking['trang_thai_don'] ?? '') !== 'cancelled'
        && ($booking['trang_thai_tt'] ?? '') === 'chua_thanh_toan';
}

// [Dòng 35 - 39]: Hàm booking_deposit_completed kiểm tra đơn hàng xem đã được cọc hoặc đã được thanh toán toàn bộ hay chưa.
function booking_deposit_completed(array $booking): bool
{
    $tt = (string) ($booking['trang_thai_tt'] ?? '');
    return $tt === 'da_coc' || $tt === 'da_thanh_toan';
}

// [Dòng 41 - 48]: Hàm booking_vnpay_pay_url tạo ra liên kết thanh toán cọc VNPAY trên máy chủ cục bộ.
function booking_vnpay_pay_url(string $ma_don, string $returnContext = 'don'): string
{
    $url = rtrim(SITE_URL, '/') . '/thanh-toan-coc-vnpay.php?ma_don=' . rawurlencode($ma_don);
    if ($returnContext !== '') {
        $url .= '&return=' . rawurlencode($returnContext);
    }
    return $url;
}

// [Dòng 56 - 75]: Hàm booking_render_vnpay_pay_button kết xuất chuỗi thẻ HTML nút thanh toán tiền cọc qua VNPAY với phong cách được tùy biến.
function booking_render_vnpay_pay_button(array $booking, array $opts = []): string
{
    if (!booking_needs_online_deposit($booking)) {
        return '';
    }
    $ma = (string) ($booking['ma_don'] ?? '');
    if ($ma === '') {
        return '';
    }
    $coc = (int) round((float) ($booking['tien_coc'] ?? 0));
    $url = htmlspecialchars(booking_vnpay_pay_url($ma, 'don'), ENT_QUOTES, 'UTF-8');
    $compact = !empty($opts['compact']);
    $block = array_key_exists('block', $opts) ? (bool) $opts['block'] : true;
    $label = $compact ? 'Thanh toán' : ('Thanh toán cọc ' . formatPrice($coc));
    $style = $block
        ? 'display:inline-flex;align-items:center;justify-content:center;gap:6px;padding:' . ($compact ? '6px 14px' : '12px 20px') . ';font-size:' . ($compact ? '13px' : '15px') . ';font-weight:600;text-decoration:none;'
        : 'display:inline-flex;align-items:center;gap:6px;padding:6px 12px;font-size:13px;font-weight:600;text-decoration:none;';
    return '<a href="' . $url . '" class="btn-primary" style="' . $style . '">'
        . '<i class="fas fa-credit-card"></i> ' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</a>';
}

// [Dòng 77 - 87]: Hàm booking_payment_status_badge tạo khối nhãn màu HTML biểu diễn trạng thái thanh toán (Chưa thanh toán, Đã cọc, Đã thanh toán).
function booking_payment_status_badge(string $status): string
{
    $badges = [
        'chua_thanh_toan' => ['bg' => '#fff3cd', 'color' => '#856404', 'text' => 'Chưa thanh toán'],
        'da_coc' => ['bg' => '#e8daef', 'color' => '#6c3483', 'text' => 'Đã đặt cọc'],
        'da_thanh_toan' => ['bg' => '#d4edda', 'color' => '#155724', 'text' => 'Đã thanh toán'],
    ];
    $badge = $badges[$status] ?? $badges['chua_thanh_toan'];
    return '<span style="background:' . $badge['bg'] . ';color:' . $badge['color'] . ';padding:5px 10px;border-radius:20px;font-size:12px;font-weight:600;white-space:nowrap;">'
        . htmlspecialchars($badge['text'], ENT_QUOTES, 'UTF-8') . '</span>';
}

// [Dòng 89 - 106]: Hàm vnpay_client_ip trích xuất địa chỉ IP của khách hàng từ các trường header yêu cầu gửi lên.
function vnpay_client_ip(): string
{
    $keys = ['HTTP_X_FORWARDED_FOR', 'HTTP_CLIENT_IP', 'REMOTE_ADDR'];
    foreach ($keys as $k) {
        $v = $_SERVER[$k] ?? '';
        if (!is_string($v) || $v === '') {
            continue;
        }
        if ($k === 'HTTP_X_FORWARDED_FOR') {
            $parts = explode(',', $v);
            $v = trim($parts[0]);
        }
        if (filter_var($v, FILTER_VALIDATE_IP)) {
            return $v;
        }
    }
    return '127.0.0.1';
}

// [Dòng 114 - 117]: Hàm vnpay_enc tiến hành mã hóa ký tự đặc biệt trong giá trị tham số VNPAY.
function vnpay_enc(string $s): string
{
    return urlencode($s);
}

// [Dòng 119 - 136]: Hàm vnpay_build_hash_data sắp xếp các khóa tham số theo bảng chữ cái và ghép thành chuỗi truy vấn chuẩn của VNPAY phục vụ tạo chữ ký.
function vnpay_build_hash_data(array $inputData): string
{
    ksort($inputData);
    $i = 0;
    $hashData = '';
    foreach ($inputData as $key => $value) {
        if (!is_string($key) || substr($key, 0, 4) !== 'vnp_') {
            continue;
        }
        if ($i === 1) {
            $hashData .= '&' . vnpay_enc($key) . '=' . vnpay_enc((string) $value);
        } else {
            $hashData .= vnpay_enc($key) . '=' . vnpay_enc((string) $value);
            $i = 1;
        }
    }
    return $hashData;
}

// [Dòng 138 - 142]: Hàm vnpay_secure_hash_hmac băm chuỗi dữ liệu đầu vào sử dụng thuật toán HMAC SHA512 với khóa bí mật VNPAY.
function vnpay_secure_hash_hmac(string $hashData): string
{
    $secret = defined('VNPAY_HASH_SECRET') ? trim((string) VNPAY_HASH_SECRET) : '';
    return hash_hmac('sha512', $hashData, $secret);
}

// [Dòng 147 - 166]: Hàm vnpay_verify_secure_hash thực hiện so khớp mã băm chữ ký nhận được từ VNPAY có trùng khớp với chữ ký tự tính toán hay không.
function vnpay_verify_secure_hash(array $params): bool
{
    if (!vnpay_is_configured()) {
        return false;
    }
    $copy = [];
    foreach ($params as $k => $v) {
        if (!is_string($k) || substr($k, 0, 4) !== 'vnp_') {
            continue;
        }
        $copy[$k] = is_scalar($v) ? (string) $v : '';
    }
    if (!isset($copy['vnp_SecureHash'])) {
        return false;
    }
    $sent = (string) $copy['vnp_SecureHash'];
    unset($copy['vnp_SecureHash']);
    $calc = vnpay_secure_hash_hmac(vnpay_build_hash_data($copy));
    return hash_equals($calc, $sent);
}

// [Dòng 173 - 228]: Hàm vnpay_create_payment_url chuẩn bị danh sách tham số cổng thanh toán VNPAY, tính chữ ký và trả về địa chỉ URL chuyển hướng thanh toán.
function vnpay_create_payment_url(
    string $txnRef,
    int $amountVnd,
    string $orderInfoAscii,
    string $returnUrlAbsolute,
    string $locale = 'vn'
): ?string {
    if (!vnpay_is_configured()) {
        return null;
    }
    vnpay_timezone_hcm();
    $payUrl = defined('VNPAY_PAY_URL') ? (string) VNPAY_PAY_URL : 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html';
    $tmn = trim((string) VNPAY_TMN_CODE);
    $amountVnd = max(0, $amountVnd);
    $vnpAmount = (string) ($amountVnd * 100);
    $create = date('YmdHis');
    $expire = date('YmdHis', strtotime('+15 minutes'));

    $orderInfoAscii = preg_replace('/[^\x20-\x7E]/', ' ', $orderInfoAscii);
    $orderInfoAscii = trim(substr($orderInfoAscii !== null ? $orderInfoAscii : '', 0, 255));
    if ($orderInfoAscii === '') {
        $orderInfoAscii = 'Coc dat tour';
    }

    $inputData = [
        'vnp_Version' => '2.1.0',
        'vnp_TmnCode' => $tmn,
        'vnp_Amount' => $vnpAmount,
        'vnp_Command' => 'pay',
        'vnp_CreateDate' => $create,
        'vnp_CurrCode' => 'VND',
        'vnp_IpAddr' => vnpay_client_ip(),
        'vnp_Locale' => $locale === 'en' ? 'en' : 'vn',
        'vnp_OrderInfo' => $orderInfoAscii,
        'vnp_OrderType' => 'other',
        'vnp_ReturnUrl' => $returnUrlAbsolute,
        'vnp_TxnRef' => substr($txnRef, 0, 100),
        'vnp_ExpireDate' => $expire,
    ];

    ksort($inputData);
    $query = '';
    $hashData = '';
    $i = 0;
    foreach ($inputData as $key => $value) {
        if ($i === 1) {
            $hashData .= '&' . vnpay_enc($key) . '=' . vnpay_enc((string) $value);
        } else {
            $hashData .= vnpay_enc($key) . '=' . vnpay_enc((string) $value);
            $i = 1;
        }
        $query .= vnpay_enc($key) . '=' . vnpay_enc((string) $value) . '&';
    }
    $secure = vnpay_secure_hash_hmac($hashData);
    return $payUrl . '?' . $query . 'vnp_SecureHash=' . $secure;
}

// [Dòng 235 - 307]: Hàm vnpay_apply_deposit_success thực hiện quy trình cập nhật cơ sở dữ liệu khi thanh toán cọc thành công, có sử dụng Transaction và Lock để tránh trùng lặp dữ liệu.
function vnpay_apply_deposit_success(
    mysqli $conn,
    string $maDon,
    int $vnpAmountX100,
    string $responseCode,
    string $transactionStatus,
    string $vnpTransactionNo,
    string $vnpPayDate
): array {
    $maEsc = $conn->real_escape_string($maDon);
    $conn->begin_transaction();
    try {
        $r = $conn->query(
            "SELECT B_ID, Cu_ID, ma_don, tien_coc, tong_tien, trang_thai_don, trang_thai_tt, vnp_transaction_no
             FROM tbl_booking WHERE ma_don = '$maEsc' LIMIT 1 FOR UPDATE"
        );
        $b = $r ? $r->fetch_assoc() : null;
        if (!$b) {
            $conn->rollback();
            return ['ok' => false, 'rsp' => '01', 'message' => 'Order not found'];
        }
        $coc = (int) round((float) ($b['tien_coc'] ?? 0));
        $expected = $coc * 100;
        if ($expected <= 0) {
            $conn->rollback();
            return ['ok' => false, 'rsp' => '04', 'message' => 'invalid amount'];
        }
        if ($vnpAmountX100 !== $expected) {
            $conn->rollback();
            return ['ok' => false, 'rsp' => '04', 'message' => 'invalid amount'];
        }
        $tt = (string) ($b['trang_thai_tt'] ?? 'chua_thanh_toan');
        $st = (string) ($b['trang_thai_don'] ?? '');
        if ($st === 'cancelled') {
            $conn->rollback();
            return ['ok' => false, 'rsp' => '01', 'message' => 'Order cancelled'];
        }
        if ($tt === 'da_thanh_toan') {
            $conn->rollback();
            return ['ok' => false, 'rsp' => '02', 'message' => 'Order already confirmed'];
        }
        $okPay = ($responseCode === '00' && $transactionStatus === '00');
        if (!$okPay) {
            $conn->rollback();
            return ['ok' => false, 'rsp' => '00', 'message' => 'Payment not success'];
        }
        if ($tt === 'da_coc') {
            $prevTxn = (string) ($b['vnp_transaction_no'] ?? '');
            if ($prevTxn !== '' && $prevTxn === $vnpTransactionNo) {
                $conn->commit();
                return ['ok' => true, 'rsp' => '02', 'message' => 'Order already confirmed'];
            }
            $conn->rollback();
            return ['ok' => false, 'rsp' => '02', 'message' => 'Order already confirmed'];
        }
        $txnEsc = $conn->real_escape_string(substr($vnpTransactionNo, 0, 32));
        $payEsc = $conn->real_escape_string(substr($vnpPayDate, 0, 20));
        $bid = (int) $b['B_ID'];
        $conn->query(
            "UPDATE tbl_booking SET trang_thai_tt = 'da_coc', vnp_transaction_no = '$txnEsc', vnp_pay_date = '$payEsc'
             WHERE B_ID = $bid AND trang_thai_tt = 'chua_thanh_toan'"
        );
        if ($conn->affected_rows !== 1) {
            $conn->rollback();
            return ['ok' => false, 'rsp' => '02', 'message' => 'Order already confirmed'];
        }
        $conn->commit();
        return ['ok' => true, 'rsp' => '00', 'message' => 'Confirm Success'];
    } catch (Throwable $e) {
        $conn->rollback();
        return ['ok' => false, 'rsp' => '99', 'message' => 'Unknown error'];
    }
}
