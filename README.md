# Apex Motors

Showroom siêu xe và siêu mô tô mô phỏng trên WordPress và WooCommerce. Khách có thể so sánh xe, xem giá, tính tiền cọc và đăng ký lịch tư vấn VIP.

[Website Apex Motors](https://vmthien11208.id.vn/)

## Thành phần

Mã tùy biến nằm trong `apex-motors-wp/wp-content/`.

| Thư mục | Chức năng |
| --- | --- |
| `themes/apex-motors` | Giao diện showroom, trang sản phẩm, giỏ hàng, so sánh xe và tư vấn VIP |
| `plugins/apex-motors-core` | Danh mục xe, đặt cọc, danh sách yêu thích và lịch tư vấn |
| `plugins/apex-demo-transfer` | Phương thức chuyển khoản mô phỏng cho giỏ đặt cọc |
| `plugins/apex-journal-images` | Chèn ảnh minh họa vào các bài Kiến thức xe dựa trên bài viết và ảnh tương ứng trong thư viện |

## Cài trên WordPress

1. Chuẩn bị WordPress và WooCommerce với PHP 8.2 trở lên.
2. Chép theme và các plugin từ kho này vào thư mục tương ứng trong `wp-content`. Bật WooCommerce, Apex Motors Core rồi kích hoạt theme Apex Motors.
3. Mở **Apex Motors → Settings** để nhập danh mục mẫu. Cấu hình trang cửa hàng, giỏ hàng và checkout trong WooCommerce. Theme sử dụng shortcode `[woocommerce_cart]` và `[woocommerce_checkout]`.
4. Để thử cổng mô phỏng, bật Check payments trong WooCommerce rồi bật Apex Demo Transfer. Thêm một xe có tiền cọc vào giỏ và mở checkout.
5. Apex Journal Images sử dụng ánh xạ bài viết và ID ảnh của website demo. Khi cài trên website mới, cập nhật ánh xạ theo thư viện của website đó.

Cơ sở dữ liệu, thư viện uploads, cấu hình máy chủ và các bản sao lưu được quản lý riêng. Khôi phục bản đang vận hành cần cả mã đúng phiên bản và bản sao dữ liệu tương ứng.

## Giấy phép

Theme và plugin tùy biến có khai báo giấy phép trong tệp chính. Xem thêm [văn bản GPL](license.txt). Quyền sử dụng ảnh từ các nguồn bên ngoài cần đối chiếu theo từng ảnh.
