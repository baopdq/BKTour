<?php
// [Dòng 1 - 8]: Thiết lập chế độ xử lý không xuất HTML, nạp cấu hình hệ thống, thư viện VNPAY và cấu hình timezone múi giờ TP. Hồ Chí Minh.
define('NO_HTML_CONTENT_TYPE', true);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/vnpay.php';

vnpay_timezone_hcm();
header('Content-Type: application/json; charset=UTF-8');

// [Dòng 9 - 14]: Làm sạch các tham số đầu vào nhận từ cổng thanh toán VNPAY qua phương thức GET và khởi tạo dữ liệu phản hồi mặc định.
$get = array_map(static function ($v) {
    return is_string($v) ? $v : '';
}, $_GET);

$returnData = ['RspCode' => '99', 'Message' => 'Unknown error'];

// [Dòng 15 - 25]: Xác thực cấu hình cổng thanh toán VNPAY và kiểm tra chữ ký mã hóa bảo mật (secure hash) để tránh giả mạo dữ liệu.
if (!vnpay_is_configured()) {
    $returnData = ['RspCode' => '97', 'Message' => 'VNPAY not configured'];
    echo json_encode($returnData);
    exit;
}

$sigOk = vnpay_verify_secure_hash($get);
if (!$sigOk) {
    echo json_encode(['RspCode' => '97', 'Message' => 'Invalid signature']);
    exit;
}

// [Dòng 27 - 38]: Trích xuất các tham số giao dịch quan trọng: mã đơn hàng (vnp_TxnRef), mã phản hồi, trạng thái giao dịch, số tiền thanh toán nhân 100 lần, và mã giao dịch VNPAY.
$ma_don = trim((string) ($get['vnp_TxnRef'] ?? ''));
$responseCode = (string) ($get['vnp_ResponseCode'] ?? '');
$transactionStatus = (string) ($get['vnp_TransactionStatus'] ?? '');
$vnpAmountRaw = (string) ($get['vnp_Amount'] ?? '0');
$vnpAmountX100 = (int) preg_replace('/\D/', '', $vnpAmountRaw);
$vnpTxnNo = (string) ($get['vnp_TransactionNo'] ?? '');
$vnpPayDate = (string) ($get['vnp_PayDate'] ?? '');

if ($ma_don === '') {
    echo json_encode(['RspCode' => '01', 'Message' => 'Order not found']);
    exit;
}

// [Dòng 40 - 44]: Kiểm tra xem giao dịch từ cổng thanh toán có thành công thực sự hay không. Nếu không thành công thì chỉ phản hồi xác nhận nhận gói tin (RspCode 00).
$okPay = ($responseCode === '00' && $transactionStatus === '00');
if (!$okPay) {
    echo json_encode(['RspCode' => '00', 'Message' => 'Acknowledged']);
    exit;
}

// [Dòng 46 - 56]: Kết nối cơ sở dữ liệu và gọi hàm `vnpay_apply_deposit_success` để cập nhật trạng thái đơn đặt sang đã cọc/đã thanh toán, tạo hóa đơn cọc và ghi nhận nhật ký hệ thống.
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

// [Dòng 58 - 60]: Trả về kết quả xử lý giao dịch định dạng JSON cho VNPAY (RspCode 00 nếu thành công cập nhật cơ sở dữ liệu).
$returnData = ['RspCode' => $res['rsp'], 'Message' => $res['message']];
echo json_encode($returnData);
