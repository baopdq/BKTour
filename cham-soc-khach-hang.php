<?php
// [Dòng 2 - 9]: Nạp tệp cấu hình hệ thống, thiết lập tiêu đề trang, nhúng phần header và khởi tạo các đường dẫn liên kết cho trang chăm sóc khách hàng.
require_once __DIR__ . '/includes/config.php';

$pageTitle = 'Chăm sóc & tư vấn khách hàng';
require __DIR__ . '/includes/header.php';

$lienHeUrl = SITE_URL . '/lien-he.php';
$chatUrl = SITE_URL . '/chat-tour.php';
?>

<!-- [Dòng 11 - 40]: Định nghĩa các khối CSS nội bộ phục vụ cho việc tạo kiểu giao diện trang chăm sóc khách hàng (như khung hero, dạng thẻ lưới cskh-grid, thông tin hotline và các bước quy trình). -->
<style>
.cskh-page { max-width: 1000px; margin: 100px auto 72px; padding: 0 20px; }
.cskh-hero { text-align: center; margin-bottom: 40px; }
.cskh-hero h1 { font-size: 32px; color: var(--primary); margin-bottom: 12px; }
.cskh-hero p { color: var(--text-muted); font-size: 17px; line-height: 1.65; max-width: 640px; margin: 0 auto; }
.cskh-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 22px; margin-bottom: 40px; }
.cskh-card {
    background: var(--white); border: 1px solid var(--border); border-radius: var(--radius);
    padding: 28px 24px; display: flex; flex-direction: column; gap: 12px;
}
.cskh-card .icon { font-size: 36px; line-height: 1; }
.cskh-card h2 { font-size: 18px; margin: 0; color: var(--text); }
.cskh-card p { margin: 0; font-size: 14px; color: var(--text-muted); line-height: 1.55; flex: 1; }
.cskh-card a.btn-link {
    display: inline-block; text-align: center; padding: 11px 18px; border-radius: var(--radius-sm);
    font-weight: 600; text-decoration: none; margin-top: 4px;
}
.cskh-card a.primary { background: var(--primary); color: #fff; }
.cskh-card a.primary:hover { background: var(--accent); }
.cskh-card a.outline { border: 2px solid var(--primary); color: var(--primary); }
.cskh-hotline {
    background: linear-gradient(135deg, #e8f5f3 0%, #fff 100%);
    border: 1px solid var(--border); border-radius: var(--radius); padding: 24px 28px;
    display: flex; flex-wrap: wrap; gap: 20px; align-items: center; justify-content: space-between;
}
.cskh-hotline strong { font-size: 20px; color: var(--primary-dark); }
.cskh-steps { margin-top: 36px; }
.cskh-steps h3 { font-size: 18px; margin-bottom: 16px; }
.cskh-steps ol { margin: 0; padding-left: 22px; color: var(--text-muted); line-height: 1.8; }
</style>

<!-- [Dòng 42 - 49]: Khối giao diện Hero giới thiệu tổng quan về dịch vụ chăm sóc và hỗ trợ khách hàng của hệ thống du lịch. -->
<div class="cskh-page">
    <div class="cskh-hero">
        <h1>Chăm sóc &amp; tư vấn khách hàng</h1>
        <p>
            Đội ngũ <?= sanitize(SITE_NAME) ?> hỗ trợ bạn chọn tour, theo dõi đơn đặt và giải đáp thắc mắc —
            trực tuyến 24/7 qua chatbot hoặc trong giờ hành chính qua hotline và form liên hệ.
        </p>
    </div>

    <!-- [Dòng 51 - 74]: Khối danh sách các hình thức hỗ trợ dạng thẻ lưới (chatbot tư vấn, gửi mẫu liên hệ/tư vấn riêng, quản lý thông tin các đơn đặt tour đã thanh toán). -->
    <div class="cskh-grid">
        <div class="cskh-card">
            <div class="icon">🤖</div>
            <h2>Tư vấn tour (chatbot)</h2>
            <p>Gợi ý tour theo điểm đến, ngân sách và thời gian — dữ liệu lấy trực tiếp từ hệ thống, phản hồi tức thì.</p>
            <a href="<?= htmlspecialchars($chatUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn-link primary">Chat tư vấn ngay</a>
        </div>
        <div class="cskh-card">
            <div class="icon">✉️</div>
            <h2>Gửi yêu cầu tư vấn</h2>
            <p>Nhóm đông, tour riêng, yêu cầu đặc biệt — để lại thông tin, nhân viên phản hồi trong 24 giờ làm việc.</p>
            <a href="<?= htmlspecialchars($lienHeUrl, ENT_QUOTES, 'UTF-8') ?>?loai=tu_van" class="btn-link outline">Gửi form tư vấn</a>
        </div>
        <div class="cskh-card">
            <div class="icon">🧳</div>
            <h2>Hỗ trợ đơn đã đặt</h2>
            <p>Thanh toán cọc, đổi lịch, hủy tour — đăng nhập quản lý đơn hoặc liên hệ kèm mã đơn để được hỗ trợ nhanh.</p>
            <?php if (isLoggedIn()): ?>
                <a href="<?= SITE_URL ?>/dat-tour-cua-toi.php" class="btn-link primary">Đơn của tôi</a>
            <?php else: ?>
                <a href="<?= SITE_URL ?>/dang-nhap.php" class="btn-link primary">Đăng nhập</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- [Dòng 76 - 87]: Khối hiển thị thông tin số điện thoại hotline, tài khoản Zalo, hòm thư điện tử và thời gian làm việc chính thức. -->
    <div class="cskh-hotline">
        <div>
            <div style="font-size:13px;color:var(--text-muted);margin-bottom:4px;">Hotline / Zalo</div>
            <strong><a href="tel:+84912345678" style="color:inherit;text-decoration:none;">0912 345 678</a></strong>
            <span style="color:var(--text-muted);"> · </span>
            <strong><a href="tel:+84987654321" style="color:inherit;text-decoration:none;">0987 654 321</a></strong>
        </div>
        <div style="font-size:14px;color:var(--text-muted);">
            <div>📧 <a href="mailto:info@dulichtaynam.vn">info@dulichtaynam.vn</a></div>
            <div style="margin-top:6px;">⏰ T2–T6: 8:00–17:00 · T7: 9:00–12:00</div>
        </div>
    </div>

    <!-- [Dòng 89 - 97]: Phần mô tả danh sách các bước trong quy trình chăm sóc khách hàng từ khâu tiếp nhận đến phản hồi sau chuyến đi. -->
    <div class="cskh-steps">
        <h3>Quy trình chăm sóc</h3>
        <ol>
            <li>Tiếp nhận yêu cầu (chat, form, hotline) và ghi nhận vào hệ thống.</li>
            <li>Tư vấn lịch trình, giá và điều kiện đặt cọc / thanh toán.</li>
            <li>Xác nhận đơn, gửi thông tin tbl_vehicle và điểm tập trung sau khi thanh toán cọc (nếu có).</li>
            <li>Hỗ trợ trước và trong ngày khởi hành; tiếp nhận phản hồi sau tour.</li>
        </ol>
    </div>
</div>

<?php
// [Dòng 100 - 100]: Nạp tệp footer của hệ thống để kết thúc cấu trúc trang HTML.
require __DIR__ . '/includes/footer.php';

