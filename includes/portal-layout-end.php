        </div><!-- .admin-content -->
    </main>
</div><!-- .admin-layout -->
<?php
// [Dòng 5 - 7]: Kiểm tra sự tồn tại của đối tượng kết nối CSDL và thực hiện giải phóng, đóng kết nối khi kết thúc render layout.
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}
?>
</body>
</html>
