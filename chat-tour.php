<?php
// [Dòng 2 - 4]: Nạp tệp cấu hình hệ thống và thiết lập tiêu đề cho trang chatbot tư vấn tour.
require_once __DIR__ . '/includes/config.php';

$pageTitle = 'Tư vấn tour (chatbot)';

// [Dòng 5 - 64]: Khai báo biến $extraHead chứa các lớp CSS nội bộ để định cấu trúc hộp thoại chat, bóng đổ, hiệu ứng hover cho các khối tour và các nút gợi ý nhanh (chips).
$extraHead = '<style>
.chat-page { max-width: 820px; margin: 100px auto 80px; padding: 0 16px; }
.chat-card {
  background: var(--white, #fff);
  border: 1px solid var(--border, #e8f4ec);
  border-radius: 12px;
  box-shadow: 0 8px 28px rgba(0,0,0,.06);
  display: flex;
  flex-direction: column;
  height: min(72vh, 640px);
}
.chat-head {
  padding: 16px 20px;
  border-bottom: 1px solid var(--border, #e8f4ec);
  font-weight: 600;
  color: var(--primary, #00897b);
  display: flex; align-items: center; gap: 10px;
}
.chat-messages {
  flex: 1;
  overflow-y: auto;
  padding: 16px;
  display: flex;
  flex-direction: column;
  gap: 12px;
  background: var(--bg, #f9fdfa);
}
.msg { max-width: 92%; padding: 12px 14px; border-radius: 12px; line-height: 1.55; font-size: 15px; }
.msg.user { align-self: flex-end; background: #00897b; color: #fff; border-bottom-right-radius: 4px; }
.msg.bot { align-self: flex-start; background: #fff; border: 1px solid var(--border,#e8f4ec); border-bottom-left-radius: 4px; color: var(--text,#2c3e50); }
.msg.bot .inner { word-break: break-word; }
.msg.bot .inner strong { color: #00695c; }
.chat-tours { margin-top: 12px; display: grid; gap: 10px; }
.chat-tour-row {
  display: flex; gap: 12px; align-items: center;
  background: #f4faf7; border: 1px solid #e0efe8; border-radius: 10px; padding: 10px;
  text-decoration: none; color: inherit;
}
.chat-tour-row:hover { border-color: #00897b; }
.chat-tour-row img { width: 72px; height: 52px; object-fit: cover; border-radius: 8px; }
.chat-tour-meta { flex: 1; min-width: 0; }
.chat-tour-meta .t { font-weight: 600; font-size: 14px; margin: 0 0 4px; }
.chat-tour-meta .sub { font-size: 12px; color: #7f8c8d; margin: 0; }
.chat-tour-meta .price { font-size: 14px; color: #e65100; font-weight: 600; }
.chat-foot { padding: 12px 16px 16px; border-top: 1px solid var(--border,#e8f4ec); background: #fff; border-radius: 0 0 12px 12px; }
.chat-form { display: flex; gap: 10px; }
.chat-form textarea {
  flex: 1; resize: none; min-height: 44px; max-height: 120px; padding: 10px 12px;
  border: 1px solid var(--border,#e8f4ec); border-radius: 10px; font-family: inherit; font-size: 15px;
}
.chat-form button { padding: 0 20px; border-radius: 10px; border: none; background: #00897b; color: #fff; font-weight: 600; cursor: pointer; }
.chat-form button:disabled { opacity: .6; cursor: not-allowed; }
.chips { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 10px; }
.chip {
  font-size: 13px; padding: 6px 12px; border-radius: 20px; border: 1px solid #b2dfdb;
  background: #e0f2f1; color: #00695c; cursor: pointer;
}
.chip:hover { background: #b2dfdb; }
.chat-note { font-size: 13px; color: #7f8c8d; margin-top: 12px; }
</style>';

// [Dòng 66 - 69]: Nhúng phần header chung và thiết lập URL đầu cuối của API tư vấn du lịch tự động.
require __DIR__ . '/includes/header.php';

$chatApi = rtrim(SITE_URL, '/') . '/api/chat-tour.php';
?>

<!-- [Dòng 71 - 101]: Giao diện HTML của trang tư vấn gồm tiêu đề giới thiệu, khung cửa sổ trò chuyện với khu vực hiển thị tin nhắn, vùng phím bấm gợi ý nhanh và form gửi tin nhắn. -->
<div class="chat-page">
    <h1 style="font-size: 26px; margin-bottom: 8px; color: var(--primary,#00897b);">Tư vấn tour</h1>
    <p style="color: var(--text-muted,#7f8c8d); margin-bottom: 20px;">
        Chatbot đọc dữ liệu tour trực tiếp từ website — gợi ý theo điểm đến, giá và từ khóa. Không thay thế tư vấn nhân viên cho yêu cầu đặc biệt.
    </p>

    <div class="chat-card">
        <div class="chat-head">
            <i class="fas fa-robot"></i>
            <span>Trợ lý tour — <?= htmlspecialchars(SITE_NAME, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <div class="chat-messages" id="chatMessages" aria-live="polite"></div>
        <div class="chat-foot">
            <div class="chips" id="chips">
                <button type="button" class="chip" data-q="Xin chào">Xin chào</button>
                <button type="button" class="chip" data-q="Tour Cần Thơ">Tour Cần Thơ</button>
                <button type="button" class="chip" data-q="Tour giá dưới 2 triệu">Giá dưới 2 triệu</button>
                <button type="button" class="chip" data-q="Tìm tour Phú Quốc">Tour Phú Quốc</button>
                <button type="button" class="chip" data-q="Chào bạn, tôi đang cần tìm tour giá rẻ mà thời gian dài, bạn có không">Tour rẻ + dài ngày</button>
            </div>
            <form class="chat-form" id="chatForm">
                <textarea id="chatInput" rows="1" placeholder="Nhập câu hỏi… (Enter gửi, Shift+Enter xuống dòng)" maxlength="2000"></textarea>
                <button type="submit" id="chatSend">Gửi</button>
            </form>
        </div>
    </div>
    <p class="chat-note">
        <a href="<?= SITE_URL . PUBLIC_DANH_SACH_TOUR ?>">Danh sách tour đầy đủ</a>
        · Dữ liệu: tour đang <strong>active</strong>, điểm đến trong <code>tbl_destination</code>.
    </p>
</div>

<!-- [Dòng 103 - 208]: Tập lệnh JavaScript xử lý giao tiếp AJAX không đồng bộ với máy chủ, hiển thị nội dung tin nhắn của người dùng và chatbot, cùng với việc kết xuất danh sách tour gợi ý trực tiếp lên màn hình. -->
<script>
(function () {
    const API = <?= json_encode($chatApi, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS) ?>;
    const box = document.getElementById('chatMessages');
    const form = document.getElementById('chatForm');
    const input = document.getElementById('chatInput');
    const btn = document.getElementById('chatSend');

    // [Dòng 111 - 124]: Hàm chèn một tin nhắn mới vào khung chat (hỗ trợ phân biệt tin nhắn của user và bot, tự động cuộn xuống dưới cùng).
    function append(role, html) {
        const d = document.createElement('div');
        d.className = 'msg ' + (role === 'user' ? 'user' : 'bot');
        if (role === 'user') {
            d.textContent = html;
        } else {
            const inner = document.createElement('div');
            inner.className = 'inner';
            inner.innerHTML = html;
            d.appendChild(inner);
        }
        box.appendChild(d);
        box.scrollTop = box.scrollHeight;
    }

    // [Dòng 126 - 146]: Hàm định dạng danh sách các tour du lịch được trả về từ chatbot dưới dạng mã HTML tương ứng.
    function renderTours(tours) {
        if (!tours || !tours.length) return '';
        let h = '<div class="chat-tours">';
        tours.forEach(function (t) {
            const img = (t.image || '').replace(/"/g, '&quot;');
            const title = (t.title || '').replace(/</g, '&lt;');
            const dest = (t.dest || '').replace(/</g, '&lt;');
            const xp = (t.xuat_phat || '').replace(/</g, '&lt;');
            const sub = [dest, xp].filter(Boolean).join(' · ');
            const dur = (t.duration_label || '').replace(/</g, '&lt;');
            h += '<a class="chat-tour-row" href="' + String(t.url).replace(/"/g, '&quot;') + '">';
            h += '<img src="' + img + '" alt="">';
            h += '<div class="chat-tour-meta"><p class="t">' + title + '</p>';
            if (sub) h += '<p class="sub">' + sub.replace(/</g, '&lt;') + '</p>';
            if (dur) h += '<p class="sub" style="margin-top:4px;">⏱ ' + dur + '</p>';
            h += '<p class="price">' + String(t.price_label || '').replace(/</g, '&lt;') + ' · ★ ' + (t.rating != null ? t.rating : '-') + '</p>';
            h += '</div></a>';
        });
        h += '</div>';
        return h;
    }

    // [Dòng 148 - 187]: Hàm không đồng bộ thực hiện gửi yêu cầu AJAX qua Fetch API đến địa chỉ xử lý tin nhắn, hiển thị trạng thái chờ và hiển thị câu trả lời nhận về.
    async function send(text) {
        const q = (text || '').trim();
        if (!q) return;
        append('user', q);
        input.value = '';
        btn.disabled = true;
        const loading = document.createElement('div');
        loading.className = 'msg bot';
        loading.innerHTML = '<div class="inner"><em>Đang tra cứu trong kho tour…</em></div>';
        box.appendChild(loading);
        box.scrollTop = box.scrollHeight;
        try {
            const res = await fetch(API, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'same-origin',
                body: JSON.stringify({ message: q })
            });
            const data = await res.json();
            loading.remove();
            if (!data.ok) {
                append('bot', '<div class="inner">Lỗi: ' + (data.error || 'Không phản hồi') + '</div>');
                return;
            }
            append('bot', (data.reply_html || '') + renderTours(data.tours));
            if (data.search_url && ((!data.tours || !data.tours.length) || data.intent === 'no_match')) {
                const link = document.createElement('div');
                link.className = 'msg bot';
                link.innerHTML = '<div class="inner"><a href="' + data.search_url.replace(/"/g, '&quot;') + '">Mở trang tìm kiếm tour</a></div>';
                box.appendChild(link);
                box.scrollTop = box.scrollHeight;
            }
        } catch (e) {
            loading.remove();
            append('bot', '<div class="inner">Không kết nối được máy chủ. Thử lại sau.</div>');
        } finally {
            btn.disabled = false;
            input.focus();
        }
    }

    // [Dòng 189 - 204]: Lắng nghe các sự kiện submit của form chat, phím Enter trên vùng soạn thảo (textarea) và hành động bấm nút gợi ý nhanh để gửi câu hỏi tương ứng.
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        send(input.value);
    });
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            form.dispatchEvent(new Event('submit'));
        }
    });
    document.getElementById('chips').addEventListener('click', function (e) {
        const b = e.target.closest('.chip');
        if (!b) return;
        const q = b.getAttribute('data-q');
        if (q) send(q);
    });

    // [Dòng 206 - 206]: Lời chào khởi đầu của trợ lý ảo ngay khi tải trang.
    append('bot', 'Chào bạn! Hãy hỏi nhu cầu của bạn, hoặc bấm một gợi ý phía dưới.');
})();
</script>

<?php
// [Dòng 210 - 210]: Nạp tệp footer kết thúc giao diện trang.
require __DIR__ . '/includes/footer.php';

