-- Seed tin tức (tblblogcategory + tblblog) — dùng ảnh có sẵn trong thư mục images/
-- Chuỗi Unicode: tiền tố N' (utf8mb4) cho tiếng Việt trên MySQL.
-- Chạy: mysql -u root tour_du_lich < database_seed_blog.sql
-- Có thể chạy lại an toàn: dùng INSERT IGNORE / Blog_ID cố định 101–112

USE `tour_du_lich`;

INSERT IGNORE INTO `tblblogcategory` (`Cat_ID`, `Cat_Name`) VALUES
(1, N'Cẩm nang miền Tây'),
(2, N'Điểm đến'),
(3, N'Ẩm thực & chợ nổi'),
(4, N'Mẹo di chuyển'),
(5, N'Tin công ty');

INSERT IGNORE INTO `tblblog` (`Blog_ID`, `Cat_ID`, `Blog_Title`, `Blog_Content`, `Blog_Image`, `Author`, `created_at`) VALUES
(101, 1, N'Khởi động một ngày ở chợ nổi Cái Răng',
N'Chợ nổi thường nhộn nhịp nhất vào sáng sớm. Bạn nên xuất phát từ Ninh Kiều trước 6 giờ để kịp cảnh tàu xuồng san sát, cà phê vợt và món hủ tiếu nóng hổi trên sông.\r\n\r\nNhớ mang theo nón rộng vành, kem chống nắng và một chai nước nhỏ. Nếu mua trái cây, hỏi giá rõ ràng và cân lại trước khi thanh toán để tránh hiểu nhầm.',
N'images/1.jpg', N'Ban biên tập', DATE_SUB(NOW(), INTERVAL 12 DAY)),

(102, 2, N'Rừng tràm Trà Sư — đi thuyền xuyên màn xanh',
N'Đường xuyên rừng tràm cho cảm giác lơ lửng giữa mặt nước phủ đầy sen và súng. Mùa nước cao (khoảng tháng 9–11) cây trầm càng um tùm, chim nhiều hơn.\r\n\r\nKết hợp tour Châu Đốc một ngày hoặc hai ngày một đêm để vừa rừng tràm vừa núi Sam, chùa cổ và chợ Tịnh Biên.',
N'images/2.jpg', N'Ban biên tập', DATE_SUB(NOW(), INTERVAL 11 DAY)),

(103, 3, N'Ăn sáng miền Tây: từ bún mắm tới bánh canh ghẹ',
N'Bữa sáng ở miền Tây đa dạng: bún mắm nước lèo đậm đà, bánh canh cua hoặc ghẹ ngọt nước, hủ tiếu sa tế thơm. Chợ nổi còn có bánh ướt thịt nướng, bánh xèo nhỏ gói trong lá cải.\r\n\r\nGợi ý: thử nhiều món nhỏ thay vì một tô lớn để trải nghiệm trọn vẹn hương vị địa phương.',
N'images/3.jpg', N'Ban biên tập', DATE_SUB(NOW(), INTERVAL 10 DAY)),

(104, 2, N'Vĩnh Long — miệt vườn, cầu khỉ và trái cây tươi',
N'Vườn cây ăn trái ở Vĩnh Long cho phép bạn tự tay hái xoài, mận, vú sữa tùy mùa. Một số nhà vườn có lunch nhẹ với cá lóc nướng trui, canh chua cá bông lau.\r\n\r\nNên đặt trước qua công ty lữ hành để được hướng dẫn an toàn khi đi thuyền nhỏ trên rạch.',
N'images/tours/tour-vinh-long-miet-vuon.jpg', N'Ban biên tập', DATE_SUB(NOW(), INTERVAL 9 DAY)),

(105, 4, N'Xe giường nằm và xe limousine: chọn sao cho hợp lộ trình',
N'Với quãng đường dài từ TP.HCM xuống Cần Thơ hoặc An Giang, xe giường nằm vẫn phổ biến; limousine phù hợp nhóm nhỏ, cần chỗ ngồi rộng và đón tận nơi.\r\n\r\nKiểm tra điểm đón cố định, giờ chạy và chính sách đổi trả trước khi đặt vé online.',
N'images/10.jpg', N'Ban biên tập', DATE_SUB(NOW(), INTERVAL 8 DAY)),

(106, 1, N'Mùa nước nổi: nên mang gì trong balo?',
N'Áo mưa gọn, dép xốp chống trơn, túi chống nước cho điện thoại và giấy tờ là bộ ba cần thiết. Thêm khăn ướt và thuốc chống côn trùng nếu đi vườn hoặc đồng quê.\r\n\r\nTrang phục nên chọn vải thoáng, màu tối dễ giặt vì có thể dính bùn nhẹ khi lên xuồng.',
N'images/15.jpg', N'Ban biên tập', DATE_SUB(NOW(), INTERVAL 7 DAY)),

(107, 2, N'Bến Tre — cồn Phụng, kẹo dừa và làng nghề',
N'Cù lao Bến Tre nổi tiếng với dừa, kẹo dừa và các sản phẩm lưu niệm từ xơ dừa. Tham quan cồn Phụng kết hợp nghe đờn ca tài tử và ăn trưa nhà vườn là lịch trình quen thuộc.\r\n\r\nBuổi chiều có thể dành cho xưởng kẹo hoặc làm bánh tráng thủ công nếu đi cùng trẻ em.',
N'images/tours/tour-ben-tre-vuon.jpg', N'Ban biên tập', DATE_SUB(NOW(), INTERVAL 6 DAY)),

(108, 3, N'Chợ đêm và món ăn vặt sau tour ban ngày',
N'Sau khi kết thúc tour sông nước, chợ đêm Cần Thơ hoặc phố ẩm thực quanh Bến Ninh Kiều là điểm hẹn lý tưởng: nước mía, chè, bánh flan, ốc luộc hoặc lẩu mắm nhẹ.\r\n\r\nĂn vặt vừa phải để sáng hôm sau vẫn khoẻ cho chuyến đi tiếp theo.',
N'images/20.jpg', N'Ban biên tập', DATE_SUB(NOW(), INTERVAL 5 DAY)),

(109, 2, N'Đồng Tháp sen hồng — thời điểm chụp ảnh đẹp nhất',
N'Hồ sen rộng ở Đồng Tháp thường nở rộ vào buổi sáng. Ánh sáng dịu và sương nhẹ giúp ảnh có chiều sâu. Nên đi thuyền nhỏ cùng người địa phương để không làm tổn thương đầm sen.\r\n\r\nKính gọng rộng và ống tele nhẹ sẽ hữu ích hơn ống kính cồng kềnh trên xuồng.',
N'images/tours/tour-dong-thap-sen.jpg', N'Ban biên tập', DATE_SUB(NOW(), INTERVAL 4 DAY)),

(110, 5, N'Du Lịch Tây Nam Bộ cập nhật lịch tour cuối tuần',
N'Chúng tôi mở thêm suất cuối tuần cho các tuyến Cần Thơ — chợ nổi và Bến Tre miệt vườn. Quý khách có thể xem giá và chỗ trống trực tiếp trên website hoặc gọi tổng đài để được tư vấn combo phù hợp gia đình.\r\n\r\nƯu đãi nhóm từ 6 khách trở lên áp dụng đến hết tháng hiện tại.',
N'images/7.jpg', N'Quản trị', DATE_SUB(NOW(), INTERVAL 3 DAY)),

(111, 1, N'Phú Quốc — gợi ý lịch trình ba ngày gọn',
N'Ngày một tập trung biển và hoàng hôn Dinh Cậu. Ngày hai đảo nhỏ hoặc câu cá, lặn nhẹ. Ngày ba chợ Đêm và hải sản tươi. Tránh lịch quá dày nếu đi cùng người lớn tuổi hoặc trẻ nhỏ.\r\n\r\nKiểm tra thủy triều và thời tiết biển trước khi đặt cano hoặc tour đảo.',
N'images/tours/tour-kien-giang-bien.jpg', N'Ban biên tập', DATE_SUB(NOW(), INTERVAL 2 DAY)),

(112, 4, N'Ứng dụng bản đồ và mạng di động khi du lịch tỉnh',
N'Tải sẵn bản đồ offline cho khu vực Cần Thơ và An Giang. Một số cù lao sóng yếu: chuẩn bị tiền mặt nhỏ và danh bạ khách sạn phòng khi cần gọi xe.\r\n\r\nPin dự phòng và cáp sạc chuẩn giúp cả ngày dài trên sông và đường đất vẫn liên lạc được.',
N'images/26.jpg', N'Ban biên tập', DATE_SUB(NOW(), INTERVAL 1 DAY));
