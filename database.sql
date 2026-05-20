-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Máy chủ: localhost
-- Thời gian đã tạo: Th5 20, 2026 lúc 11:43 AM
-- Phiên bản máy phục vụ: 10.4.32-MariaDB
-- Phiên bản PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `tour_du_lich`
--

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `booking_revenue_split`
--

CREATE TABLE `booking_revenue_split` (
  `id` int(11) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `part_key` varchar(32) NOT NULL,
  `so_tien` decimal(12,0) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `booking_revenue_split`
--

INSERT INTO `booking_revenue_split` (`id`, `booking_id`, `part_key`, `so_tien`, `created_at`) VALUES
(1, 3, N'web', 3570000, N'2026-05-20 01:07:49'),
(2, 3, N'hdv', 5355000, N'2026-05-20 01:07:49'),
(3, 3, N'nha_xe', 17850000, N'2026-05-20 01:07:49'),
(4, 3, N'doi_tac', 8925000, N'2026-05-20 01:07:49');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `doi_tac_diem_den`
--

CREATE TABLE `doi_tac_diem_den` (
  `id` int(11) NOT NULL,
  `dest_id` int(11) NOT NULL,
  `ten_don_vi` varchar(255) NOT NULL,
  `nguoi_lien_he` varchar(120) DEFAULT NULL,
  `dien_thoai` varchar(50) DEFAULT NULL,
  `email` varchar(120) DEFAULT NULL,
  `ghi_chu` text DEFAULT NULL,
  `trang_thai` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `doi_tac_diem_den`
--

INSERT INTO `doi_tac_diem_den` (`id`, `dest_id`, `ten_don_vi`, `nguoi_lien_he`, `dien_thoai`, `email`, `ghi_chu`, `trang_thai`, `created_at`) VALUES
(12, 1, N'Khu du lịch Mỹ Khánh', N'Chị Lan', N'02923895555', N'info@mykhanh.com', N'Ăn trưa, xe điện tham quan', N'active', N'2026-05-12 11:15:23'),
(13, 1, N'Chợ nổi Cái Răng — Ban quản lý', N'Anh Hùng', N'02913887700', NULL, N'Canô chợ nổi, vé tập thể', N'active', N'2026-05-12 11:15:23'),
(14, 1, N'Homestay Bến Ninh Kiều', N'Cô Mai', N'0918123456', N'homestay.ninhkieu@gmail.com', N'2–8 phòng, view sông', N'active', N'2026-05-12 11:15:23'),
(15, 2, N'Khu du lịch Rừng Tràm Trà Sư', N'Ban hỗ trợ', N'02963886622', N'contact@trasu.com.vn', N'Xe điện, xuồng ba lá', N'active', N'2026-05-12 11:15:23'),
(16, 2, N'Khách sạn Châu Đốc — Mekong Riverside', N'Lễ tân 24/7', N'02963881111', N'sales@mekongriverside.vn', N'Gần chợ Châu Đốc', N'active', N'2026-05-12 11:15:23'),
(17, 3, N'Khu du lịch Đất Mũi', N'Ban quản lý', N'02903812299', NULL, N'Cano, cột mốc GPS0001', N'active', N'2026-05-12 11:15:23'),
(18, 4, N'Nhà vườn Vĩnh Kim (Bến Tre)', N'Chú Tám', N'02753889900', N'vườn.vinhtam@gmail.com', N'Trải nghiệm dừa, kẹo dừa', N'active', N'2026-05-12 11:15:23'),
(19, 5, N'Nhà hàng Hải sản Hà Tiên', N'Chị Bé', N'02973889988', NULL, N'Ăn tối nhóm lớn', N'active', N'2026-05-12 11:15:24'),
(20, 6, N'Làng hoa Sa Đéc', N'Hợp tác xã du lịch', N'02773885544', N'langhoa.sadec@yahoo.com', N'Tham quan vườn kiểng', N'active', N'2026-05-12 11:15:24'),
(21, 7, N'KDL Thới Sơn (Tiền Giang)', N'Điều hành tour', N'02733882200', N'thoison@tieniang.vn', N'Đò ba lá, kẹo dừa, đàn ca', N'active', N'2026-05-12 11:15:24'),
(22, 8, N'Làng nghề gốm Mang Thít', N'Anh Thọ', N'02703881122', NULL, N'Workshop gốm 1–2 giờ', N'active', N'2026-05-12 11:15:24');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `lich_khai_hanh`
--

CREATE TABLE `lich_khai_hanh` (
  `id` int(11) NOT NULL,
  `tour_id` int(11) NOT NULL,
  `ngay_khai_hanh` date NOT NULL,
  `so_cho_con` int(11) NOT NULL DEFAULT 20,
  `doi_tac_diem_id` int(11) DEFAULT NULL,
  `xe_id` int(11) DEFAULT NULL,
  `diem_don_chinh` varchar(500) DEFAULT NULL,
  `gio_xuat_phat` varchar(10) DEFAULT NULL,
  `da_chot` tinyint(1) NOT NULL DEFAULT 0,
  `ngay_chot` datetime DEFAULT NULL,
  `huong_dan_name` varchar(255) DEFAULT NULL,
  `huong_dan_phone` varchar(50) DEFAULT NULL,
  `huong_dan_email` varchar(120) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `lich_khai_hanh`
--

INSERT INTO `lich_khai_hanh` (`id`, `tour_id`, `ngay_khai_hanh`, `so_cho_con`, `doi_tac_diem_id`, `xe_id`, `diem_don_chinh`, `gio_xuat_phat`, `da_chot`, `ngay_chot`, `huong_dan_name`, `huong_dan_phone`, `huong_dan_email`) VALUES
(1, 1, N'2026-05-23', 25, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL),
(2, 1, N'2026-06-08', 20, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL),
(3, 2, N'2026-05-16', 26, NULL, NULL, NULL, NULL, 1, N'2026-05-20 00:26:09', NULL, NULL, NULL),
(4, 3, N'2026-05-30', 15, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL),
(6, 5, N'2026-05-30', 20, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL),
(7, 6, N'2026-05-21', 16, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL),
(9, 8, N'2026-05-18', 35, NULL, NULL, NULL, NULL, 1, N'2026-05-20 00:26:09', NULL, NULL, NULL),
(10, 7, N'2026-05-13', 29, 19, 1, N'Bến Ninh Kiều', N'05:30', 1, N'2026-05-12 14:31:22', N'Lê Văn B', N'0123456789', NULL),
(11, 7, N'2026-05-14', 0, 19, 5, N'Khách sạn Mường Thanh Phú Quốc', N'06:00', 1, N'2026-05-13 16:28:09', N'Lê Văn B', N'0123456789', NULL),
(12, 4, N'2026-06-01', 0, 18, 1, N'uyigwdyvieygfcidygfidsefs', NULL, 1, N'2026-05-20 01:05:26', N'Lê Văn B', N'0123456789', NULL);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `lich_khai_hanh_xe`
--

CREATE TABLE `lich_khai_hanh_xe` (
  `id` int(11) NOT NULL,
  `lich_id` int(11) NOT NULL,
  `xe_id` int(11) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `so_cho_con` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `lich_khai_hanh_xe`
--

INSERT INTO `lich_khai_hanh_xe` (`id`, `lich_id`, `xe_id`, `sort_order`, `so_cho_con`) VALUES
(1, 10, 1, 0, 29),
(2, 12, 1, 0, 0),
(3, 11, 5, 0, 0),
(4, 12, 2, 1, 0);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `nha_xe`
--

CREATE TABLE `nha_xe` (
  `id` int(11) NOT NULL,
  `ten_nha_xe` varchar(255) NOT NULL,
  `dien_thoai` varchar(50) DEFAULT NULL,
  `email` varchar(120) DEFAULT NULL,
  `ghi_chu` text DEFAULT NULL,
  `trang_thai` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `nha_xe`
--

INSERT INTO `nha_xe` (`id`, `ten_nha_xe`, `dien_thoai`, `email`, `ghi_chu`, `trang_thai`, `created_at`) VALUES
(1, N'Công ty CP Vận tải Lữ hành Tây Nam Bộ', N'02903888901', N'booking@taynambo.vn', N'Đội xe Cần Thơ — tour miền Tây', N'active', N'2026-05-12 11:11:22'),
(2, N'Xe du lịch Minh An (Kiên Giang)', N'02973881234', N'minhan.kg@gmail.com', N'Rạch Giá — Hà Tiên — U Minh', N'active', N'2026-05-12 11:11:22'),
(3, N'Nhà xe Cửu Long Mekong', N'02753887766', N'dichvu@cuulongmekong.vn', N'Sa Đéc — Cần Thơ — chợ nổi', N'active', N'2026-05-12 11:11:22');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `site_business_settings`
--

CREATE TABLE `site_business_settings` (
  `k` varchar(80) NOT NULL,
  `v` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `site_business_settings`
--

INSERT INTO `site_business_settings` (`k`, `v`) VALUES
('deposit_pct_max', N'75'),
('deposit_pct_min', N'50');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `tblblog`
--

CREATE TABLE `tblblog` (
  `Blog_ID` int(11) NOT NULL,
  `Cat_ID` int(11) DEFAULT NULL,
  `Blog_Title` varchar(500) NOT NULL,
  `Blog_Content` longtext DEFAULT NULL,
  `Blog_Image` varchar(500) DEFAULT NULL,
  `Author` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `tblblog`
--

INSERT INTO `tblblog` (`Blog_ID`, `Cat_ID`, `Blog_Title`, `Blog_Content`, `Blog_Image`, `Author`, `created_at`) VALUES
(101, 1, N'Khởi động một ngày ở chợ nổi Cái Răng', N'Chợ nổi thường nhộn nhịp nhất vào sáng sớm. Bạn nên xuất phát từ Ninh Kiều trước 6 giờ để kịp cảnh tàu xuồng san sát, cà phê vợt và món hủ tiếu nóng hổi trên sông.\r\n\r\nNhớ mang theo nón rộng vành, kem chống nắng và một chai nước nhỏ. Nếu mua trái cây, hỏi giá rõ ràng và cân lại trước khi thanh toán để tránh hiểu nhầm.', N'images/1.jpg', N'Ban biên tập', N'2026-04-30 18:46:52'),
(102, 2, N'Rừng tràm Trà Sư — đi thuyền xuyên màn xanh', N'Đường xuyên rừng tràm cho cảm giác lơ lửng giữa mặt nước phủ đầy sen và súng. Mùa nước cao (khoảng tháng 9–11) cây trầm càng um tùm, chim nhiều hơn.\r\n\r\nKết hợp tour Châu Đốc một ngày hoặc hai ngày một đêm để vừa rừng tràm vừa núi Sam, chùa cổ và chợ Tịnh Biên.', N'images/2.jpg', N'Ban biên tập', N'2026-05-01 18:46:52'),
(103, 3, N'Ăn sáng miền Tây: từ bún mắm tới bánh canh ghẹ', N'Bữa sáng ở miền Tây đa dạng: bún mắm nước lèo đậm đà, bánh canh cua hoặc ghẹ ngọt nước, hủ tiếu sa tế thơm. Chợ nổi còn có bánh ướt thịt nướng, bánh xèo nhỏ gói trong lá cải.\r\n\r\nGợi ý: thử nhiều món nhỏ thay vì một tô lớn để trải nghiệm trọn vẹn hương vị địa phương.', N'images/3.jpg', N'Ban biên tập', N'2026-05-02 18:46:52'),
(104, 2, N'Vĩnh Long — miệt vườn, cầu khỉ và trái cây tươi', N'Vườn cây ăn trái ở Vĩnh Long cho phép bạn tự tay hái xoài, mận, vú sữa tùy mùa. Một số nhà vườn có lunch nhẹ với cá lóc nướng trui, canh chua cá bông lau.\r\n\r\nNên đặt trước qua công ty lữ hành để được hướng dẫn an toàn khi đi thuyền nhỏ trên rạch.', N'images/tours/tour-vinh-long-miet-vuon.jpg', N'Ban biên tập', N'2026-05-03 18:46:52'),
(105, 4, N'Xe giường nằm và xe limousine: chọn sao cho hợp lộ trình', N'Với quãng đường dài từ TP.HCM xuống Cần Thơ hoặc An Giang, xe giường nằm vẫn phổ biến; limousine phù hợp nhóm nhỏ, cần chỗ ngồi rộng và đón tận nơi.\r\n\r\nKiểm tra điểm đón cố định, giờ chạy và chính sách đổi trả trước khi đặt vé online.', N'images/10.jpg', N'Ban biên tập', N'2026-05-04 18:46:52'),
(106, 1, N'Mùa nước nổi: nên mang gì trong balo?', N'Áo mưa gọn, dép xốp chống trơn, túi chống nước cho điện thoại và giấy tờ là bộ ba cần thiết. Thêm khăn ướt và thuốc chống côn trùng nếu đi vườn hoặc đồng quê.\r\n\r\nTrang phục nên chọn vải thoáng, màu tối dễ giặt vì có thể dính bùn nhẹ khi lên xuồng.', N'images/15.jpg', N'Ban biên tập', N'2026-05-05 18:46:52'),
(107, 2, N'Bến Tre — cồn Phụng, kẹo dừa và làng nghề', N'Cù lao Bến Tre nổi tiếng với dừa, kẹo dừa và các sản phẩm lưu niệm từ xơ dừa. Tham quan cồn Phụng kết hợp nghe đờn ca tài tử và ăn trưa nhà vườn là lịch trình quen thuộc.\r\n\r\nBuổi chiều có thể dành cho xưởng kẹo hoặc làm bánh tráng thủ công nếu đi cùng trẻ em.', N'images/tours/tour-ben-tre-vuon.jpg', N'Ban biên tập', N'2026-05-06 18:46:52'),
(108, 3, N'Chợ đêm và món ăn vặt sau tour ban ngày', N'Sau khi kết thúc tour sông nước, chợ đêm Cần Thơ hoặc phố ẩm thực quanh Bến Ninh Kiều là điểm hẹn lý tưởng: nước mía, chè, bánh flan, ốc luộc hoặc lẩu mắm nhẹ.\r\n\r\nĂn vặt vừa phải để sáng hôm sau vẫn khoẻ cho chuyến đi tiếp theo.', N'images/20.jpg', N'Ban biên tập', N'2026-05-07 18:46:52'),
(109, 2, N'Đồng Tháp sen hồng — thời điểm chụp ảnh đẹp nhất', N'Hồ sen rộng ở Đồng Tháp thường nở rộ vào buổi sáng. Ánh sáng dịu và sương nhẹ giúp ảnh có chiều sâu. Nên đi thuyền nhỏ cùng người địa phương để không làm tổn thương đầm sen.\r\n\r\nKính gọng rộng và ống tele nhẹ sẽ hữu ích hơn ống kính cồng kềnh trên xuồng.', N'images/tours/tour-dong-thap-sen.jpg', N'Ban biên tập', N'2026-05-08 18:46:52'),
(110, 5, N'Du Lịch Tây Nam Bộ cập nhật lịch tour cuối tuần', N'Chúng tôi mở thêm suất cuối tuần cho các tuyến Cần Thơ — chợ nổi và Bến Tre miệt vườn. Quý khách có thể xem giá và chỗ trống trực tiếp trên website hoặc gọi tổng đài để được tư vấn combo phù hợp gia đình.\r\n\r\nƯu đãi nhóm từ 6 khách trở lên áp dụng đến hết tháng hiện tại.', N'images/7.jpg', N'Quản trị', N'2026-05-09 18:46:52'),
(111, 1, N'Phú Quốc — gợi ý lịch trình ba ngày gọn', N'Ngày một tập trung biển và hoàng hôn Dinh Cậu. Ngày hai đảo nhỏ hoặc câu cá, lặn nhẹ. Ngày ba chợ Đêm và hải sản tươi. Tránh lịch quá dày nếu đi cùng người lớn tuổi hoặc trẻ nhỏ.\r\n\r\nKiểm tra thủy triều và thời tiết biển trước khi đặt cano hoặc tour đảo.', N'images/tours/tour-kien-giang-bien.jpg', N'Ban biên tập', N'2026-05-10 18:46:52'),
(112, 4, N'Ứng dụng bản đồ và mạng di động khi du lịch tỉnh', N'Tải sẵn bản đồ offline cho khu vực Cần Thơ và An Giang. Một số cù lao sóng yếu: chuẩn bị tiền mặt nhỏ và danh bạ khách sạn phòng khi cần gọi xe.\r\n\r\nPin dự phòng và cáp sạc chuẩn giúp cả ngày dài trên sông và đường đất vẫn liên lạc được.', N'images/26.jpg', N'Ban biên tập', N'2026-05-11 18:46:52');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `tblblogcategory`
--

CREATE TABLE `tblblogcategory` (
  `Cat_ID` int(11) NOT NULL,
  `Cat_Name` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `tblblogcategory`
--

INSERT INTO `tblblogcategory` (`Cat_ID`, `Cat_Name`) VALUES
(1, N'Cẩm nang miền Tây'),
(2, N'Điểm đến'),
(3, N'Ẩm thực & chợ nổi'),
(4, N'Mẹo di chuyển'),
(5, N'Tin công ty');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `tblbooking`
--

CREATE TABLE `tblbooking` (
  `B_ID` int(11) NOT NULL,
  `ma_don` varchar(50) NOT NULL,
  `Cu_ID` int(11) NOT NULL,
  `Tour_ID` int(11) NOT NULL,
  `schedule_id` int(11) DEFAULT NULL,
  `diem_tap_trung_id` int(11) DEFAULT NULL,
  `so_nguoi_lon` int(11) NOT NULL DEFAULT 1,
  `so_tre_em` int(11) NOT NULL DEFAULT 0,
  `tong_tien` decimal(12,0) NOT NULL DEFAULT 0,
  `tien_coc` decimal(12,0) NOT NULL DEFAULT 0,
  `tien_con_lai` decimal(12,0) NOT NULL DEFAULT 0,
  `coc_phan_tram_ap_dung` decimal(5,2) NOT NULL DEFAULT 0.00,
  `gia_nguoi_lon` decimal(12,0) DEFAULT 0,
  `gia_tre_em` decimal(12,0) DEFAULT 0,
  `ghi_chu` text DEFAULT NULL,
  `cs_ghi_chu` text DEFAULT NULL,
  `trang_thai_don` varchar(50) DEFAULT 'pending',
  `trang_thai_tt` varchar(50) DEFAULT 'chua_thanh_toan',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `tblbooking`
--

INSERT INTO `tblbooking` (`B_ID`, `ma_don`, `Cu_ID`, `Tour_ID`, `schedule_id`, `diem_tap_trung_id`, `so_nguoi_lon`, `so_tre_em`, `tong_tien`, `tien_coc`, `tien_con_lai`, `coc_phan_tram_ap_dung`, `gia_nguoi_lon`, `gia_tre_em`, `ghi_chu`, `cs_ghi_chu`, `trang_thai_don`, `trang_thai_tt`, `created_at`) VALUES
(1, N'DT-1778486599', 2, 2, NULL, NULL, 4, 0, 6000000, 0, 0, 0.00, 0, 0, N'', NULL, N'cancelled', N'chua_thanh_toan', N'2026-05-11 10:03:19'),
(2, N'DT-1778664489', 2, 7, 11, NULL, 15, 10, 117350000, 0, 0, 0.00, 5890000, 2900000, N'', NULL, N'pending', N'chua_thanh_toan', N'2026-05-13 11:28:09'),
(3, N'DT-1779213926', 2, 4, 12, NULL, 30, 20, 35700000, 21420000, 14280000, 60.00, 890000, 450000, N'', N'', N'completed', N'da_thanh_toan', N'2026-05-19 20:05:26');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `tblcontact`
--

CREATE TABLE `tblcontact` (
  `Contact_ID` int(11) NOT NULL,
  `Ho_Ten` varchar(255) NOT NULL,
  `Email` varchar(255) NOT NULL,
  `Dien_Thoai` varchar(50) NOT NULL,
  `Tieu_De` varchar(255) NOT NULL,
  `Noi_Dung` text NOT NULL,
  `Ngay_Tao` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `tblcustomer`
--

CREATE TABLE `tblcustomer` (
  `Cu_ID` int(11) NOT NULL,
  `Cu_Name` varchar(255) NOT NULL,
  `Cu_Email` varchar(255) NOT NULL,
  `Cu_Phone` varchar(50) NOT NULL,
  `Cu_Password` varchar(255) NOT NULL,
  `role` varchar(50) DEFAULT 'customer',
  `linked_nha_xe_id` int(11) DEFAULT NULL,
  `linked_doi_tac_id` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `Cu_Address` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `tblcustomer`
--

INSERT INTO `tblcustomer` (`Cu_ID`, `Cu_Name`, `Cu_Email`, `Cu_Phone`, `Cu_Password`, `role`, `linked_nha_xe_id`, `linked_doi_tac_id`, `created_at`, `Cu_Address`) VALUES
(1, N'Quản trị viên', N'admin@dulichtaynambo.vn', N'0123456789', N'$2y$10$eE/.93/1lYgE/sKInR.YxOF25977z28LInpT/2z6yJ.tV2m67qXoW', N'admin', NULL, NULL, N'2026-05-09 23:28:09', NULL),
(2, N'Admin1', N'admin1@dltnb.vn', N'0123456789', N'$2y$10$4/IFLVkBm.Vrx8IGiB00z.DSg8ow26x.fEyoV5g3WvTOj.bhX44nK', N'admin', NULL, NULL, N'2026-05-10 08:23:09', NULL);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `tbldestination`
--

CREATE TABLE `tbldestination` (
  `Dest_ID` int(11) NOT NULL,
  `Dest_Name` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `tbldestination`
--

INSERT INTO `tbldestination` (`Dest_ID`, `Dest_Name`) VALUES
(1, N'Cần Thơ'),
(2, N'An Giang'),
(3, N'Cà Mau'),
(4, N'Bến Tre'),
(5, N'Kiên Giang'),
(6, N'Đồng Tháp'),
(7, N'Tiền Giang'),
(8, N'Vĩnh Long');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `tbl_tour_review`
--

CREATE TABLE `tbl_tour_review` (
  `id` int(11) NOT NULL,
  `B_ID` int(11) NOT NULL,
  `Tour_ID` int(11) NOT NULL,
  `Cu_ID` int(11) NOT NULL,
  `sao` tinyint(4) NOT NULL DEFAULT 5,
  `noi_dung` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `tbtour`
--

CREATE TABLE `tbtour` (
  `Tour_ID` int(11) NOT NULL,
  `Cat_ID` int(11) DEFAULT NULL,
  `Dest_ID` int(11) DEFAULT NULL,
  `xuat_phat_dest_id` int(11) DEFAULT NULL,
  `ten_tour` varchar(255) NOT NULL,
  `Tour_Image` varchar(255) DEFAULT NULL,
  `thoi_gian` varchar(100) DEFAULT NULL,
  `Price_Adult` decimal(10,0) NOT NULL,
  `Duration` varchar(100) DEFAULT NULL,
  `Vehicle` varchar(100) DEFAULT NULL,
  `Description` text DEFAULT NULL,
  `trang_thai` varchar(50) DEFAULT 'active',
  `created_at` datetime DEFAULT current_timestamp(),
  `mo_ta` text DEFAULT NULL,
  `Price_Child` decimal(10,0) NOT NULL DEFAULT 0,
  `itinerary` text DEFAULT NULL,
  `cancellation_policy` text DEFAULT NULL,
  `rating` decimal(3,1) DEFAULT 4.8,
  `coc_phan_tram` decimal(5,2) NOT NULL DEFAULT 60.00,
  `pct_chia_doi_tac` decimal(5,2) NOT NULL DEFAULT 25.00,
  `pct_chia_nha_xe` decimal(5,2) NOT NULL DEFAULT 50.00,
  `pct_chia_hdv` decimal(5,2) NOT NULL DEFAULT 15.00,
  `pct_chia_web` decimal(5,2) NOT NULL DEFAULT 10.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `tbtour`
--

INSERT INTO `tbtour` (`Tour_ID`, `Cat_ID`, `Dest_ID`, `xuat_phat_dest_id`, `ten_tour`, `Tour_Image`, `thoi_gian`, `Price_Adult`, `Duration`, `Vehicle`, `Description`, `trang_thai`, `created_at`, `mo_ta`, `Price_Child`, `itinerary`, `cancellation_policy`, `rating`, `coc_phan_tram`, `pct_chia_doi_tac`, `pct_chia_nha_xe`, `pct_chia_hdv`, `pct_chia_web`) VALUES
(1, 1, 1, NULL, N'Combo Cần Thơ — Chợ nổi hai ngày', N'images/1.jpg', N'2 Ngày 1 Đêm', 4990000, N'2 Ngày 1 Đêm', N'Xe du lịch, Tàu thuyền', N'Khám phá Cần Thơ gạo trắng nước trong...', N'active', N'2026-05-09 23:28:09', N'Khám phá Cần Thơ gạo trắng nước trong...', 0, NULL, NULL, 4.8, 60.00, 25.00, 50.00, 15.00, 10.00),
(2, 2, 2, NULL, N'Rừng tràm Trà Sư - Châu Đốc', N'images/2.jpg', N'1 Ngày', 1500000, N'1 Ngày', N'Xe du lịch', N'Hành trình xanh ngát tại rừng tràm Trà Sư...', N'active', N'2026-05-09 23:28:09', N'Hành trình xanh ngát tại rừng tràm Trà Sư...', 0, NULL, NULL, 4.8, 60.00, 25.00, 50.00, 15.00, 10.00),
(3, 3, 3, NULL, N'Khám phá Đất Mũi Cà Mau', N'images/3.jpg', N'3 Ngày 2 Đêm', 6500000, N'3 Ngày 2 Đêm', N'Xe du lịch, Cano', N'Đến với điểm cực Nam của Tổ quốc...', N'active', N'2026-05-09 23:28:09', N'Đến với điểm cực Nam của Tổ quốc...', 0, NULL, NULL, 4.8, 60.00, 25.00, 50.00, 15.00, 10.00),
(4, 4, 4, NULL, N'Tour Bến Tre - Vườn dừa xanh', N'images/4.jpg', N'1 ngày', 890000, N'1 ngày', N'Xe du lịch', N'Tham quan vườn dừa, tìm hiểu nghề kẹo dừa và ẩm thực miệt vườn.', N'active', N'2026-05-12 10:53:34', N'Hành trình gọn trong ngày tại xứ dừa Bến Tre: xe đạp hoặc xuồng nhỏ trong vườn, thử kẹo dừa và đặc sản địa phương.', 450000, N'Sáng: khởi hành — vườn dừa — làng nghề.\nTrưa: bữa trưa đặc sản.\nChiều: mua sắm nhẹ — kết thúc.', N'Hủy trước 48h: hoàn 80%. Hủy trong 24h: phí 30%.', 4.7, 60.00, 25.00, 50.00, 15.00, 10.00),
(5, 4, 6, NULL, N'Tour Đồng Tháp - Sen hồng và làng quê', N'images/5.jpg', N'2 ngày', 3290000, N'2 ngày', N'Xe du lịch', N'Đồng Tháp mùa sen, nhịp sống chậm ven kênh rạch.', N'active', N'2026-05-12 10:53:34', N'Ghé đồng sen, làng nghề, chợ nổi nhỏ và nhà vườn; phù hợp gia đình và nhóm nhỏ.', 1650000, N'Ngày 1: đồng sen — nhà vườn — tối nghỉ địa phương.\nNgày 2: chợ quê — trải nghiệm ẩm thực — về.', N'Hủy trước 72h: hoàn 70%. Dịp lễ: phụ thu theo thông báo.', 4.8, 60.00, 25.00, 50.00, 15.00, 10.00),
(6, 4, 8, NULL, N'Tour Vĩnh Long - Homestay miệt vườn', N'images/6.jpg', N'2 ngày', 2790000, N'2 ngày', N'Xe du lịch', N'Nghỉ homestay, học làm bánh, đi chợ nổi nhỏ.', N'active', N'2026-05-12 10:53:34', N'Trải nghiệm sống cùng nhà vườn, ăn đặc sản dân dã, đạp xe ven kênh.', 1400000, N'Ngày 1: homestay — làm bánh — tối giao lưu.\nNgày 2: chợ nổi — vườn trái cây — về.', N'Hủy trước 48h: hoàn 60%.', 4.6, 60.00, 25.00, 50.00, 15.00, 10.00),
(7, 3, 5, NULL, N'Tour Kiên Giang - Biển đảo và hoàng hôn', N'images/7.jpg', N'3 ngày', 5890000, N'3 ngày', N'Xe du lịch, tàu cao tốc (theo chương trình)', N'Tuyến biển đảo Kiên Giang: biển xanh, hải sản tươi, góc chụp hoàng hôn.', N'active', N'2026-05-12 10:53:35', N'Lịch trình tham khảo theo tuyến Phú Quốc / Hà Tiên tùy mùa; liên hệ để xác nhận phương tiện.', 2900000, N'Ngày 1: ra đảo — nhận phòng — tự do tắm biển.\nNgày 2: tham quan — hải sản.\nNgày 3: mua sắm — về đất liền.', N'Theo điều khoản kỳ nghỉ biển: hủy sớm hoàn cao hơn.', 4.9, 60.00, 25.00, 50.00, 15.00, 10.00),
(8, 1, 7, NULL, N'Tour Tiền Giang - Mỹ Tho và cồn Phụng', N'images/8.jpg', N'1 ngày', 1190000, N'1 ngày', N'Xe du lịch, tàu thuyền', N'Một ngày sông nước: cồn, vườn trái, đờn ca tài tử.', N'active', N'2026-05-12 10:53:35', N'Khởi hành Mỹ Tho, thuyền nhỏ vào cồn, ăn trái cây miệt vườn, nghe nghệ thuật địa phương.', 0, N'Sáng: tập trung — thuyền — cồn Phụng.\nTrưa: bữa trưa đặc sản.\nChiều: về TP.HCM / Cần Thơ theo chương trình.', N'Hủy trước 24h: hoàn 50%.', 4.5, 60.00, 25.00, 50.00, 15.00, 10.00);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `tbtourcategory`
--

CREATE TABLE `tbtourcategory` (
  `Cat_ID` int(11) NOT NULL,
  `Cat_Name` varchar(255) NOT NULL,
  `Cat_Slug` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `tbtourcategory`
--

INSERT INTO `tbtourcategory` (`Cat_ID`, `Cat_Name`, `Cat_Slug`) VALUES
(1, N'Chợ nổi', N'cho-noi'),
(2, N'Rừng tràm', N'rung-tram'),
(3, N'Biển đảo', N'bien-dao'),
(4, N'Miệt vườn', N'miet-vuon'),
(5, N'Tour ngắn ngày', N'tour-ngan-ngay');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `tbtour_images`
--

CREATE TABLE `tbtour_images` (
  `id` int(11) NOT NULL,
  `tour_id` int(11) NOT NULL,
  `image_path` varchar(500) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `tbtour_images`
--

INSERT INTO `tbtour_images` (`id`, `tour_id`, `image_path`, `sort_order`, `created_at`) VALUES
(1, 1, N'images/9.jpg', 1, N'2026-05-12 10:53:51'),
(2, 1, N'images/10.jpg', 2, N'2026-05-12 10:53:51'),
(3, 1, N'images/11.jpg', 3, N'2026-05-12 10:53:51'),
(4, 2, N'images/12.jpg', 1, N'2026-05-12 10:53:51'),
(5, 2, N'images/13.jpg', 2, N'2026-05-12 10:53:51'),
(6, 2, N'images/14.jpg', 3, N'2026-05-12 10:53:51'),
(7, 3, N'images/15.jpg', 1, N'2026-05-12 10:53:51'),
(8, 3, N'images/16.jpg', 2, N'2026-05-12 10:53:51'),
(9, 3, N'images/17.jpg', 3, N'2026-05-12 10:53:51'),
(10, 4, N'images/18.jpg', 1, N'2026-05-12 10:53:51'),
(11, 4, N'images/19.jpg', 2, N'2026-05-12 10:53:51'),
(12, 5, N'images/20.jpg', 1, N'2026-05-12 10:53:51'),
(13, 5, N'images/21.jpg', 2, N'2026-05-12 10:53:51'),
(14, 6, N'images/22.jpg', 1, N'2026-05-12 10:53:51'),
(15, 6, N'images/23.jpg', 2, N'2026-05-12 10:53:51'),
(16, 7, N'images/24.jpg', 1, N'2026-05-12 10:53:51'),
(17, 7, N'images/25.jpg', 2, N'2026-05-12 10:53:51'),
(18, 8, N'images/26.jpg', 1, N'2026-05-12 10:53:51');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `tour_diem_tap_trung`
--

CREATE TABLE `tour_diem_tap_trung` (
  `id` int(11) NOT NULL,
  `tour_id` int(11) NOT NULL,
  `ten_diem` varchar(255) NOT NULL,
  `dia_chi` varchar(500) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `tour_weekly_slot`
--

CREATE TABLE `tour_weekly_slot` (
  `id` int(11) NOT NULL,
  `tour_id` int(11) NOT NULL,
  `thu_trong_tuan` tinyint(4) NOT NULL COMMENT '1=Mon..7=Sun',
  `gio_xuat_phat` varchar(10) DEFAULT NULL,
  `so_cho_mac_dinh` int(11) NOT NULL DEFAULT 29,
  `xe_id` int(11) DEFAULT NULL,
  `doi_tac_diem_id` int(11) DEFAULT NULL,
  `diem_don_chinh` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `xe`
--

CREATE TABLE `xe` (
  `id` int(11) NOT NULL,
  `nha_xe_id` int(11) NOT NULL,
  `bien_so` varchar(30) NOT NULL,
  `ten_loai_xe` varchar(120) DEFAULT NULL,
  `so_ghe` int(11) NOT NULL DEFAULT 29,
  `trang_thai` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `xe`
--

INSERT INTO `xe` (`id`, `nha_xe_id`, `bien_so`, `ten_loai_xe`, `so_ghe`, `trang_thai`, `created_at`) VALUES
(1, 1, N'51B-123.45', N'Thaco 45 chỗ', 45, N'active', N'2026-05-12 11:11:22'),
(2, 1, N'51B-234.56', N'Ford Transit VIP', 16, N'active', N'2026-05-12 11:11:22'),
(3, 2, N'68H-901.23', N'Universe 29 chỗ', 29, N'active', N'2026-05-12 11:11:22'),
(4, 2, N'68L-778.88', N'Samco 34 chỗ', 34, N'active', N'2026-05-12 11:11:22'),
(5, 3, N'66B-045.18', N'Hyundai County 29 chỗ', 29, N'active', N'2026-05-12 11:11:22'),
(6, 3, N'66F-112.00', N'Thaco 16 chỗ', 16, N'active', N'2026-05-12 11:11:22');

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `booking_revenue_split`
--
ALTER TABLE `booking_revenue_split`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_split_booking_part` (`booking_id`,`part_key`),
  ADD KEY `idx_split_booking` (`booking_id`);

--
-- Chỉ mục cho bảng `doi_tac_diem_den`
--
ALTER TABLE `doi_tac_diem_den`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_dtd_dest` (`dest_id`);

--
-- Chỉ mục cho bảng `lich_khai_hanh`
--
ALTER TABLE `lich_khai_hanh`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tour_id` (`tour_id`),
  ADD KEY `fk_lich_xe` (`xe_id`),
  ADD KEY `fk_lich_doi_tac` (`doi_tac_diem_id`);

--
-- Chỉ mục cho bảng `lich_khai_hanh_xe`
--
ALTER TABLE `lich_khai_hanh_xe`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_lkx_lich` (`lich_id`),
  ADD KEY `idx_lkx_xe` (`xe_id`);

--
-- Chỉ mục cho bảng `nha_xe`
--
ALTER TABLE `nha_xe`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `site_business_settings`
--
ALTER TABLE `site_business_settings`
  ADD PRIMARY KEY (`k`);

--
-- Chỉ mục cho bảng `tblblog`
--
ALTER TABLE `tblblog`
  ADD PRIMARY KEY (`Blog_ID`),
  ADD KEY `idx_blog_cat` (`Cat_ID`);

--
-- Chỉ mục cho bảng `tblblogcategory`
--
ALTER TABLE `tblblogcategory`
  ADD PRIMARY KEY (`Cat_ID`);

--
-- Chỉ mục cho bảng `tblbooking`
--
ALTER TABLE `tblbooking`
  ADD PRIMARY KEY (`B_ID`),
  ADD UNIQUE KEY `ma_don` (`ma_don`),
  ADD KEY `Cu_ID` (`Cu_ID`),
  ADD KEY `Tour_ID` (`Tour_ID`),
  ADD KEY `fk_booking_lich` (`schedule_id`);

--
-- Chỉ mục cho bảng `tblcontact`
--
ALTER TABLE `tblcontact`
  ADD PRIMARY KEY (`Contact_ID`);

--
-- Chỉ mục cho bảng `tblcustomer`
--
ALTER TABLE `tblcustomer`
  ADD PRIMARY KEY (`Cu_ID`),
  ADD UNIQUE KEY `Cu_Email` (`Cu_Email`);

--
-- Chỉ mục cho bảng `tbldestination`
--
ALTER TABLE `tbldestination`
  ADD PRIMARY KEY (`Dest_ID`);

--
-- Chỉ mục cho bảng `tbl_tour_review`
--
ALTER TABLE `tbl_tour_review`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_review_booking` (`B_ID`),
  ADD KEY `idx_rev_tour` (`Tour_ID`),
  ADD KEY `fk_rev_cu` (`Cu_ID`);

--
-- Chỉ mục cho bảng `tbtour`
--
ALTER TABLE `tbtour`
  ADD PRIMARY KEY (`Tour_ID`),
  ADD KEY `Cat_ID` (`Cat_ID`),
  ADD KEY `Dest_ID` (`Dest_ID`);

--
-- Chỉ mục cho bảng `tbtourcategory`
--
ALTER TABLE `tbtourcategory`
  ADD PRIMARY KEY (`Cat_ID`),
  ADD UNIQUE KEY `Cat_Slug` (`Cat_Slug`);

--
-- Chỉ mục cho bảng `tbtour_images`
--
ALTER TABLE `tbtour_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tour_images_tour` (`tour_id`);

--
-- Chỉ mục cho bảng `tour_diem_tap_trung`
--
ALTER TABLE `tour_diem_tap_trung`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ttt_tour` (`tour_id`);

--
-- Chỉ mục cho bảng `tour_weekly_slot`
--
ALTER TABLE `tour_weekly_slot`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tws_tour` (`tour_id`);

--
-- Chỉ mục cho bảng `xe`
--
ALTER TABLE `xe`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_xe_nha` (`nha_xe_id`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `booking_revenue_split`
--
ALTER TABLE `booking_revenue_split`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT cho bảng `doi_tac_diem_den`
--
ALTER TABLE `doi_tac_diem_den`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT cho bảng `lich_khai_hanh`
--
ALTER TABLE `lich_khai_hanh`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT cho bảng `lich_khai_hanh_xe`
--
ALTER TABLE `lich_khai_hanh_xe`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT cho bảng `nha_xe`
--
ALTER TABLE `nha_xe`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT cho bảng `tblblog`
--
ALTER TABLE `tblblog`
  MODIFY `Blog_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=113;

--
-- AUTO_INCREMENT cho bảng `tblblogcategory`
--
ALTER TABLE `tblblogcategory`
  MODIFY `Cat_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT cho bảng `tblbooking`
--
ALTER TABLE `tblbooking`
  MODIFY `B_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT cho bảng `tblcontact`
--
ALTER TABLE `tblcontact`
  MODIFY `Contact_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `tblcustomer`
--
ALTER TABLE `tblcustomer`
  MODIFY `Cu_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT cho bảng `tbldestination`
--
ALTER TABLE `tbldestination`
  MODIFY `Dest_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT cho bảng `tbl_tour_review`
--
ALTER TABLE `tbl_tour_review`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `tbtour`
--
ALTER TABLE `tbtour`
  MODIFY `Tour_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT cho bảng `tbtourcategory`
--
ALTER TABLE `tbtourcategory`
  MODIFY `Cat_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT cho bảng `tbtour_images`
--
ALTER TABLE `tbtour_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT cho bảng `tour_diem_tap_trung`
--
ALTER TABLE `tour_diem_tap_trung`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `tour_weekly_slot`
--
ALTER TABLE `tour_weekly_slot`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `xe`
--
ALTER TABLE `xe`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Các ràng buộc cho các bảng đã đổ
--

--
-- Các ràng buộc cho bảng `booking_revenue_split`
--
ALTER TABLE `booking_revenue_split`
  ADD CONSTRAINT `fk_split_booking` FOREIGN KEY (`booking_id`) REFERENCES `tblbooking` (`B_ID`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `doi_tac_diem_den`
--
ALTER TABLE `doi_tac_diem_den`
  ADD CONSTRAINT `fk_dtd_dest` FOREIGN KEY (`dest_id`) REFERENCES `tbldestination` (`Dest_ID`) ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `lich_khai_hanh`
--
ALTER TABLE `lich_khai_hanh`
  ADD CONSTRAINT `fk_lich_doi_tac` FOREIGN KEY (`doi_tac_diem_id`) REFERENCES `doi_tac_diem_den` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_lich_tour` FOREIGN KEY (`tour_id`) REFERENCES `tbtour` (`Tour_ID`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_lich_xe` FOREIGN KEY (`xe_id`) REFERENCES `xe` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `lich_khai_hanh_xe`
--
ALTER TABLE `lich_khai_hanh_xe`
  ADD CONSTRAINT `fk_lkx_lich` FOREIGN KEY (`lich_id`) REFERENCES `lich_khai_hanh` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_lkx_xe` FOREIGN KEY (`xe_id`) REFERENCES `xe` (`id`) ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `tblblog`
--
ALTER TABLE `tblblog`
  ADD CONSTRAINT `fk_blog_category` FOREIGN KEY (`Cat_ID`) REFERENCES `tblblogcategory` (`Cat_ID`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `tblbooking`
--
ALTER TABLE `tblbooking`
  ADD CONSTRAINT `fk_booking_customer` FOREIGN KEY (`Cu_ID`) REFERENCES `tblcustomer` (`Cu_ID`),
  ADD CONSTRAINT `fk_booking_lich` FOREIGN KEY (`schedule_id`) REFERENCES `lich_khai_hanh` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_booking_tour` FOREIGN KEY (`Tour_ID`) REFERENCES `tbtour` (`Tour_ID`);

--
-- Các ràng buộc cho bảng `tbl_tour_review`
--
ALTER TABLE `tbl_tour_review`
  ADD CONSTRAINT `fk_rev_booking` FOREIGN KEY (`B_ID`) REFERENCES `tblbooking` (`B_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_rev_cu` FOREIGN KEY (`Cu_ID`) REFERENCES `tblcustomer` (`Cu_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_rev_tour` FOREIGN KEY (`Tour_ID`) REFERENCES `tbtour` (`Tour_ID`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `tbtour`
--
ALTER TABLE `tbtour`
  ADD CONSTRAINT `fk_tour_cat` FOREIGN KEY (`Cat_ID`) REFERENCES `tbtourcategory` (`Cat_ID`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_tour_dest` FOREIGN KEY (`Dest_ID`) REFERENCES `tbldestination` (`Dest_ID`) ON DELETE SET NULL;

--
-- Các ràng buộc cho bảng `tbtour_images`
--
ALTER TABLE `tbtour_images`
  ADD CONSTRAINT `fk_tour_images_tour` FOREIGN KEY (`tour_id`) REFERENCES `tbtour` (`Tour_ID`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `tour_diem_tap_trung`
--
ALTER TABLE `tour_diem_tap_trung`
  ADD CONSTRAINT `fk_ttt_tour` FOREIGN KEY (`tour_id`) REFERENCES `tbtour` (`Tour_ID`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `tour_weekly_slot`
--
ALTER TABLE `tour_weekly_slot`
  ADD CONSTRAINT `fk_tws_tour` FOREIGN KEY (`tour_id`) REFERENCES `tbtour` (`Tour_ID`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `xe`
--
ALTER TABLE `xe`
  ADD CONSTRAINT `fk_xe_nha_xe` FOREIGN KEY (`nha_xe_id`) REFERENCES `nha_xe` (`id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
