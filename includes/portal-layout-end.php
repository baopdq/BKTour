        </div><!-- .admin-content -->
    </main>
</div><!-- .admin-layout -->
<?php
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}
?>
</body>
</html>
