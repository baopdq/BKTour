// =============================================
// VietTour - Main JavaScript
// =============================================

// Hero background slider (trang chủ)
// [Dòng 5 - 41]: Khởi tạo slider cho phần Hero banner trang chủ. Chuyển đổi qua lại giữa các ảnh slide và cập nhật các chấm tròn (dots) hiển thị vị trí. Tự động chạy sau mỗi khoảng thời gian định sẵn (mặc định là 5.5 giây) và reset hoạt ảnh zoom ảnh khi chuyển slide.
(function initHeroSlider() {
    const slider = document.querySelector('.hero-slider');
    if (!slider) return;

    const slides = slider.querySelectorAll('.hero-slide');
    const dots = document.querySelectorAll('.hero-dots .hero-dot');
    if (!slides.length) return;

    if (slides.length === 1) {
        slides[0].classList.add('is-active');
        if (dots[0]) dots[0].classList.add('is-active');
        return;
    }

    let index = 0;
    const setActive = (i) => {
        slides.forEach((s, n) => s.classList.toggle('is-active', n === i));
        dots.forEach((d, n) => d.classList.toggle('is-active', n === i));
    };
    setActive(0);

    const interval = parseInt(slider.getAttribute('data-interval') || '5500', 10) || 5500;

    const show = (next) => {
        index = next;
        setActive(index);
        const img = slides[index].querySelector('img');
        if (img) {
            img.style.animation = 'none';
            void img.offsetWidth;
            img.style.removeProperty('animation');
        }
    };

    setInterval(() => show((index + 1) % slides.length), interval);
})();

// Header scroll effect
// [Dòng 43 - 49]: Thiết lập hiệu ứng cuộn trang cho Header. Khi người dùng cuộn xuống quá 40px, thêm class 'scrolled' vào header để thay đổi giao diện (độ mờ, chiều cao...).
const header = document.getElementById('mainHeader');
if (header) {
    window.addEventListener('scroll', () => {
        header.classList.toggle('scrolled', window.scrollY > 40);
    });
}

// Mobile hamburger menu
// [Dòng 51 - 59]: Điều khiển bật/tắt menu điều hướng trên các thiết bị di động khi người dùng nhấp vào nút Hamburger.
const btnHamburger = document.getElementById('btnHamburger');
const navMenu = document.getElementById('navMenu');
if (btnHamburger && navMenu) {
    btnHamburger.addEventListener('click', () => {
        navMenu.classList.toggle('open');
        btnHamburger.classList.toggle('active');
    });
}

// Wishlist toggle (requires login)
// [Dòng 61 - 75]: Hàm xử lý thêm/xóa tour vào danh sách yêu thích (Wishlist). Cập nhật ngay biểu tượng trái tim trên giao diện và gửi yêu cầu POST đến file php/wishlist.php để lưu thay đổi. Nếu có lỗi mạng, hoàn tác trạng thái biểu tượng về ban đầu.
function toggleWishlist(btn, tourId) {
    const icon = btn.querySelector('i');
    const isActive = btn.classList.toggle('active');
    icon.className = isActive ? 'fas fa-heart' : 'far fa-heart';

    fetch('php/wishlist.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ tour_id: tourId, action: isActive ? 'add' : 'remove' })
    }).catch(() => {
        btn.classList.toggle('active', !isActive);
        icon.className = !isActive ? 'fas fa-heart' : 'far fa-heart';
    });
}

// Alert auto dismiss
// [Dòng 77 - 84]: Tự động ẩn các thông báo (alert) sau 5 giây bằng cách giảm dần độ mờ (opacity) xuống 0 trong 0.5 giây rồi gỡ bỏ hoàn toàn phần tử HTML khỏi DOM.
document.querySelectorAll('.alert').forEach(el => {
    setTimeout(() => {
        el.style.opacity = '0';
        el.style.transition = 'opacity 0.5s';
        setTimeout(() => el.remove(), 500);
    }, 5000);
});

// Payment option highlight
// [Dòng 86 - 92]: Tạo hiệu ứng viền nổi bật (highlight border color) cho phương thức thanh toán được chọn khi người dùng nhấp vào.
document.querySelectorAll('.payment-option').forEach(label => {
    label.addEventListener('click', () => {
        document.querySelectorAll('.payment-option').forEach(l => l.style.borderColor = 'var(--border)');
        label.style.borderColor = 'var(--primary)';
    });
});

// Lazy load images
// [Dòng 94 - 106]: Tối ưu tải trang bằng cách tải chậm hình ảnh (lazy loading) thông qua IntersectionObserver. Chỉ khi hình ảnh cuộn gần tới vùng hiển thị của màn hình thì mới đổi thuộc tính 'data-src' sang 'src' thực tế và hủy theo dõi phần tử.
if ('IntersectionObserver' in window) {
    const imgObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                if (img.dataset.src) { img.src = img.dataset.src; delete img.dataset.src; }
                imgObserver.unobserve(img);
            }
        });
    });
    document.querySelectorAll('img[data-src]').forEach(img => imgObserver.observe(img));
}

// Smooth scroll for anchors
// [Dòng 108 - 114]: Lắng nghe sự kiện click trên các thẻ liên kết nội bộ (anchor link bắt đầu bằng dấu #) để thực hiện cuộn mượt mà (smooth scroll) đến phần tử đích tương ứng thay vì nhảy trang đột ngột.
document.querySelectorAll('a[href^="#"]').forEach(a => {
    a.addEventListener('click', e => {
        const target = document.querySelector(a.getAttribute('href'));
        if (target) { e.preventDefault(); target.scrollIntoView({ behavior: 'smooth' }); }
    });
});
