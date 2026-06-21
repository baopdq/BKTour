<?php
/**
 * Đối tác địa điểm + nhà xe + xe; gắn vào lịch khởi hành; đơn đặt lưu schedule_id.
 * Khóa ngoại: dest→tbl_destination, xe→tbl_vehicle, lịch→tbl_departure_schedule, đơn→tbl_booking.
 * Gọi transport_partner_schema_ensure($conn) sau khi có kết nối MySQLi.
 */

// [Dòng 11 - 17]: Hàm transport_partner_constraint_exists kiểm tra sự tồn tại của ràng buộc khóa ngoại cụ thể trong cơ sở dữ liệu hiện hành.
function transport_partner_constraint_exists(mysqli $conn, string $constraintName): bool
{
    $n = $conn->real_escape_string($constraintName);
    $r = @$conn->query("SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
        WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME = '$n' AND CONSTRAINT_TYPE = 'FOREIGN KEY' LIMIT 1");
    return $r && $r->num_rows > 0;
}

// [Dòng 22 - 29]: Hàm transport_partner_orphan_cleanup xử lý làm sạch các dữ liệu mồ côi (mất liên kết hợp lệ) trước khi thiết lập ràng buộc khóa ngoại để tránh lỗi.
function transport_partner_orphan_cleanup(mysqli $conn): void
{
    @$conn->query('UPDATE `tbl_booking` b LEFT JOIN `tbl_departure_schedule` lk ON b.`schedule_id` = lk.`id` SET b.`schedule_id` = NULL WHERE b.`schedule_id` IS NOT NULL AND lk.`id` IS NULL');
    @$conn->query('UPDATE `tbl_departure_schedule` lk LEFT JOIN `tbl_vehicle` x ON lk.`xe_id` = x.`id` SET lk.`xe_id` = NULL WHERE lk.`xe_id` IS NOT NULL AND x.`id` IS NULL');
    @$conn->query('UPDATE `tbl_departure_schedule` lk LEFT JOIN `tbl_destination_partner` d ON lk.`doi_tac_diem_id` = d.`id` SET lk.`doi_tac_diem_id` = NULL WHERE lk.`doi_tac_diem_id` IS NOT NULL AND d.`id` IS NULL');
    @$conn->query('DELETE x FROM `tbl_vehicle` x LEFT JOIN `tbl_transport_provider` n ON x.`nha_xe_id` = n.`id` WHERE n.`id` IS NULL');
    @$conn->query('DELETE d FROM `tbl_destination_partner` d LEFT JOIN `tbl_destination` t ON d.`dest_id` = t.`Dest_ID` WHERE t.`Dest_ID` IS NULL');
}

// [Dòng 34 - 53]: Hàm transport_partner_add_foreign_keys tự động kiểm tra và thêm các ràng buộc khóa ngoại chính yếu để bảo toàn tính toàn vẹn dữ liệu trong DB.
function transport_partner_add_foreign_keys(mysqli $conn): void
{
    transport_partner_orphan_cleanup($conn);

    if (!transport_partner_constraint_exists($conn, 'fk_dtd_dest')) {
        @$conn->query('ALTER TABLE `tbl_destination_partner` ADD CONSTRAINT `fk_dtd_dest` FOREIGN KEY (`dest_id`) REFERENCES `tbl_destination` (`Dest_ID`) ON DELETE RESTRICT ON UPDATE CASCADE');
    }
    if (!transport_partner_constraint_exists($conn, 'fk_xe_nha_xe')) {
        @$conn->query('ALTER TABLE `tbl_vehicle` ADD CONSTRAINT `fk_xe_nha_xe` FOREIGN KEY (`nha_xe_id`) REFERENCES `tbl_transport_provider` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE');
    }
    if (!transport_partner_constraint_exists($conn, 'fk_lich_xe')) {
        @$conn->query('ALTER TABLE `tbl_departure_schedule` ADD CONSTRAINT `fk_lich_xe` FOREIGN KEY (`xe_id`) REFERENCES `tbl_vehicle` (`id`) ON DELETE SET NULL ON UPDATE CASCADE');
    }
    if (!transport_partner_constraint_exists($conn, 'fk_lich_doi_tac')) {
        @$conn->query('ALTER TABLE `tbl_departure_schedule` ADD CONSTRAINT `fk_lich_doi_tac` FOREIGN KEY (`doi_tac_diem_id`) REFERENCES `tbl_destination_partner` (`id`) ON DELETE SET NULL ON UPDATE CASCADE');
    }
    if (!transport_partner_constraint_exists($conn, 'fk_booking_lich')) {
        @$conn->query('ALTER TABLE `tbl_booking` ADD CONSTRAINT `fk_booking_lich` FOREIGN KEY (`schedule_id`) REFERENCES `tbl_departure_schedule` (`id`) ON DELETE SET NULL ON UPDATE CASCADE');
    }
}

// [Dòng 58 - 143]: Hàm transport_partner_schema_ensure đảm bảo khởi tạo đầy đủ các bảng đối tác vận chuyển, xe cộ, đối tác điểm đến và bổ sung các trường nghiệp vụ mở rộng cho bảng lịch trình, bảng đơn đặt tour.
function transport_partner_schema_ensure(mysqli $conn): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    $conn->query("CREATE TABLE IF NOT EXISTS `tbl_transport_provider` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `ten_nha_xe` varchar(255) NOT NULL,
        `dien_thoai` varchar(50) DEFAULT NULL,
        `email` varchar(120) DEFAULT NULL,
        `ghi_chu` text DEFAULT NULL,
        `trang_thai` varchar(20) NOT NULL DEFAULT 'active',
        `created_at` datetime DEFAULT current_timestamp(),
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $conn->query("CREATE TABLE IF NOT EXISTS `tbl_vehicle` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `nha_xe_id` int(11) NOT NULL,
        `bien_so` varchar(30) NOT NULL,
        `ten_loai_xe` varchar(120) DEFAULT NULL,
        `so_ghe` int(11) NOT NULL DEFAULT 29,
        `trang_thai` varchar(20) NOT NULL DEFAULT 'active',
        `created_at` datetime DEFAULT current_timestamp(),
        PRIMARY KEY (`id`),
        KEY `idx_xe_nha` (`nha_xe_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $conn->query("CREATE TABLE IF NOT EXISTS `tbl_destination_partner` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `dest_id` int(11) NOT NULL,
        `ten_don_vi` varchar(255) NOT NULL,
        `nguoi_lien_he` varchar(120) DEFAULT NULL,
        `dien_thoai` varchar(50) DEFAULT NULL,
        `email` varchar(120) DEFAULT NULL,
        `ghi_chu` text DEFAULT NULL,
        `trang_thai` varchar(20) NOT NULL DEFAULT 'active',
        `created_at` datetime DEFAULT current_timestamp(),
        PRIMARY KEY (`id`),
        KEY `idx_dtd_dest` (`dest_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $col = static function (mysqli $c, string $table, string $name): bool {
        $t = $c->real_escape_string($table);
        $n = $c->real_escape_string($name);
        $r = @$c->query("SHOW COLUMNS FROM `$t` LIKE '$n'");
        return $r && $r->num_rows > 0;
    };

    if (!$col($conn, 'tbl_departure_schedule', 'doi_tac_diem_id')) {
        @$conn->query('ALTER TABLE `tbl_departure_schedule` ADD COLUMN `doi_tac_diem_id` int(11) DEFAULT NULL AFTER `so_cho_con`');
    }
    if (!$col($conn, 'tbl_departure_schedule', 'xe_id')) {
        @$conn->query('ALTER TABLE `tbl_departure_schedule` ADD COLUMN `xe_id` int(11) DEFAULT NULL AFTER `doi_tac_diem_id`');
    }
    if (!$col($conn, 'tbl_departure_schedule', 'diem_don_chinh')) {
        @$conn->query('ALTER TABLE `tbl_departure_schedule` ADD COLUMN `diem_don_chinh` varchar(500) DEFAULT NULL AFTER `xe_id`');
    }
    if (!$col($conn, 'tbl_departure_schedule', 'gio_xuat_phat')) {
        @$conn->query('ALTER TABLE `tbl_departure_schedule` ADD COLUMN `gio_xuat_phat` varchar(10) DEFAULT NULL AFTER `diem_don_chinh`');
    }
    if (!$col($conn, 'tbl_departure_schedule', 'da_chot')) {
        @$conn->query('ALTER TABLE `tbl_departure_schedule` ADD COLUMN `da_chot` tinyint(1) NOT NULL DEFAULT 0 AFTER `gio_xuat_phat`');
    }
    if (!$col($conn, 'tbl_departure_schedule', 'ngay_chot')) {
        @$conn->query('ALTER TABLE `tbl_departure_schedule` ADD COLUMN `ngay_chot` datetime DEFAULT NULL AFTER `da_chot`');
    }
    if (!$col($conn, 'tbl_departure_schedule', 'huong_dan_name')) {
        @$conn->query('ALTER TABLE `tbl_departure_schedule` ADD COLUMN `huong_dan_name` varchar(255) DEFAULT NULL AFTER `ngay_chot`');
    }
    if (!$col($conn, 'tbl_departure_schedule', 'huong_dan_phone')) {
        @$conn->query('ALTER TABLE `tbl_departure_schedule` ADD COLUMN `huong_dan_phone` varchar(50) DEFAULT NULL AFTER `huong_dan_name`');
    }
    if (!$col($conn, 'tbl_departure_schedule', 'huong_dan_email')) {
        @$conn->query('ALTER TABLE `tbl_departure_schedule` ADD COLUMN `huong_dan_email` varchar(120) DEFAULT NULL AFTER `huong_dan_phone`');
    }
    if (!$col($conn, 'tbl_booking', 'schedule_id')) {
        @$conn->query('ALTER TABLE `tbl_booking` ADD COLUMN `schedule_id` int(11) DEFAULT NULL AFTER `Tour_ID`');
    }

    transport_partner_add_foreign_keys($conn);
    departure_schedule_apply_auto_chot($conn);
}

// [Dòng 148 - 156]: Hàm departure_schedule_apply_auto_chot thực hiện tự động đóng/chốt trạng thái các lịch khởi hành đã hết chỗ trống hoặc đã quá hạn khởi hành.
function departure_schedule_apply_auto_chot(mysqli $conn): void
{
    $r = @$conn->query("SHOW COLUMNS FROM `tbl_departure_schedule` LIKE 'da_chot'");
    if (!$r || $r->num_rows === 0) {
        return;
    }
    @$conn->query('UPDATE `tbl_departure_schedule` SET `da_chot` = 1, `ngay_chot` = COALESCE(`ngay_chot`, NOW()) WHERE `da_chot` = 0 AND `so_cho_con` <= 0');
    @$conn->query('UPDATE `tbl_departure_schedule` SET `da_chot` = 1, `ngay_chot` = COALESCE(`ngay_chot`, NOW()) WHERE `da_chot` = 0 AND `ngay_khai_hanh` <= CURDATE()');
}
