<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/partner_ledger_schema.php';

// [Dòng 5 - 7]: Kiểm tra trạng thái đăng nhập và quyền truy cập Admin của người dùng.
if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/dang-nhap.php?redirect=admin/');
}

// [Dòng 9 - 10]: Kết nối CSDL và lấy nhãn tiếng Việt của các trạng thái đối soát.
$conn = getConnection();
$statusLabels = partner_ledger_status_labels();

// [Dòng 12 - 16]: Lấy mã đối tác (GET) và tháng đối soát dạng YYYY-MM. Nếu tháng không đúng định dạng, mặc định dùng tháng hiện tại.
$dt_id = (int) ($_GET['doi_tac_id'] ?? 0);
$month = trim((string) ($_GET['thang'] ?? date('Y-m')));
if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}

// [Dòng 18 - 40]: Xử lý yêu cầu POST gửi lên (duyệt đối soát hoặc từ chối/trả lại các giao dịch trong tháng đó), chạy đồng bộ doanh thu và chuyển hướng.
$notice = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $dt_id > 0) {
    $action = (string) ($_POST['action'] ?? '');
    $mEsc = $conn->real_escape_string($month);
    if ($action === 'duyet') {
        $conn->query(
            "UPDATE tbl_partner_ledger SET trang_thai = 'admin_duyet'
             WHERE doi_tac_diem_id = $dt_id AND trang_thai = 'doi_tac_xac_nhan'
               AND DATE_FORMAT(ngay_giao_dich, '%Y-%m') = '$mEsc'"
        );
        $notice = 'Đã duyệt ' . $conn->affected_rows . ' dòng.';
    } elseif ($action === 'tu_choi') {
        $conn->query(
            "UPDATE tbl_partner_ledger SET trang_thai = 'tu_choi'
             WHERE doi_tac_diem_id = $dt_id AND trang_thai IN ('cho_doi_soat','doi_tac_xac_nhan')
               AND DATE_FORMAT(ngay_giao_dich, '%Y-%m') = '$mEsc'"
        );
        $notice = 'Đã từ chối / trả lại ' . $conn->affected_rows . ' dòng.';
    }
    partner_ledger_sync_revenue_splits($conn, $dt_id);
    header('Location: doi-tac-doi-soat.php?doi_tac_id=' . $dt_id . '&thang=' . rawurlencode($month) . '&ok=1');
    exit;
}

// [Dòng 42 - 49]: Truy vấn lấy toàn bộ danh sách các đối tác điểm đến đang hoạt động cùng số lượng giao dịch chờ duyệt của họ.
$partners = $conn->query(
    "SELECT d.id, d.ten_don_vi, td.Dest_Name,
        (SELECT COUNT(*) FROM tbl_partner_ledger l WHERE l.doi_tac_diem_id = d.id AND l.trang_thai = 'doi_tac_xac_nhan') AS cho_duyet
     FROM tbl_destination_partner d
     LEFT JOIN tbl_destination td ON d.dest_id = td.Dest_ID
     WHERE d.trang_thai = 'active'
     ORDER BY cho_duyet DESC, td.Dest_Name, d.ten_don_vi"
)->fetch_all(MYSQLI_ASSOC);

// [Dòng 51 - 65]: Nếu đã chọn đối tác cụ thể, đồng bộ hóa dữ liệu doanh thu chia sẻ, lấy tổng thu/chi và danh sách các dòng đối soát cụ thể.
$detailRows = [];
$detailTotals = ['thu' => 0, 'chi' => 0, 'con_lai' => 0];
$partnerName = '';
if ($dt_id > 0) {
    partner_ledger_sync_revenue_splits($conn, $dt_id);
    $detailTotals = partner_ledger_totals($conn, $dt_id, $month);
    $p = $conn->query("SELECT ten_don_vi FROM tbl_destination_partner WHERE id = $dt_id")->fetch_assoc();
    $partnerName = (string) ($p['ten_don_vi'] ?? '');
    $mEsc = $conn->real_escape_string($month);
    $detailRows = $conn->query(
        "SELECT * FROM tbl_partner_ledger
         WHERE doi_tac_diem_id = $dt_id AND DATE_FORMAT(ngay_giao_dich, '%Y-%m') = '$mEsc'
         ORDER BY ngay_giao_dich DESC, id DESC"
    )->fetch_all(MYSQLI_ASSOC);
}

// [Dòng 67 - 70]: Cấu hình tiêu đề trang, biến trạng thái menu điều hướng hiện tại và nạp file layout-start.php.
$pageTitle = 'Đối soát đối tác';
$adminNav = 'doi-soat';
require __DIR__ . '/includes/layout-start.php';
?>

            <div class="admin-container" style="max-width:1100px;margin:0 auto;">
                <h1 style="margin-bottom:8px;">Đối soát thu chi đối tác</h1>
                <p style="color:var(--text-muted);margin-bottom:20px;">Duyệt sổ thu chi sau khi đối tác gửi xác nhận.</p>

                <?php if ($notice !== ''): ?>
                    <div style="background:#d4edda;padding:12px;border-radius:8px;margin-bottom:16px;"><?= sanitize($notice) ?></div>
                <?php endif; ?>

                <div style="display:grid;grid-template-columns:280px 1fr;gap:24px;">
                    <div>
                        <h2 style="font-size:15px;margin-bottom:12px;">Đối tác</h2>
                        <div style="background:var(--white);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;">
                            <?php foreach ($partners as $p): ?>
                                <a href="?doi_tac_id=<?= (int) $p['id'] ?>&thang=<?= rawurlencode($month) ?>"
                                   style="display:block;padding:12px 14px;border-bottom:1px solid var(--border);text-decoration:none;color:inherit;<?= $dt_id === (int) $p['id'] ? 'background:#e8f5e9;font-weight:600;' : '' ?>">
                                    <?= sanitize(trim(($p['Dest_Name'] ?? '') . ' — ' . ($p['ten_don_vi'] ?? ''))) ?>
                                    <?php if ((int) ($p['cho_duyet'] ?? 0) > 0): ?>
                                        <span style="float:right;background:#ffc107;color:#856404;font-size:11px;padding:2px 8px;border-radius:10px;"><?= (int) $p['cho_duyet'] ?></span>
                                    <?php endif; ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div>
                        <?php if ($dt_id <= 0): ?>
                            <p style="color:var(--text-muted);">Chọn đối tác bên trái để quản lý sổ thu chi.</p>
                        <?php else: ?>
                            <form method="get" style="margin-bottom:16px;display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                                <input type="hidden" name="doi_tac_id" value="<?= $dt_id ?>">
                                <strong><?= sanitize($partnerName) ?></strong>
                                <input type="month" name="thang" value="<?= htmlspecialchars($month, ENT_QUOTES, 'UTF-8') ?>" style="padding:8px;border:1px solid var(--border);border-radius:8px;">
                                <button type="submit" class="btn-outline" style="padding:8px 14px;">Lọc</button>
                            </form>

                            <div style="display:flex;gap:12px;margin-bottom:16px;flex-wrap:wrap;">
                                <span>Thu: <strong><?= formatPrice($detailTotals['thu']) ?></strong></span>
                                <span>Chi: <strong><?= formatPrice($detailTotals['chi']) ?></strong></span>
                                <span>Còn: <strong><?= formatPrice($detailTotals['con_lai']) ?></strong></span>
                            </div>

                            <form method="post" style="display:flex;gap:10px;margin-bottom:16px;">
                                <input type="hidden" name="doi_tac_id" value="<?= $dt_id ?>">
                                <button type="submit" name="action" value="duyet" class="btn-primary" style="padding:10px 16px;">Duyệt đã xác nhận</button>
                                <button type="submit" name="action" value="tu_choi" class="btn-outline" style="padding:10px 16px;" onclick="return confirm('Từ chối các dòng chờ/đối tác xác nhận trong tháng?');">Từ chối / trả lại</button>
                            </form>

                            <table style="width:100%;border-collapse:collapse;font-size:14px;background:var(--white);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;">
                                <tr style="background:var(--bg);">
                                    <th style="padding:10px;text-align:left;">Ngày</th>
                                    <th style="padding:10px;">Loại</th>
                                    <th style="padding:10px;text-align:left;">Nội dung</th>
                                    <th style="padding:10px;text-align:right;">Tiền</th>
                                    <th style="padding:10px;">TT</th>
                                </tr>
                                <?php foreach ($detailRows as $r): ?>
                                    <tr style="border-top:1px solid var(--border);">
                                        <td style="padding:10px;"><?= date('d/m/Y', strtotime($r['ngay_giao_dich'])) ?></td>
                                        <td style="padding:10px;text-align:center;"><?= ($r['loai'] ?? '') === 'thu' ? 'Thu' : 'Chi' ?></td>
                                        <td style="padding:10px;"><?= sanitize($r['noi_dung']) ?></td>
                                        <td style="padding:10px;text-align:right;"><?= formatPrice($r['so_tien']) ?></td>
                                        <td style="padding:10px;font-size:12px;"><?= sanitize($statusLabels[$r['trang_thai'] ?? ''] ?? $r['trang_thai']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

<?php require __DIR__ . '/includes/layout-end.php';
