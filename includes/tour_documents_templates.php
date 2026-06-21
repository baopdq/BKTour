<?php
/**
 * Nội dung từng mẫu văn bản (HTML).
 */
declare(strict_types=1);

// [Dòng 7 - 41]: Hàm tour_doc_tpl_hop_dong_du_lich định nghĩa mẫu in hợp đồng dịch vụ lữ hành đầy đủ bao gồm thông tin pháp lý bên A, bên B, thông số tour, điều khoản và chữ ký.
function tour_doc_tpl_hop_dong_du_lich(array $ctx): string
{
    $o = $ctx['org'];
    $b = $ctx['b'];
    return tour_doc_header_block($ctx)
        . tour_doc_title('Hợp đồng du lịch')
        . tour_doc_can_cu()
        . '<p class="doc-intro">Hôm nay, ngày ' . tour_doc_e($ctx['ngay_in']) . ', tại ' . tour_doc_e($ctx['noi_lap']) . ', chúng tôi gồm:</p>'
        . '<p class="doc-party"><strong>Bên A (Bên cung cấp dịch vụ lữ hành):</strong> ' . tour_doc_e($o['org_ten'])
        . ', địa chỉ ' . tour_doc_e($o['org_dia_chi']) . ', MST ' . tour_doc_e($o['org_mst'])
        . ', đại diện là <strong>' . tour_doc_e($o['org_dai_dien']) . '</strong> — ' . tour_doc_e($o['org_chuc_vu'])
        . ', ' . tour_doc_e($o['org_giay_uy_quyen']) . '.</p>'
        . '<p class="doc-party"><strong>Bên B (Khách hàng / người đại diện đoàn):</strong> Ông/Bà <strong>' . tour_doc_e($b['Cu_Name']) . '</strong>'
        . ', địa chỉ ' . tour_doc_e($b['Cu_Address'] ?? '…………………………') . ', CMND/CCCD số ……………… cấp ngày ……/……/……'
        . ', ĐT ' . tour_doc_e($b['Cu_Phone']) . ', Email ' . tour_doc_e($b['Cu_Email']) . '.</p>'
        . '<p>Hai bên thỏa thuận ký hợp đồng du lịch với các điều khoản sau:</p>'
        . '<p class="doc-dieu"><strong>Điều 1. Nội dung dịch vụ</strong></p>'
        . tour_doc_tour_table($ctx)
        . '<p class="doc-dieu"><strong>Điều 2. Giá trị hợp đồng và phương thức thanh toán</strong></p>'
        . '<p>Tổng giá trị: <strong>' . tour_doc_money($b['tong_tien']) . '</strong>. '
        . 'Khách hàng đặt cọc <strong>' . tour_doc_money($b['tien_coc'] ?? 0) . '</strong>; '
        . 'số còn lại thanh toán trước ngày khởi hành hoặc theo thông báo của Bên A.</p>'
        . '<p class="doc-dieu"><strong>Điều 3. Quyền và nghĩa vụ các bên</strong></p>'
        . '<p>Bên A tổ chức chương trình đúng lịch trình công bố; hướng dẫn viên có trách nhiệm nghiệp vụ; '
        . 'bảo đảm phương tiện vận chuyển theo cam kết. Bên B cung cấp thông tin trung thực; '
        . 'tuân thủ nội quy an toàn; thanh toán đúng hạn; mang giấy tờ tùy thân hợp lệ.</p>'
        . '<p class="doc-dieu"><strong>Điều 4. Thay đổi, hủy chuyến</strong></p>'
        . '<p>Trường hợp hủy do lỗi khách quy định tại chính sách hủy tour của Bên A. '
        . 'Bất khả kháng (thiên tai, dịch bệnh…) hai bên thương lượng hoặc chuyển ngày.</p>'
        . '<p class="doc-dieu"><strong>Điều 5. Giải quyết tranh chấp</strong></p>'
        . '<p>Ưu tiên thương lượng; không thỏa thuận được thì Tòa án nhân dân nơi Bên A đặt trụ sở giải quyết.</p>'
        . '<p class="doc-dieu"><strong>Điều 6. Hiệu lực</strong></p>'
        . '<p>Hợp đồng có hiệu lực kể từ ngày ký. Lập thành 02 bản có giá trị pháp lý như nhau, mỗi bên giữ 01 bản.</p>'
        . tour_doc_signatures($ctx);
}

// [Dòng 43 - 55]: Hàm tour_doc_tpl_phieu_dat_dich_vu định nghĩa mẫu in phiếu ghi nhận yêu cầu đặt chỗ và đặt cọc dịch vụ ban đầu.
function tour_doc_tpl_phieu_dat_dich_vu(array $ctx): string
{
    $b = $ctx['b'];
    return tour_doc_header_block($ctx)
        . tour_doc_title('Phiếu đặt dịch vụ du lịch')
        . '<p>Kính gửi: ' . tour_doc_e($ctx['org']['org_ten']) . '</p>'
        . '<p>Chúng tôi đề nghị đặt dịch vụ du lịch với nội dung sau:</p>'
        . tour_doc_tour_table($ctx)
        . '<p><strong>Thông tin người liên hệ:</strong> ' . tour_doc_e($b['Cu_Name']) . ' — ' . tour_doc_e($b['Cu_Phone']) . '</p>'
        . '<p>Ghi chú đơn: ' . tour_doc_e($b['ghi_chu'] ?? 'Không') . '</p>'
        . '<p class="doc-indent">………………, ngày ' . tour_doc_e($ctx['ngay_in']) . '</p>'
        . '<p class="doc-indent"><strong>NGƯỜI ĐẶT DỊCH VỤ</strong><br><em>(Ký, ghi rõ họ tên)</em></p>';
}

// [Dòng 57 - 72]: Hàm tour_doc_tpl_thong_bao_xac_nhan định nghĩa mẫu thư xác nhận chấp thuận đặt tour của công ty gửi tới quý khách hàng.
function tour_doc_tpl_thong_bao_xac_nhan(array $ctx): string
{
    $o = $ctx['org'];
    $b = $ctx['b'];
    return tour_doc_header_block($ctx)
        . tour_doc_title('Thông báo xác nhận đặt tour')
        . '<p>Kính gửi: Quý khách <strong>' . tour_doc_e($b['Cu_Name']) . '</strong></p>'
        . '<p>' . tour_doc_e($o['org_ten']) . ' trân trọng thông báo đã tiếp nhận và xác nhận đơn đặt tour như sau:</p>'
        . tour_doc_tour_table($ctx)
        . '<p>Trạng thái thanh toán: <strong>' . tour_doc_e($b['trang_thai_tt'] ?? '') . '</strong>. '
        . 'Quý khách vui lòng hoàn tất thủ tục cọc / thanh toán theo hướng dẫn để giữ chỗ.</p>'
        . '<p>Mọi thắc mắc xin liên hệ bộ phận chăm sóc: ' . tour_doc_e($o['org_dien_thoai']) . '.</p>'
        . '<p class="doc-indent">Trân trọng./.</p>'
        . '<p class="doc-indent"><strong>' . tour_doc_e($o['org_dai_dien']) . '</strong><br>'
        . tour_doc_e($o['org_chuc_vu']) . ' — ' . tour_doc_e($o['org_ten']) . '</p>';
}

// [Dòng 74 - 92]: Hàm tour_doc_tpl_danh_sach_hanh_khach dựng bảng kê danh sách hành khách đi cùng đoàn để phục vụ khai báo và làm thủ tục bảo hiểm/vận chuyển.
function tour_doc_tpl_danh_sach_hanh_khach(array $ctx): string
{
    $b = $ctx['b'];
    $n = max(1, (int) $b['so_nguoi_lon'] + (int) $b['so_tre_em']);
    $rows = '';
    for ($i = 1; $i <= $n; $i++) {
        $rows .= '<tr><td style="text-align:center">' . $i . '</td>'
            . '<td></td><td></td><td></td><td></td><td></td><td></td></tr>';
    }
    return tour_doc_header_block($ctx)
        . tour_doc_title('Danh sách hành khách')
        . '<p>Tour: <strong>' . tour_doc_e($b['ten_tour']) . '</strong> — Mã đơn: <strong>' . tour_doc_e($b['ma_don']) . '</strong></p>'
        . '<table class="doc-table doc-table-bordered"><thead><tr>'
        . '<th>STT</th><th>Họ và tên</th><th>Năm sinh</th><th>Giới tính</th>'
        . '<th>CCCD/HC</th><th>Quốc tịch</th><th>Ghi chú</th></tr></thead><tbody>'
        . $rows . '</tbody></table>'
        . '<p class="doc-note">Ghi chú: Khách đại diện đoàn: ' . tour_doc_e($b['Cu_Name']) . ' — ' . tour_doc_e($b['Cu_Phone']) . '</p>'
        . tour_doc_signatures($ctx, 'TRƯỞNG ĐOÀN / KHÁCH ĐẠI DIỆN');
}

// [Dòng 94 - 109]: Hàm tour_doc_tpl_phieu_thu_coc định nghĩa mẫu phiếu biên nhận thu tiền đặt cọc giữ chỗ của khách hàng (tiền mặt / chuyển khoản).
function tour_doc_tpl_phieu_thu_coc(array $ctx): string
{
    $o = $ctx['org'];
    $b = $ctx['b'];
    return tour_doc_header_block($ctx)
        . tour_doc_title('Phiếu thu tiền đặt cọc')
        . '<p>Hôm nay, ngày ' . tour_doc_e($ctx['ngay_in']) . ', chúng tôi thu của:</p>'
        . '<p>Ông/Bà: <strong>' . tour_doc_e($b['Cu_Name']) . '</strong> · ĐT: ' . tour_doc_e($b['Cu_Phone']) . '</p>'
        . '<p>Số tiền: <strong>' . tour_doc_money($b['tien_coc'] ?? 0) . '</strong> '
        . '(Bằng chữ: ……………………………………………………………)</p>'
        . '<p>Lý do thu: Đặt cọc giữ chỗ tour <strong>' . tour_doc_e($b['ten_tour']) . '</strong>, mã đơn <strong>' . tour_doc_e($b['ma_don']) . '</strong>.</p>'
        . '<p>Hình thức: ☐ Tiền mặt &nbsp; ☐ Chuyển khoản (VNPAY/ ngân hàng) &nbsp; Mã GD: ' . tour_doc_e($b['vnp_transaction_no'] ?? '…………') . '</p>'
        . '<div class="doc-signatures"><div class="doc-sign-col"><p class="sign-title">NGƯỜI NỘP TIỀN</p><p class="sign-hint">Ký</p></div>'
        . '<div class="doc-sign-col"><p class="sign-title">THU NGÂN / KẾ TOÁN</p><p class="sign-hint">Ký, đóng dấu</p>'
        . '<p>' . tour_doc_e($o['org_ten']) . '</p></div></div>';
}

// [Dòng 111 - 123]: Hàm tour_doc_tpl_bien_nhan_thanh_toan định nghĩa mẫu in biên nhận xác nhận số tiền thanh toán thực tế của khách hàng.
function tour_doc_tpl_bien_nhan_thanh_toan(array $ctx): string
{
    $b = $ctx['b'];
    $paid = ($b['trang_thai_tt'] ?? '') === 'da_thanh_toan' ? $b['tong_tien'] : ($b['tien_coc'] ?? 0);
    return tour_doc_header_block($ctx)
        . tour_doc_title('Biên nhận thanh toán')
        . '<p>Tôi đã nhận của Ông/Bà <strong>' . tour_doc_e($b['Cu_Name']) . '</strong> số tiền:</p>'
        . '<p class="doc-amount">' . tour_doc_money($paid) . '</p>'
        . '<p>Để thanh toán dịch vụ tour: <strong>' . tour_doc_e($b['ten_tour']) . '</strong> (Mã: ' . tour_doc_e($b['ma_don']) . ').</p>'
        . '<p>Biên nhận này là căn cứ đối chiếu; không thay thế hóa đơn GTGT (nếu có).</p>'
        . '<p class="doc-indent">………………, ngày ' . tour_doc_e($ctx['ngay_in']) . '</p>'
        . tour_doc_signatures($ctx, 'NGƯỜI NỘP TIỀN');
}

// [Dòng 125 - 141]: Hàm tour_doc_tpl_bien_ban_ban_giao định nghĩa biên bản bàn giao hồ sơ, vé tham quan và thông tin liên quan trước chuyến đi.
function tour_doc_tpl_bien_ban_ban_giao(array $ctx): string
{
    return tour_doc_header_block($ctx)
        . tour_doc_title('Biên bản bàn giao hồ sơ tour')
        . tour_doc_can_cu()
        . '<p>Các bên cùng lập biên bản bàn giao hồ sơ, tài liệu phục vụ chuyến đi:</p>'
        . tour_doc_tour_table($ctx)
        . '<table class="doc-table doc-table-bordered"><thead><tr><th>STT</th><th>Nội dung bàn giao</th><th>Số lượng</th><th>Ghi chú</th></tr></thead>'
        . '<tbody>'
        . '<tr><td>1</td><td>Phiếu xác nhận / hợp đồng du lịch</td><td>01</td><td></td></tr>'
        . '<tr><td>2</td><td>Danh sách hành khách</td><td>01</td><td></td></tr>'
        . '<tr><td>3</td><td>Vé / phiếu tham quan (nếu có)</td><td>…</td><td></td></tr>'
        . '<tr><td>4</td><td>Hướng dẫn viên / số điện thoại hỗ trợ</td><td>…</td><td></td></tr>'
        . '</tbody></table>'
        . '<p>Hai bên xác nhận đã bàn giao đầy đủ, đúng nội dung.</p>'
        . tour_doc_signatures($ctx, 'BÊN NHẬN (KHÁCH / TRƯỞNG ĐOÀN)');
}

// [Dòng 143 - 154]: Hàm tour_doc_tpl_giay_de_nghi định nghĩa mẫu đơn đề nghị tham gia chương trình du lịch do khách hàng gửi.
function tour_doc_tpl_giay_de_nghi(array $ctx): string
{
    $b = $ctx['b'];
    return tour_doc_header_block($ctx)
        . tour_doc_title('Giấy đề nghị tham gia tour')
        . '<p>Kính gửi: ' . tour_doc_e($ctx['org']['org_ten']) . '</p>'
        . '<p>Tôi là: <strong>' . tour_doc_e($b['Cu_Name']) . '</strong>, đề nghị được tham gia tour với thông tin sau:</p>'
        . tour_doc_tour_table($ctx)
        . '<p>Tôi cam kết thông tin trên là đúng sự thật và đồng ý các điều khoản dịch vụ của doanh nghiệp.</p>'
        . '<p class="doc-indent">………………, ngày ' . tour_doc_e($ctx['ngay_in']) . '</p>'
        . '<p class="doc-indent"><strong>NGƯỜI ĐỀ NGHỊ</strong><br><em>(Ký, ghi rõ họ tên)</em></p>';
}

// [Dòng 156 - 172]: Hàm tour_doc_tpl_ban_cam_ket định nghĩa bản cam kết về an toàn giao thông, giấy tờ cá nhân và nội quy chuyến đi lữ hành.
function tour_doc_tpl_ban_cam_ket(array $ctx): string
{
    $b = $ctx['b'];
    return tour_doc_header_block($ctx)
        . tour_doc_title('Bản cam kết trách nhiệm du lịch')
        . '<p>Tôi: <strong>' . tour_doc_e($b['Cu_Name']) . '</strong> (đại diện đoàn / khách tham gia) cam kết:</p>'
        . '<ol class="doc-ol">'
        . '<li>Tuân thủ pháp luật Việt Nam và nội quy an toàn trong suốt hành trình;</li>'
        . '<li>Mang giấy tờ tùy thân hợp lệ; bảo quản tài sản cá nhân;</li>'
        . '<li>Không mang hàng cấm, chất gây cháy nổ theo quy định vận tải;</li>'
        . '<li>Chịu trách nhiệm về hành vi cá nhân; bồi thường thiệt hại do lỗi cố ý gây ra;</li>'
        . '<li>Thông báo kịp thời cho hướng dẫn viên khi có vấn đề sức khỏe hoặc sự cố.</li>'
        . '</ol>'
        . '<p>Tour tham gia: <strong>' . tour_doc_e($b['ten_tour']) . '</strong> — Mã đơn: ' . tour_doc_e($b['ma_don']) . '.</p>'
        . '<p class="doc-indent">………………, ngày ' . tour_doc_e($ctx['ngay_in']) . '</p>'
        . '<p class="doc-indent"><strong>NGƯỜI CAM KẾT</strong><br><em>(Ký, ghi rõ họ tên)</em></p>';
}

// [Dòng 174 - 191]: Hàm tour_doc_tpl_giay_uy_quyen định nghĩa mẫu giấy ủy quyền cho người thứ ba đại diện giao dịch / ký kết.
function tour_doc_tpl_giay_uy_quyen(array $ctx): string
{
    $b = $ctx['b'];
    return tour_doc_header_block($ctx)
        . tour_doc_title('Giấy ủy quyền')
        . '<p>Tôi là: <strong>' . tour_doc_e($b['Cu_Name']) . '</strong>, CMND/CCCD số ………………</p>'
        . '<p>Ủy quyền cho Ông/Bà: ……………………………………………………………</p>'
        . '<p>CMND/CCCD số ……………… Thường trú: ………………………………………</p>'
        . '<p>Thực hiện các công việc sau đây thay mặt tôi:</p>'
        . '<p>☐ Ký hợp đồng / phụ lục tour mã <strong>' . tour_doc_e($b['ma_don']) . '</strong></p>'
        . '<p>☐ Thanh toán, nhận biên nhận, phiếu thu</p>'
        . '<p>☐ Nhận hồ sơ, vé, tài liệu hành trình</p>'
        . '<p>☐ Khác: …………………………………………………………………………………</p>'
        . '<p>Giấy ủy quyền có hiệu lực đến ngày ……/……/……</p>'
        . '<p class="doc-indent">………………, ngày ' . tour_doc_e($ctx['ngay_in']) . '</p>'
        . '<p class="doc-indent"><strong>NGƯỜI ỦY QUYỀN</strong><br><em>(Ký, ghi rõ họ tên)</em></p>'
        . '<p class="doc-indent" style="margin-top:40px"><strong>NGƯỜI ĐƯỢC ỦY QUYỀN</strong><br><em>(Ký, ghi rõ họ tên)</em></p>';
}

// [Dòng 193 - 208]: Hàm tour_doc_tpl_thong_bao_huy định nghĩa mẫu thông báo đơn phương chấm dứt hợp đồng lữ hành do lý do khách quan hoặc yêu cầu từ khách.
function tour_doc_tpl_thong_bao_huy(array $ctx): string
{
    $b = $ctx['b'];
    $o = $ctx['org'];
    return tour_doc_header_block($ctx)
        . tour_doc_title('Thông báo hủy / chấm dứt hợp đồng du lịch')
        . '<p>Kính gửi: Quý khách <strong>' . tour_doc_e($b['Cu_Name']) . '</strong></p>'
        . '<p>Căn cứ hợp đồng / đơn đặt tour mã <strong>' . tour_doc_e($b['ma_don']) . '</strong>, '
        . tour_doc_e($o['org_ten']) . ' thông báo:</p>'
        . tour_doc_tour_table($ctx)
        . '<p><strong>Lý do:</strong> …………………………………………………………………………………</p>'
        . '<p><strong>Xử lý hoàn phí:</strong> Theo chính sách hủy tour đã công bố. '
        . 'Số tiền hoàn (nếu có): …………………… — Thời gian hoàn: trong …… ngày làm việc.</p>'
        . '<p class="doc-indent">Trân trọng./.</p>'
        . '<p class="doc-indent"><strong>' . tour_doc_e($o['org_dai_dien']) . '</strong><br>' . tour_doc_e($o['org_chuc_vu']) . '</p>';
}

// [Dòng 210 - 226]: Hàm tour_doc_tpl_phieu_giao_nhan định nghĩa mẫu phiếu giao nhận bàn giao hành trình khách hàng khởi hành.
function tour_doc_tpl_phieu_giao_nhan(array $ctx): string
{
    $b = $ctx['b'];
    return tour_doc_header_block($ctx)
        . tour_doc_title('Phiếu giao nhận hành trình')
        . '<p>Tour: <strong>' . tour_doc_e($b['ten_tour']) . '</strong> — Ngày khởi hành: '
        . tour_doc_e(!empty($b['ngay_khai_hanh']) ? date('d/m/Y', strtotime($b['ngay_khai_hanh'])) : '—') . '</p>'
        . '<table class="doc-table doc-table-bordered"><thead><tr><th>Nội dung</th><th>Giao</th><th>Nhận</th><th>Ghi chú</th></tr></thead>'
        . '<tbody>'
        . '<tr><td>Hành khách (số lượng đã đăng ký)</td><td></td><td></td><td>' . (int) $b['so_nguoi_lon'] . ' NL + ' . (int) $b['so_tre_em'] . ' TE</td></tr>'
        . '<tr><td>Điểm tập trung / đón</td><td></td><td></td><td>' . tour_doc_e($b['diem_tap_ten'] ?? $b['diem_don_chinh'] ?? '') . '</td></tr>'
        . '<tr><td>Hướng dẫn viên</td><td></td><td></td><td></td></tr>'
        . '<tr><td>Phương tiện</td><td></td><td></td><td>' . tour_doc_e($ctx['tbl_vehicle_label']) . '</td></tr>'
        . '</tbody></table>'
        . '<p>Thời gian giao nhận: …… giờ …… ngày ……/……/……</p>'
        . tour_doc_signatures($ctx, 'BÊN NHẬN (HÀNH KHÁCH)');
}
