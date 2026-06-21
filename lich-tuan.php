<?php
// [Dòng 1 - 4]: Nạp cấu hình, kết nối cơ sở dữ liệu và đảm bảo bảng hình ảnh tour hoạt động ổn định.
require_once __DIR__ . '/includes/config.php';
$conn = getConnection();
ensureTourImagesTable($conn);

// [Dòng 5 - 6]: Nhận diện tham số điểm xuất phát (xuat_phat) từ URL và lấy danh mục các điểm xuất phát khả dụng có tour.
$xuat_phat = isset($_GET['xuat_phat']) ? max(0, (int) $_GET['xuat_phat']) : 0;
$departure_dests = tour_departure_destinations($conn);

// [Dòng 8 - 11]: Tạo điều kiện lọc SQL động để lọc danh sách các tour theo điểm khởi hành nếu người dùng có chọn bộ lọc.
$where = "WHERE t.trang_thai = 'active'";
if ($xuat_phat > 0) {
    $where .= ' AND t.xuat_phat_dest_id = ' . $xuat_phat;
}

// [Dòng 13 - 22]: Thực hiện truy vấn danh sách tour du lịch đang hoạt động cùng với điểm đến và điểm xuất phát tương ứng, sắp xếp theo tên.
$tours = $conn->query(
    "SELECT t.Tour_ID, t.ten_tour, t.Price_Adult, t.Tour_Image,
            d.Dest_Name, xd.Dest_Name AS Xuat_Phat_Name
     FROM tbl_tour t
     LEFT JOIN tbl_destination d ON t.Dest_ID = d.Dest_ID
     LEFT JOIN tbl_destination xd ON t.xuat_phat_dest_id = xd.Dest_ID
     $where
     ORDER BY xd.Dest_Name, t.ten_tour"
)->fetch_all(MYSQLI_ASSOC);

// [Dòng 23 - 25]: Khởi tạo tiêu đề trang lịch tuần và nạp tệp header.php giao diện.
$pageTitle = 'Lịch khởi hành theo tuần';
require __DIR__ . '/includes/header.php';
?>

<?php
// [Dòng 27 - 32]: Khởi tạo vùng hiển thị chính và tiêu đề giới thiệu chức năng lịch luân phiên hàng tuần.
?>
<div class="container" style="margin-top: 100px; margin-bottom: 60px;">
    <h1 style="margin-bottom: 8px;">Lịch luân phiên hàng tuần</h1>
    <p style="color: var(--text-muted); margin-bottom: 24px;">
        Các tour có khung giờ cố định theo thứ — lịch cụ thể được tự động mở bán trước vài tuần.
    </p>

    <?php
// [Dòng 33 - 50]: Biểu mẫu HTML hỗ trợ người dùng lọc nhanh danh sách lịch khởi hành theo các điểm xuất phát.
?>
<div style="background: var(--white); padding: 20px; border-radius: var(--radius); border: 1px solid var(--border); margin-bottom: 28px;">
        <form method="GET" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end;">
            <div style="flex: 1; min-width: 200px;">
                <label style="display: block; font-weight: 600; margin-bottom: 8px;">Lọc theo điểm xuất phát</label>
                <select name="xuat_phat" style="width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: var(--radius-sm);">
                    <option value="0">Tất cả</option>
                    <?php foreach ($departure_dests as $drow): ?>
                        <option value="<?= (int) $drow['Dest_ID'] ?>" <?= $xuat_phat === (int) $drow['Dest_ID'] ? 'selected' : '' ?>>
                            <?= sanitize($drow['Dest_Name']) ?> (<?= (int) $drow['tour_count'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn-primary" style="padding: 10px 20px;">Lọc</button>
            <a href="lich-tuan.php" class="btn-outline" style="padding: 10px 20px;">Xóa lọc</a>
            <a href="danh-sach-tour.php<?= $xuat_phat ? '?xuat_phat=' . $xuat_phat : '' ?>" class="btn-outline" style="padding: 10px 20px;">Danh sách tour</a>
        </form>
    </div>

    <?php
// [Dòng 52 - 54]: Hiển thị thông báo trống nếu không tìm thấy bất kỳ tour nào phù hợp với bộ lọc hiện tại.
if ($tours === []): ?>
        <p style="text-align: center; color: var(--text-muted); padding: 40px;">Chưa có tour phù hợp bộ lọc.</p>
    <?php else: ?>
        <div style="display: grid; gap: 20px;">
            <?php
// [Dòng 55 - 66]: Vòng lặp duyệt qua danh sách các tour để truy vấn chi tiết khung lịch cố định hàng tuần và các ngày mở bán sắp tới trong DB.
foreach ($tours as $tour):
                $tid = (int) $tour['Tour_ID'];
                $slots = tbl_tour_weekly_slots_for_tour($conn, $tid);
                $nextSched = tour_next_open_schedule($conn, $tid);
                $upcoming = $conn->query(
                    "SELECT ngay_khai_hanh, gio_xuat_phat, so_cho_con
                     FROM tbl_departure_schedule
                     WHERE tour_id = $tid AND COALESCE(da_chot, 0) = 0 AND ngay_khai_hanh > CURDATE()
                     ORDER BY ngay_khai_hanh ASC LIMIT 6"
                )->fetch_all(MYSQLI_ASSOC);
            ?>
            <?php
// [Dòng 67 - 86]: Hiển thị thẻ thông tin chung của tour bao gồm tên tour, điểm đến, điểm xuất phát, mức giá và các nút bấm chi tiết/đặt tour.
?>
<article style="background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 20px;">
                <div style="display: flex; flex-wrap: wrap; gap: 16px; justify-content: space-between; align-items: flex-start;">
                    <div>
                        <h2 style="font-size: 20px; margin: 0 0 8px;">
                            <a href="chi-tiet-tour.php?id=<?= $tid ?>" style="color: inherit;"><?= sanitize($tour['ten_tour']) ?></a>
                        </h2>
                        <p style="margin: 0; color: var(--text-muted); font-size: 14px;">
                            Đến: <?= sanitize($tour['Dest_Name'] ?? '—') ?>
                            <?php if (!empty($tour['Xuat_Phat_Name'])): ?>
                                · 🚌 Xuất phát: <strong><?= sanitize($tour['Xuat_Phat_Name']) ?></strong>
                            <?php endif; ?>
                            · <?= formatPrice($tour['Price_Adult']) ?>
                        </p>
                    </div>
                    <div style="display:flex; gap:8px; align-items:center;">
                        <a href="chi-tiet-tour.php?id=<?= $tid ?>" class="btn-outline" style="padding: 8px 14px; font-size: 14px;">Chi tiết</a>
                        <a href="chi-tiet-tour.php?id=<?= $tid ?>" class="btn-primary" style="padding: 8px 16px; font-size: 14px;">Đặt tour</a>
                    </div>
                </div>

                <?php
// [Dòng 87 - 106]: Hiển thị danh sách các khung giờ/thứ cố định lặp lại hàng tuần của tour hoặc thông báo chưa cấu hình.
if ($slots !== []): ?>
                    <div style="margin-top: 16px;">
                        <strong style="font-size: 14px;">Khung cố định hàng tuần:</strong>
                        <ul style="margin: 8px 0 0; padding-left: 20px; font-size: 14px; color: var(--text);">
                            <?php foreach ($slots as $sl): ?>
                                <li>
                                    <?= tour_weekly_thu_label((int) $sl['thu_trong_tuan']) ?>
                                    <?php if (!empty($sl['gio_xuat_phat'])): ?> — <?= sanitize($sl['gio_xuat_phat']) ?><?php endif; ?>
                                    · <?= (int) $sl['so_cho_mac_dinh'] ?> chỗ
                                    <?php if (!empty($sl['diem_don_chinh'])): ?>
                                        <br><span style="color: var(--text-muted); font-size: 13px;">Đón: <?= sanitize($sl['diem_don_chinh']) ?></span>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php else: ?>
                    <p style="margin-top: 12px; font-size: 13px; color: var(--text-muted);">Chưa cấu hình khung tuần — quản lý lịch ngày cụ thể bên dưới hoặc tại trang tour.</p>
                <?php endif; ?>

                <?php
// [Dòng 107 - 124]: Hiển thị các ngày khởi hành cụ thể sắp tới cùng trạng thái số lượng chỗ còn khả dụng cho khách đặt giữ chỗ.
if ($upcoming !== []): ?>
                    <div style="margin-top: 14px;">
                        <strong style="font-size: 14px;">Ngày mở bán sắp tới:</strong>
                        <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-top: 8px;">
                            <?php foreach ($upcoming as $u): ?>
                                <span style="background: var(--bg); padding: 6px 12px; border-radius: 20px; font-size: 13px;">
                                    <?= date('d/m', strtotime($u['ngay_khai_hanh'])) ?>
                                    <?php if (!empty($u['gio_xuat_phat'])): ?> · <?= sanitize($u['gio_xuat_phat']) ?><?php endif; ?>
                                    · còn <?= (int) $u['so_cho_con'] ?> chỗ
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php elseif ($nextSched): ?>
                    <p style="margin-top: 12px; font-size: 13px;">Khởi hành gần nhất: <strong><?= date('d/m/Y', strtotime($nextSched['ngay_khai_hanh'])) ?></strong></p>
                <?php endif; ?>
            </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php // [Dòng 129 - 130]: Nhúng chân trang giao diện và đóng kết nối cơ sở dữ liệu MySQL đang mở.
require __DIR__ . '/includes/footer.php'; $conn->close(); ?>
