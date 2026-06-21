<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/tour_documents.php';

// [Dòng 5 - 7]: Kiểm tra trạng thái đăng nhập và quyền Admin hoặc nhân viên điều phối (dieu_phoi).
if (!isLoggedIn() || (!isAdmin() && current_user_role() !== 'dieu_phoi')) {
    redirect(SITE_URL . '/dang-nhap.php?redirect=admin/');
}

// [Dòng 9 - 11]: Khởi tạo kết nối CSDL, lấy danh sách các loại mẫu văn bản có sẵn và lấy ID của đơn đặt tour từ URL GET.
$conn = getConnection();
$registry = tour_documents_registry();
$bookingId = (int) ($_GET['booking_id'] ?? 0);

// [Dòng 13 - 19]: Truy vấn lấy danh sách 80 đơn đặt tour gần đây để người dùng chọn.
$bookings = $conn->query(
    "SELECT b.B_ID, b.ma_don, b.created_at, t.ten_tour, c.Cu_Name
     FROM tbl_booking b
     JOIN tbl_tour t ON b.Tour_ID = t.Tour_ID
     JOIN tbl_customer c ON b.Cu_ID = c.Cu_ID
     ORDER BY b.created_at DESC LIMIT 80"
)->fetch_all(MYSQLI_ASSOC);

// [Dòng 21 - 23]: Thiết lập tiêu đề trang, menu điều hướng quản trị và gọi bố cục trang bắt đầu layout-start.php.
$pageTitle = 'Văn bản tour du lịch';
$adminNav = 'vanban';
require __DIR__ . '/includes/layout-start.php';
?>

            <style>
                .vb-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 14px; }
                .vb-card {
                    background: var(--white); border: 1px solid var(--border); border-radius: var(--radius);
                    padding: 16px; display: flex; flex-direction: column; gap: 8px;
                }
                .vb-card h3 { margin: 0; font-size: 15px; }
                .vb-card p { margin: 0; font-size: 13px; color: var(--text-muted); flex: 1; }
                .vb-card a { font-size: 13px; color: var(--primary); font-weight: 600; }
            </style>

            <div class="admin-container" style="max-width:1100px;margin:0 auto;">
                <h1 style="margin-bottom:8px;">Văn bản &amp; hợp đồng tour</h1>
                <p style="color:var(--text-muted);margin-bottom:24px;">
                    Mẫu văn bản hành chính công vụ — chọn đơn tour rồi mở / in từng giấy tờ.
                </p>

                <form method="get" style="background:var(--white);border:1px solid var(--border);border-radius:var(--radius);padding:20px;margin-bottom:28px;">
                    <label style="font-weight:600;display:block;margin-bottom:8px;">Chọn đơn tour</label>
                    <select name="booking_id" required style="width:100%;max-width:480px;padding:10px;border:1px solid var(--border);border-radius:8px;">
                        <option value="">— Chọn mã đơn —</option>
                        <?php foreach ($bookings as $bk): ?>
                            <option value="<?= (int) $bk['B_ID'] ?>" <?= $bookingId === (int) $bk['B_ID'] ? 'selected' : '' ?>>
                                <?= sanitize($bk['ma_don']) ?> — <?= sanitize($bk['ten_tour']) ?> (<?= sanitize($bk['Cu_Name']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn-primary" style="margin-top:12px;padding:10px 20px;">Hiển thị mẫu</button>
                </form>

                <?php if ($bookingId > 0): ?>
                    <h2 style="font-size:17px;margin-bottom:16px;">Mẫu văn bản cho đơn #<?= $bookingId ?></h2>
                    <div class="vb-grid">
                        <?php foreach ($registry as $code => $meta): ?>
                            <?php
                            $return = 'admin/van-ban-tour.php?booking_id=' . $bookingId;
                            $url = tour_documents_view_url($code, $bookingId, $return);
                            ?>
                            <div class="vb-card">
                                <h3><?= sanitize($meta['title']) ?></h3>
                                <p><?= sanitize($meta['desc']) ?></p>
                                <p style="font-size:12px;color:var(--text-muted);">Mã mẫu: <?= sanitize($meta['code']) ?></p>
                                <a href="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>">Xem văn bản →</a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p style="color:var(--text-muted);">Chọn đơn tour ở trên để quản lý danh sách văn bản.</p>
                <?php endif; ?>
            </div>

<?php require __DIR__ . '/includes/layout-end.php';
