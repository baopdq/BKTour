<?php
/**
 * Bảng tin nhắn / yêu cầu chăm sóc khách hàng (tbl_contact).
 */
declare(strict_types=1);

// [Dòng 7 - 48]: Định nghĩa hàm customer_care_schema_ensure khởi tạo bảng tbl_contact nếu chưa có, và tự động kiểm tra, bổ sung các trường nâng cấp như loại, trạng thái, ghi chú chăm sóc khách hàng.
function customer_care_schema_ensure(mysqli $conn): void
{
    static $done = false;
    if ($done) {
        return;
    }

    $conn->query(
        "CREATE TABLE IF NOT EXISTS `tbl_contact` (
            `Contact_ID` int(11) NOT NULL AUTO_INCREMENT,
            `Ho_Ten` varchar(120) NOT NULL,
            `Email` varchar(120) NOT NULL,
            `Dien_Thoai` varchar(30) NOT NULL,
            `Tieu_De` varchar(255) NOT NULL,
            `Noi_Dung` text NOT NULL,
            `loai` varchar(32) NOT NULL DEFAULT 'lien_he',
            `trang_thai` varchar(20) NOT NULL DEFAULT 'moi',
            `cs_ghi_chu` text DEFAULT NULL,
            `phan_hoi_boi` int(11) DEFAULT NULL,
            `phan_hoi_luc` datetime DEFAULT NULL,
            `Ngay_Tao` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`Contact_ID`),
            KEY `idx_contact_trang_thai` (`trang_thai`),
            KEY `idx_contact_ngay` (`Ngay_Tao`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    foreach ([
        'loai' => "varchar(32) NOT NULL DEFAULT 'lien_he' AFTER `Noi_Dung`",
        'trang_thai' => "varchar(20) NOT NULL DEFAULT 'moi' AFTER `loai`",
        'cs_ghi_chu' => 'text DEFAULT NULL AFTER `trang_thai`',
        'phan_hoi_boi' => 'int(11) DEFAULT NULL AFTER `cs_ghi_chu`',
        'phan_hoi_luc' => 'datetime DEFAULT NULL AFTER `phan_hoi_boi`',
    ] as $col => $def) {
        $chk = @$conn->query("SHOW COLUMNS FROM `tbl_contact` LIKE '$col'");
        if ($chk && $chk->num_rows === 0) {
            @$conn->query("ALTER TABLE `tbl_contact` ADD COLUMN `$col` $def");
        }
    }

    $done = true;
}

// [Dòng 51 - 59]: Định nghĩa hàm customer_care_status_labels trả về mảng ánh xạ các trạng thái xử lý yêu cầu chăm sóc khách hàng sang nhãn tiếng Việt tương ứng.
function customer_care_status_labels(): array
{
    return [
        'moi' => 'Mới',
        'dang_xu_ly' => 'Đang xử lý',
        'da_phan_hoi' => 'Đã phản hồi',
        'dong' => 'Đóng',
    ];
}

// [Dòng 62 - 70]: Định nghĩa hàm customer_care_loai_labels trả về mảng phân loại hình thức yêu cầu chăm sóc khách hàng (như tư vấn, hỗ trợ đơn đặt, phản hồi khiếu nại).
function customer_care_loai_labels(): array
{
    return [
        'tu_van' => 'Tư vấn tour',
        'ho_tro_don' => 'Hỗ trợ đơn đặt',
        'lien_he' => 'Liên hệ chung',
        'khieu_nai' => 'Khiếu nại / góp ý',
    ];
}

// [Dòng 72 - 75]: Hàm customer_care_valid_status kiểm tra chuỗi trạng thái đưa vào có nằm trong danh mục hợp lệ hay không.
function customer_care_valid_status(string $st): bool
{
    return isset(customer_care_status_labels()[$st]);
}

// [Dòng 77 - 80]: Hàm customer_care_valid_loai kiểm tra chuỗi loại liên hệ đưa vào có nằm trong danh mục được hỗ trợ hay không.
function customer_care_valid_loai(string $loai): bool
{
    return isset(customer_care_loai_labels()[$loai]);
}

// [Dòng 82 - 88]: Hàm customer_care_count_by_status thực hiện đếm số lượng bản ghi liên hệ trong cơ sở dữ liệu dựa theo trạng thái cụ thể được yêu cầu.
function customer_care_count_by_status(mysqli $conn, string $status): int
{
    customer_care_schema_ensure($conn);
    $st = $conn->real_escape_string($status);
    $r = $conn->query("SELECT COUNT(*) c FROM tbl_contact WHERE trang_thai = '$st'");
    return $r ? (int) $r->fetch_assoc()['c'] : 0;
}
