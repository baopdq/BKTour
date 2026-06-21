<?php
/**
 * Bổ sung cột gắn tài khoản với nhà xe / đối tác địa điểm (role nha_xe, doi_tac).
 * Gọi user_roles_schema_ensure($conn) sau khi có kết nối (từ getConnection).
 */
// [Dòng 6 - 27]: Định nghĩa hàm user_roles_schema_ensure thực hiện tự động kiểm tra và bổ sung các trường liên kết nhà xe, đối tác điểm đến vào bảng người dùng (tbl_customer) nếu chưa có.
function user_roles_schema_ensure(mysqli $conn): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    $col = static function (mysqli $c, string $table, string $name): bool {
        $t = $c->real_escape_string($table);
        $n = $c->real_escape_string($name);
        $r = @$c->query("SHOW COLUMNS FROM `$t` LIKE '$n'");
        return $r && $r->num_rows > 0;
    };

    if (!$col($conn, 'tbl_customer', 'linked_nha_xe_id')) {
        @$conn->query('ALTER TABLE `tbl_customer` ADD COLUMN `linked_nha_xe_id` int(11) DEFAULT NULL AFTER `role`');
    }
    if (!$col($conn, 'tbl_customer', 'linked_doi_tac_id')) {
        @$conn->query('ALTER TABLE `tbl_customer` ADD COLUMN `linked_doi_tac_id` int(11) DEFAULT NULL AFTER `linked_nha_xe_id`');
    }
}
