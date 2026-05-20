// =============================================
// VietTour - Main JavaScript
// =============================================

// Hero background slider (trang chủ)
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
const header = document.getElementById('mainHeader');
if (header) {
    window.addEventListener('scroll', () => {
        header.classList.toggle('scrolled', window.scrollY > 40);
    });
}

// Mobile hamburger menu
const btnHamburger = document.getElementById('btnHamburger');
const navMenu = document.getElementById('navMenu');
if (btnHamburger && navMenu) {
    btnHamburger.addEventListener('click', () => {
        navMenu.classList.toggle('open');
        btnHamburger.classList.toggle('active');
    });
}

// Wishlist toggle (requires login)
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
document.querySelectorAll('.alert').forEach(el => {
    setTimeout(() => {
        el.style.opacity = '0';
        el.style.transition = 'opacity 0.5s';
        setTimeout(() => el.remove(), 500);
    }, 5000);
});

// Payment option highlight
document.querySelectorAll('.payment-option').forEach(label => {
    label.addEventListener('click', () => {
        document.querySelectorAll('.payment-option').forEach(l => l.style.borderColor = 'var(--border)');
        label.style.borderColor = 'var(--primary)';
    });
});

// Lazy load images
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
document.querySelectorAll('a[href^="#"]').forEach(a => {
    a.addEventListener('click', e => {
        const target = document.querySelector(a.getAttribute('href'));
        if (target) { e.preventDefault(); target.scrollIntoView({ behavior: 'smooth' }); }
    });
});
