<?php
/**
 * Gửi email thông báo phân công lịch tới nhà xe, đối tác địa điểm, HDV (khi có email hợp lệ).
 * Cần PHP mail() / sendmail hoặc SMTP được cấu hình trên máy chủ.
 */

/**
 * @return array{sent: int, skipped: int, failed: int, messages: string[]}
 */
// [Dòng 10 - 169]: Định nghĩa hàm schedule_assignment_notify truy vấn thông tin lịch chạy xe, nhà xe, đối tác, hướng dẫn viên và thực hiện gửi email thông báo chi tiết lịch phân công tới các địa chỉ email liên quan được tìm thấy.
function schedule_assignment_notify(mysqli $conn, int $scheduleId, int $tourId): array
{
    $out = ['sent' => 0, 'skipped' => 0, 'failed' => 0, 'messages' => []];
    $scheduleId = (int) $scheduleId;
    $tourId = (int) $tourId;
    if ($scheduleId <= 0 || $tourId <= 0) {
        $out['messages'][] = 'Tham số không hợp lệ.';
        return $out;
    }

    $q = $conn->query(
        "SELECT lk.id, lk.tour_id, lk.ngay_khai_hanh, lk.so_cho_con, lk.gio_xuat_phat, lk.diem_don_chinh,
            lk.huong_dan_name, lk.huong_dan_phone, lk.huong_dan_email,
            t.ten_tour,
            x.id AS xe_table_id, x.bien_so, x.so_ghe AS xe_so_ghe,
            nx.id AS nha_xe_id, nx.ten_nha_xe, nx.email AS nha_xe_email,
            dtd.id AS doi_tac_id, dtd.ten_don_vi, dtd.email AS doi_tac_email, dtd.nguoi_lien_he AS doi_tac_lh, dtd.dien_thoai AS doi_tac_phone
         FROM tbl_departure_schedule lk
         INNER JOIN tbl_tour t ON lk.tour_id = t.Tour_ID
         LEFT JOIN tbl_vehicle x ON lk.xe_id = x.id
         LEFT JOIN tbl_transport_provider nx ON x.nha_xe_id = nx.id
         LEFT JOIN tbl_destination_partner dtd ON lk.doi_tac_diem_id = dtd.id
         WHERE lk.id = $scheduleId AND lk.tour_id = $tourId
         LIMIT 1"
    );
    $row = $q ? $q->fetch_assoc() : null;
    if (!$row) {
        $out['messages'][] = 'Không tìm thấy lịch.';
        return $out;
    }
    $lxq = $conn->query("SELECT COUNT(*) c FROM tbl_schedule_vehicle WHERE lich_id = $scheduleId");
    $hasLx = $lxq && (int) $lxq->fetch_assoc()['c'] > 0;
    if (!$hasLx && (empty($row['xe_table_id']) || (int) $row['xe_table_id'] <= 0)) {
        $out['messages'][] = 'Chưa gán xe — không gửi thông báo.';
        return $out;
    }

    $recipients = [];

    $add = static function (array &$map, string $email, string $label): void {
        $email = trim(strtolower($email));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }
        if (!isset($map[$email])) {
            $map[$email] = $label;
        }
    };

    $add($recipients, (string) ($row['nha_xe_email'] ?? ''), 'Nhà xe (hồ sơ đơn vị)');
    $add($recipients, (string) ($row['doi_tac_email'] ?? ''), 'Đối tác (hồ sơ đơn vị)');
    $add($recipients, (string) ($row['huong_dan_email'] ?? ''), 'Hướng dẫn viên');

    $nhaId = (int) ($row['nha_xe_id'] ?? 0);
    if ($nhaId > 0) {
        $r1 = $conn->query("SELECT Cu_Email, Cu_Name FROM tbl_customer WHERE role = 'nha_xe' AND linked_nha_xe_id = $nhaId AND Cu_Email IS NOT NULL AND Cu_Email <> ''");
        if ($r1) {
            while ($u = $r1->fetch_assoc()) {
                $add($recipients, (string) $u['Cu_Email'], 'Tài khoản nhà xe (' . ($u['Cu_Name'] ?? '') . ')');
            }
        }
    }
    $dtId = (int) ($row['doi_tac_id'] ?? 0);
    if ($dtId > 0) {
        $r2 = $conn->query("SELECT Cu_Email, Cu_Name FROM tbl_customer WHERE role = 'doi_tac' AND linked_doi_tac_id = $dtId AND Cu_Email IS NOT NULL AND Cu_Email <> ''");
        if ($r2) {
            while ($u = $r2->fetch_assoc()) {
                $add($recipients, (string) $u['Cu_Email'], 'Tài khoản đối tác (' . ($u['Cu_Name'] ?? '') . ')');
            }
        }
    }

    if ($recipients === []) {
        $out['skipped'] = 1;
        $out['messages'][] = 'Không có email hợp lệ (nhà xe / đối tác / HDV hoặc tài khoản portal đã liên kết). Hãy bổ sung email trong Admin hoặc hồ sơ người dùng.';
        return $out;
    }

    $ngay = date('d/m/Y', strtotime((string) $row['ngay_khai_hanh']));
    $tourName = (string) ($row['ten_tour'] ?? '');
    $subject = '[' . SITE_NAME . '] Phân công lịch: ' . $tourName . ' — ' . $ngay;

    $lines = [];
    $lines[] = 'Kính gửi quý đối tác / nhà xe / anh chị hướng dẫn,';
    $lines[] = '';
    $lines[] = 'Hệ thống ghi nhận lịch khởi hành sau đã được phân công:';
    $lines[] = '';
    $lines[] = '• Tour: ' . $tourName;
    $lines[] = '• Ngày chạy: ' . $ngay;
    if (!empty($row['gio_xuat_phat'])) {
        $lines[] = '• Giờ xuất phát (dự kiến): ' . trim((string) $row['gio_xuat_phat']);
    }
    $lines[] = '• Số chỗ còn mở bán (tổng): ' . (int) ($row['so_cho_con'] ?? 0);
    if (!empty($row['diem_don_chinh'])) {
        $lines[] = '• Điểm đón chính: ' . trim((string) $row['diem_don_chinh']);
    }
    if ($hasLx) {
        $lx = $conn->query(
            "SELECT lx.so_cho_con, x.bien_so, x.so_ghe, nx.ten_nha_xe
             FROM tbl_schedule_vehicle lx
             INNER JOIN tbl_vehicle x ON lx.xe_id = x.id
             INNER JOIN tbl_transport_provider nx ON x.nha_xe_id = nx.id
             WHERE lx.lich_id = $scheduleId
             ORDER BY lx.sort_order, lx.id"
        );
        $lines[] = '• Phân bổ xe:';
        if ($lx) {
            while ($xr = $lx->fetch_assoc()) {
                $lines[] = '  - ' . trim((string) ($xr['ten_nha_xe'] ?? '')) . ' · ' . trim((string) ($xr['bien_so'] ?? ''))
                    . ' — còn ' . (int) ($xr['so_cho_con'] ?? 0) . '/' . (int) ($xr['so_ghe'] ?? 0) . ' chỗ';
            }
        }
    } else {
        $lines[] = '• Nhà xe: ' . trim((string) ($row['ten_nha_xe'] ?? ''));
        $lines[] = '• Xe: ' . trim((string) ($row['bien_so'] ?? '')) . ' (' . (int) ($row['xe_so_ghe'] ?? 0) . ' chỗ)';
    }
    if (!empty($row['ten_don_vi'])) {
        $lines[] = '• Đối tác tại điểm: ' . trim((string) $row['ten_don_vi']);
        if (!empty($row['doi_tac_lh']) || !empty($row['doi_tac_phone'])) {
            $lines[] = '  Liên hệ: ' . trim((string) ($row['doi_tac_lh'] ?? '')) . (empty($row['doi_tac_phone']) ? '' : ' · ' . trim((string) $row['doi_tac_phone']));
        }
    }
    if (!empty($row['huong_dan_name']) || !empty($row['huong_dan_phone'])) {
        $lines[] = '• HDV ghi trên lịch: ' . trim((string) ($row['huong_dan_name'] ?? '')) . (empty($row['huong_dan_phone']) ? '' : ' · ' . trim((string) $row['huong_dan_phone']));
    }
    $lines[] = '';
    $lines[] = 'Vui lòng phối hợp chuẩn bị phương tiện / đón khách / dịch vụ tại điểm theo quy trình công ty.';
    $lines[] = '';
    $lines[] = '— ' . SITE_NAME;
    $lines[] = defined('SITE_URL') ? (string) SITE_URL : '';

    $body = implode("\r\n", $lines);

    $fromEmail = 'no-reply@' . (isset($_SERVER['HTTP_HOST']) ? preg_replace('/[^a-zA-Z0-9.-]/', '', (string) $_SERVER['HTTP_HOST']) : 'localhost');
    if (strlen($fromEmail) < 10) {
        $fromEmail = 'no-reply@localhost';
    }
    $fromHeader = 'From: ' . $fromEmail . "\r\n";
    $fromHeader .= "MIME-Version: 1.0\r\n";
    $fromHeader .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $fromHeader .= "Content-Transfer-Encoding: 8bit\r\n";
    if (!empty($_SESSION['email']) && filter_var((string) $_SESSION['email'], FILTER_VALIDATE_EMAIL)) {
        $fromHeader .= 'Reply-To: ' . (string) $_SESSION['email'] . "\r\n";
    }

    foreach ($recipients as $email => $roleLabel) {
        $personalized = $body . "\r\n\r\n" . '(Gửi tới: ' . $roleLabel . ')';
        $ok = @mail($email, schedule_notify_encode_subject($subject), $personalized, $fromHeader);
        if ($ok) {
            $out['sent']++;
            $out['messages'][] = 'Đã gửi: ' . $email;
        } else {
            $out['failed']++;
            $out['messages'][] = 'Không gửi được: ' . $email;
            schedule_notify_log_fail($email, $subject);
        }
    }

    return $out;
}

// [Dòng 171 - 177]: Hàm schedule_notify_encode_subject thực hiện chuyển đổi và mã hóa tiêu đề email dạng UTF-8 sang chuẩn MIME để tránh lỗi hiển thị tiếng Việt có dấu.
function schedule_notify_encode_subject(string $subject): string
{
    if (function_exists('mb_encode_mimeheader')) {
        return mb_encode_mimeheader($subject, 'UTF-8', 'B', "\r\n");
    }
    return '=?UTF-8?B?' . base64_encode($subject) . '?=';
}

// [Dòng 179 - 187]: Hàm schedule_notify_log_fail ghi nhận chi tiết lỗi gửi email vào file logs/schedule-notify.log để phục vụ công tác giám sát, gỡ lỗi.
function schedule_notify_log_fail(string $to, string $subject): void
{
    $dir = dirname(__DIR__) . '/logs';
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        return;
    }
    $line = date('c') . "\t" . $to . "\t" . str_replace(["\r", "\n"], ' ', $subject) . "\n";
    @file_put_contents($dir . '/schedule-notify.log', $line, FILE_APPEND | LOCK_EX);
}
