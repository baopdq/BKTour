<!-- FOOTER -->
<footer class="footer">
    <div class="footer-top">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-brand">
                    <a href="<?= SITE_URL ?>" class="logo">
                        <i class="fas fa-compass logo-icon"></i>
                        <span class="logo-text">TayNam<strong>Bo</strong></span>
                    </a>
                    <p>Chúng tôi mang đến những hành trình khám phá Tây Nam Bộ với trải nghiệm văn hóa bản địa và dịch vụ chuyên nghiệp.</p>
                    <div class="social-links">
                        <a href="https://facebook.com" aria-label="Trang Facebook"><i class="fab fa-facebook-f"></i></a>
                        <a href="https://instagram.com" aria-label="Kênh hình ảnh Instagram"><i class="fab fa-instagram"></i></a>
                        <a href="https://youtube.com" aria-label="Kênh YouTube"><i class="fab fa-youtube"></i></a>
                        <a href="https://zalo.me" aria-label="Zalo"><i class="fas fa-comment"></i></a>
                    </div>
                </div>

                <div class="footer-links">
                    <h4>Tour Tây Nam Bộ</h4>
                    <ul>
                        <li><a href="<?= SITE_URL ?>/danh-sach-tour.php?danh_muc=tour-trong-nuoc">Cần Thơ - Chợ Nổi Cái Răng</a></li>
                        <li><a href="<?= SITE_URL ?>/danh-sach-tour.php?danh_muc=tour-nuoc-ngoai">An Giang - Rừng Tràm Trà Sư</a></li>
                        <li><a href="<?= SITE_URL ?>/danh-sach-tour.php?danh_muc=tour-bien-dao">Phú Quốc - Hà Tiên</a></li>
                        <li><a href="<?= SITE_URL ?>/danh-sach-tour.php?danh_muc=tour-mao-hiem">Cà Mau - Mũi Cà Mau</a></li>
                    </ul>
                </div>

                <div class="footer-links">
                    <h4>Hỗ Trợ</h4>
                    <ul>
                        <li><a href="<?= SITE_URL ?>/gioi-thieu.php#cam-nang">Cẩm nang đặt tour</a></li>
                        <li><a href="<?= SITE_URL ?>/gioi-thieu.php">Chính sách &amp; điều khoản</a></li>
                        <li><a href="<?= SITE_URL ?>/gioi-thieu.php#tom-tat">Tóm lại — lưu ý khi đặt tour</a></li>
                        <li><a href="<?= SITE_URL ?>/lien-he.php">Liên Hệ</a></li>
                    </ul>
                </div>

                <div class="footer-contact">
                    <h4>Liên Hệ</h4>
                    <ul>
                        <li><i class="fas fa-map-marker-alt"></i> 88 Hai Bà Trưng, Ninh Kiều, Cần Thơ</li>
                        <li><i class="fas fa-phone"></i> <a href="tel:19001234">1900 1234</a></li>
                        <li><i class="fas fa-envelope"></i> <a href="mailto:info@dulichtaynambo.vn">info@dulichtaynambo.vn</a></li>
                        <li><i class="fas fa-clock"></i> Thứ 2 - Thứ 7: 8:00 - 20:00</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container">
            <p>&copy; <?= date('Y') ?> <?= SITE_NAME ?>. Bản quyền thuộc về Du Lịch Tây Nam Bộ.</p>
        </div>
    </div>
</footer>

<?php if (!empty($extraScripts)) { echo $extraScripts; } ?>
<?php
$mainJsPath = dirname(__DIR__) . '/js/main.js';
$mainJsVer = is_file($mainJsPath) ? (string) filemtime($mainJsPath) : '1';
?>
<script src="<?= SITE_URL ?>/js/main.js?v=<?= htmlspecialchars($mainJsVer, ENT_QUOTES, 'UTF-8') ?>"></script>
</body>
</html>
