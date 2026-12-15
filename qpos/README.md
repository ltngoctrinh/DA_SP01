# Cửa hàng H2 (dùng thử)

Bản Việt hóa QPOS của Qtec Solution, theo giấy phép MIT được tác giả công bố trong README và composer.json. Docker lấy [mã nguồn QPOS](https://github.com/qtecsolution/qpos/tree/e2830f0e0d3fe5ff9a3813f3fa6e6a9354971044), áp dụng bản dịch trong `qpos/vi.json` và `qpos/lang/vi`, rồi đóng gói React bằng Vite và cài Laravel từ `composer.lock`.

Mở trang `/login` và đăng nhập bằng tài khoản quản trị dùng thử `admin@h2store.test`. Đặt mật khẩu qua biến môi trường `ADMIN_PASSWORD`. Dữ liệu mẫu mới dùng đồng Việt Nam (VND). Dữ liệu MariaDB trong vùng chứa trên Render có thể mất khi vùng chứa được thay thế. Bộ kiểm thử chức năng của cửa hàng cũ dùng `tests/legacy.Dockerfile`.
