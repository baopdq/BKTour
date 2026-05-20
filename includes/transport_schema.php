<?php
/**
 * Đối tác địa điểm + nhà xe + xe; gắn vào lịch khởi hành; đơn đặt lưu schedule_id.
 * Khóa ngoại: dest→tbldestination, xe→nha_xe, lịch→xe/đối tác, đơn→lịch.
 * Gọi transport_partner_schema_ensure($conn) sau khi có kết nối MySQLi.
 */
function transport_partner_constraint_exists(mysqli $conn, string $constraintName): bool
{
    $n = $conn->real_escape_string($constraintName);
    $r = @$conn->query("SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
        WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME = '$n' AND CONSTRAINT_TYPE = 'FOREIGN KEY' LIMIT 1");
    return $r && $r->num_rows > 0;
}

/**
 * Dọn tham chiếu không hợp lệ trước khi thêm / dùng FK.
 */
function transport_partner_orphan_cleanup(mysqli $conn): void
{
    @$conn->query('UPDATE `tblbooking` b LEFT JOIN `lich_khai_hanh` lk ON b.`schedule_id` = lk.`id` SET b.`schedule_id` = NULL WHERE b.`schedule_id` IS NOT NULL AND lk.`id` IS NULL');
    @$conn->query('UPDATE `lich_khai_hanh` lk LEFT JOIN `xe` x ON lk.`xe_id` = x.`id` SET lk.`xe_id` = NULL WHERE lk.`xe_id` IS NOT NULL AND x.`id` IS NULL');
    @$conn->query('UPDATE `lich_khai_hanh` lk LEFT JOIN `doi_tac_diem_den` d ON lk.`doi_tac_diem_id` = d.`id` SET lk.`doi_tac_diem_id` = NULL WHERE lk.`doi_tac_diem_id` IS NOT NULL AND d.`id` IS NULL');
    @$conn->query('DELETE x FROM `xe` x LEFT JOIN `nha_xe` n ON x.`nha_xe_id` = n.`id` WHERE n.`id` IS NULL');
    @$conn->query('DELETE d FROM `doi_tac_diem_den` d LEFT JOIN `tbldestination` t ON d.`dest_id` = t.`Dest_ID` WHERE t.`Dest_ID` IS NULL');
}

function transport_partner_add_foreign_keys(mysqli $conn): void
{
    transport_partner_orphan_cleanup($conn);

    if (!transport_partner_constraint_exists($conn, 'fk_dtd_dest')) {
        @$conn->query('ALTER TABLE `doi_tac_diem_den` ADD CONSTRAINT `fk_dtd_dest` FOREIGN KEY (`dest_id`) REFERENCES `tbldestination` (`Dest_ID`) ON DELETE RESTRICT ON UPDATE CASCADE');
    }
    if (!transport_partner_constraint_exists($conn, 'fk_xe_nha_xe')) {
        @$conn->query('ALTER TABLE `xe` ADD CONSTRAINT `fk_xe_nha_xe` FOREIGN KEY (`nha_xe_id`) REFERENCES `nha_xe` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE');
    }
    if (!transport_partner_constraint_exists($conn, 'fk_lich_xe')) {
        @$conn->query('ALTER TABLE `lich_khai_hanh` ADD CONSTRAINT `fk_lich_xe` FOREIGN KEY (`xe_id`) REFERENCES `xe` (`id`) ON DELETE SET NULL ON UPDATE CASCADE');
    }
    if (!transport_partner_constraint_exists($conn, 'fk_lich_doi_tac')) {
        @$conn->query('ALTER TABLE `lich_khai_hanh` ADD CONSTRAINT `fk_lich_doi_tac` FOREIGN KEY (`doi_tac_diem_id`) REFERENCES `doi_tac_diem_den` (`id`) ON DELETE SET NULL ON UPDATE CASCADE');
    }
    if (!transport_partner_constraint_exists($conn, 'fk_booking_lich')) {
        @$conn->query('ALTER TABLE `tblbooking` ADD CONSTRAINT `fk_booking_lich` FOREIGN KEY (`schedule_id`) REFERENCES `lich_khai_hanh` (`id`) ON DELETE SET NULL ON UPDATE CASCADE');
    }
}

function transport_partner_schema_ensure(mysqli $conn): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    $conn->query("CREATE TABLE IF NOT EXISTS `nha_xe` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `ten_nha_xe` varchar(255) NOT NULL,
        `dien_thoai` varchar(50) DEFAULT NULL,
        `email` varchar(120) DEFAULT NULL,
        `ghi_chu` text DEFAULT NULL,
        `trang_thai` varchar(20) NOT NULL DEFAULT 'active',
        `created_at` datetime DEFAULT current_timestamp(),
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $conn->query("CREATE TABLE IF NOT EXISTS `xe` (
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

    $conn->query("CREATE TABLE IF NOT EXISTS `doi_tac_diem_den` (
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

    if (!$col($conn, 'lich_khai_hanh', 'doi_tac_diem_id')) {
        @$conn->query('ALTER TABLE `lich_khai_hanh` ADD COLUMN `doi_tac_diem_id` int(11) DEFAULT NULL AFTER `so_cho_con`');
    }
    if (!$col($conn, 'lich_khai_hanh', 'xe_id')) {
        @$conn->query('ALTER TABLE `lich_khai_hanh` ADD COLUMN `xe_id` int(11) DEFAULT NULL AFTER `doi_tac_diem_id`');
    }
    if (!$col($conn, 'lich_khai_hanh', 'diem_don_chinh')) {
        @$conn->query('ALTER TABLE `lich_khai_hanh` ADD COLUMN `diem_don_chinh` varchar(500) DEFAULT NULL AFTER `xe_id`');
    }
    if (!$col($conn, 'lich_khai_hanh', 'gio_xuat_phat')) {
        @$conn->query('ALTER TABLE `lich_khai_hanh` ADD COLUMN `gio_xuat_phat` varchar(10) DEFAULT NULL AFTER `diem_don_chinh`');
    }
    if (!$col($conn, 'lich_khai_hanh', 'da_chot')) {
        @$conn->query('ALTER TABLE `lich_khai_hanh` ADD COLUMN `da_chot` tinyint(1) NOT NULL DEFAULT 0 AFTER `gio_xuat_phat`');
    }
    if (!$col($conn, 'lich_khai_hanh', 'ngay_chot')) {
        @$conn->query('ALTER TABLE `lich_khai_hanh` ADD COLUMN `ngay_chot` datetime DEFAULT NULL AFTER `da_chot`');
    }
    if (!$col($conn, 'lich_khai_hanh', 'huong_dan_name')) {
        @$conn->query('ALTER TABLE `lich_khai_hanh` ADD COLUMN `huong_dan_name` varchar(255) DEFAULT NULL AFTER `ngay_chot`');
    }
    if (!$col($conn, 'lich_khai_hanh', 'huong_dan_phone')) {
        @$conn->query('ALTER TABLE `lich_khai_hanh` ADD COLUMN `huong_dan_phone` varchar(50) DEFAULT NULL AFTER `huong_dan_name`');
    }
    if (!$col($conn, 'lich_khai_hanh', 'huong_dan_email')) {
        @$conn->query('ALTER TABLE `lich_khai_hanh` ADD COLUMN `huong_dan_email` varchar(120) DEFAULT NULL AFTER `huong_dan_phone`');
    }
    if (!$col($conn, 'tblbooking', 'schedule_id')) {
        @$conn->query('ALTER TABLE `tblbooking` ADD COLUMN `schedule_id` int(11) DEFAULT NULL AFTER `Tour_ID`');
    }

    transport_partner_add_foreign_keys($conn);
    lich_khai_hanh_apply_auto_chot($conn);
}

/**
 * Chốt lịch khởi hành (không còn nhận đặt chỗ):
 * — Hết chỗ (so_cho_con <= 0) bất kể còn bao nhiêu ngày;
 * — Đến hoặc qua ngày chạy (ngay_khai_hanh <= hôm nay), kể cả chưa đủ chỗ.
 */
function lich_khai_hanh_apply_auto_chot(mysqli $conn): void
{
    $r = @$conn->query("SHOW COLUMNS FROM `lich_khai_hanh` LIKE 'da_chot'");
    if (!$r || $r->num_rows === 0) {
        return;
    }
    @$conn->query('UPDATE `lich_khai_hanh` SET `da_chot` = 1, `ngay_chot` = COALESCE(`ngay_chot`, NOW()) WHERE `da_chot` = 0 AND `so_cho_con` <= 0');
    @$conn->query('UPDATE `lich_khai_hanh` SET `da_chot` = 1, `ngay_chot` = COALESCE(`ngay_chot`, NOW()) WHERE `da_chot` = 0 AND `ngay_khai_hanh` <= CURDATE()');
}
