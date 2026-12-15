# H2 store (test)

Bản Việt hóa QPOS của Qtec Solution, theo giấy phép MIT được tác giả công bố trong README và composer.json. Docker clone https://github.com/qtecsolution/qpos.git tại e2830f0e0d3fe5ff9a3813f3fa6e6a9354971044, áp dụng lớp Việt hóa rồi build React bằng Vite và cài Laravel từ composer.lock.

Trang chính /login. Tài khoản quản trị thử là admin@h2store.test. Mật khẩu lấy từ ADMIN_PASSWORD trong Render. Tiền mặc định VND cho dữ liệu mẫu mới. MariaDB trong container là dữ liệu thử, có thể mất khi Render thay container. Bộ Functional QA cũ vẫn dùng tests/legacy.Dockerfile để tái lập demo trước.
