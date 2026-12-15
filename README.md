# Cửa hàng thiết bị CNTT và phần mềm

Demo học thuật của Đỗ Văn Dũng. PHP/PDO, SQLite hoặc MySQL, API JSON và giao diện trình duyệt.

## Docker
Đặt ADMIN_PASSWORD và STAFF_PASSWORD trong môi trường trước khi chạy `docker compose up --build -d`. Mở http://localhost:8080. Tài khoản admin@demo.test và staff@demo.test được tạo khi khởi tạo cơ sở dữ liệu lần đầu. Khách hàng tự đăng ký.

## Hai phiên bản
APP_VERSION=1.0 chấp nhận giá sản phẩm bằng 0; tiêu chí chấp nhận là giá tối thiểu 1 đồng. APP_VERSION=1.1 áp dụng giới hạn đúng. Các chức năng và tiêu chí kiểm thử còn lại dùng chung. Chỉ đưa v1.1 lên môi trường chia sẻ. Tách DB giữa các lần thử. MySQL dùng DB_DSN, DB_USER và DB_PASSWORD trỏ vào một database mới. SQLite là cấu hình mặc định.

## Kiểm thử
tests/api.mjs thực hiện 60 ca HTTP. tests/browser.mjs thực hiện 8 ca Chromium. Hai suite dùng dữ liệu độc lập. Xem log và artifact tại tab Actions. Số ca API thất bại được lưu nguyên trạng ngay cả khi CI xác nhận đúng lỗi dự kiến của v1.0. Thống kê theo từng ca trong api.json và từng bài trình duyệt; không cộng bài Playwright bao ngoài 60 ca vào số ca trình duyệt.

## Hosting
[Triển khai bản demo trên Render Free](https://dashboard.render.com/blueprint/new?repo=https://github.com/ltngoctrinh/DA_SP01). Chọn blueprint, kiểm tra gói Free và triển khai. SQLite trên gói free là dữ liệu tạm. Lưu bằng chứng từ CI. Lấy mật khẩu quản lý từ phần Environment của dịch vụ. Chỉ dùng dữ liệu mô phỏng.
