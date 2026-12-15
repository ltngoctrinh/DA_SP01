# Cửa hàng thử nghiệm AbanteCart 1.4.4

Nguồn https://github.com/abantecart/abantecart-src , commit 051a50f373fad8c8955800f881e08f2f7620600e, OSL-3.0. Bản build clone upstream, giữ các thông báo tác giả và nạp thêm h2.css cho hai template cửa hàng. PHP 8.3 và MariaDB. Dữ liệu mẫu do upstream cung cấp. Hai bản 1.0 và 1.1 của đồ án cũ có API riêng và không phải là phiên bản của AbanteCart.

## Chạy
Từ nhánh qa/abantecart: `docker build -t h2-shop qa-shop`. Đặt ADMIN_PASSWORD trong môi trường, chạy `docker run --name h2-shop -e ADMIN_PASSWORD -p 127.0.0.1:8081:80 h2-shop`. Mở http://localhost:8081 và http://localhost:8081/?s=quantri (admin). Dữ liệu nằm trong container; xóa container hoặc triển khai lại có thể mất dữ liệu. Gói Render Free là môi trường thử dùng dữ liệu mẫu.

## Render
Tạo Blueprint riêng với branch qa/abantecart và Blueprint Path qa-shop/render.yaml. Sử dụng URL Render cung cấp sau khi Live. Quyền quản trị và mật khẩu thuộc về chủ dịch vụ.

## Phạm vi kiểm thử
|Nhóm|Kịch bản hoặc điều kiện cần chuẩn bị|
|---|---|
|1. UI|So sánh trang chủ, tìm kiếm, sản phẩm, giỏ, đăng nhập và trang quản trị ở 375/768/1440 px. Kiểm tra focus, lỗi, danh sách rỗng và chuỗi dài.|
|2. Chức năng|Đăng ký, đăng nhập, phân quyền, sản phẩm, khách hàng, đặt hàng; lập danh mục chức năng thực tế trước khi ghi ca cho nhà cung cấp, kiểm kê, Excel và hoàn tiền.|
|3. Dữ liệu|Giá, số lượng, mã hàng, email, Unicode và dữ liệu trùng; ghi kết quả trước/sau.|
|4. DB|Chụp schema, xác minh ràng buộc thực tế, đối chiếu đơn với dòng hàng, thử backup/restore vào DB thử riêng.|
|5. Bảo mật|Rà soát cấu hình session, HTTPS, quyền tài khoản thử, bảo vệ dữ liệu, nhật ký; dùng tài khoản và dữ liệu do nhóm quản lý.|
|6. Hiệu năng|Đo trang chủ, danh mục và giỏ; ghi p50/p95, lỗi và tài nguyên. Chạy tải ở môi trường riêng có ngân sách tài nguyên.|
|7. Tương thích|Chromium, Firefox, WebKit; ghi rõ những thiết bị thật đã dùng.|
|8. Usability|Người dùng thử tìm sản phẩm và đặt hàng, ghi số bước, thông báo khó hiểu.|
|9. Nghiệp vụ|Đối chiếu tổng, thuế, giảm giá, giao hàng, sửa/hủy đơn và biến động tồn.|
|10. API|Bật Storefront API trên bản thử, chuẩn bị thông tin khách hàng thử và kiểm tra tài liệu của đúng phiên bản.|
|11. Phục hồi|Khởi động lại container với DB thử, đối chiếu đơn trước/sau; kiểm tra bản sao khôi phục.|
|12. Tích hợp|Dùng email thử, cổng thanh toán sandbox và phương thức vận chuyển giả lập nếu module hỗ trợ.|
|13. Báo cáo|Lập đơn mẫu có số tiền xác định trước và đối chiếu báo cáo theo ngày/trạng thái.|
|14. Tệp|Ảnh sản phẩm, định dạng/dung lượng hợp lệ và ngoài giới hạn, kết quả nhập/xuất.|
|15. Log|Đối chiếu lịch sử đơn, lỗi và thời gian; kiểm tra nhật ký không chứa mật khẩu.|
|16. Triển khai|Workflow build Docker, khởi động dịch vụ, truy cập trang chủ, kiểm tra CSS, form đăng nhập và dữ liệu mẫu.|
|17. Bảo trì|Ghi phiên bản nguồn, kiểm tra build lại và thay theme độc lập với mã lõi.|
|18. Tiếp cận|Tab/Shift+Tab, nhãn nhập, focus, alt, heading, tương phản và zoom 200%.|
|19. Khác|SEO, favicon, cookie, múi giờ, tiếng Việt, tiền tệ; xác minh ngôn ngữ đã cài.|
|20. UAT|Dùng cùng dữ liệu đầu vào; lưu mã ca, kỳ vọng, thực tế, ảnh/log và phiên bản. Người dùng nghiệp vụ xác nhận kết quả.|
