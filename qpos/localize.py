"""Việt hóa bản QPOS đã ghim phiên bản trước khi đóng gói ứng dụng."""
import json
import re
from pathlib import Path

words = json.loads(Path(__file__).with_name("vi.json").read_text(encoding="utf-8"))
labels = {k.casefold(): v for k, v in words.items()}

def translate(value):
    match = re.fullmatch(r"(\s*(?:&nbsp;\s*)*)(.*?)(\s*:?\s*)", value, re.DOTALL)
    prefix, text, suffix = match.groups()
    key = " ".join(text.split()).casefold()
    return prefix + labels.get(key, text) + suffix

def write(path, source):
    path.write_text(source, encoding="utf-8", newline="\n")


def translate_literals(source, context):
    pattern = rf"""({context})(["'\x60])((?:(?!\2)[^\r\n])+)\2"""

    def substitute(match):
        prefix, quote, text = match.groups()
        localized = translate(text)
        if localized == text:
            return match[0]
        localized = localized.replace(quote, "\\" + quote)
        return prefix + quote + localized + quote

    return re.sub(pattern, substitute, source)


html_text = r"(?<=>)([^<>{}]+)(?=<)"
php_html_text = r"""(</?[a-z][\w-]*(?:\s+(?:"[^"]*"|'[^']*'|[^"'<>])*)?\s*/?>)([^<>{}]+)(?=</?[a-z])"""
blade_text = r"(?<=>)[^<>{}]+(?=\{\{)|(?<=\}\})[^<>{}]+(?=<)"
attribute = r"\b(?:placeholder(?:Text)?|aria-label|alt|title)\s*=\s*"
js_label = r"\b(?:title|text|label|confirmButtonText|denyButtonText|cancelButtonText)\s*:\s*"
blade_title = r"@section\('title',\s*(?:\$role->name\s*\.\s*)?"
flash = r"with\(\s*'(?:success|error|warning)'\s*,\s*"
php_message = r"""['"](?:message|error|\w+\.\w+)['"]\s*=>\s*"""
js_message = r"toast\.(?:error|success)\(\s*|fallback\s*=\s*|\|\|\s*"
datatable_language = {
    "emptyTable": "Chưa có dữ liệu",
    "info": "Hiển thị _START_–_END_ trên _TOTAL_ mục",
    "infoEmpty": "Không có mục nào",
    "infoFiltered": "(lọc từ _MAX_ mục)",
    "lengthMenu": "Hiển thị _MENU_ mục",
    "loadingRecords": "Đang tải…",
    "processing": "Đang xử lý…",
    "search": "Tìm kiếm:",
    "zeroRecords": "Không tìm thấy kết quả phù hợp",
    "paginate": {"first": "Đầu", "last": "Cuối", "next": "Sau", "previous": "Trước"},
    "aria": {
        "sortAscending": ": sắp xếp tăng dần",
        "sortDescending": ": sắp xếp giảm dần",
    },
}
date_range_language = {
    "format": "DD/MM/YYYY",
    "separator": " – ",
    "applyLabel": "Áp dụng",
    "cancelLabel": "Hủy",
    "fromLabel": "Từ",
    "toLabel": "Đến",
    "customRangeLabel": "Khoảng ngày tùy chọn",
    "weekLabel": "Tuần",
    "daysOfWeek": ["CN", "T2", "T3", "T4", "T5", "T6", "T7"],
    "monthNames": [f"Tháng {month}" for month in range(1, 13)],
    "firstDay": 1,
}


def patch(path, old, new):
    p = Path(path)
    source = p.read_text(encoding="utf-8")
    if old not in source:
        raise ValueError(f"Upstream marker missing: {path}")
    write(p, source.replace(old, new))

for p in Path("resources/views").rglob("*.blade.php"):
    s = p.read_text(encoding="utf-8")
    s = re.sub(html_text, lambda m: translate(m[0]), s)
    s = re.sub(blade_text, lambda m: translate(m[0]), s)
    s = translate_literals(s, "|".join((attribute, js_label, blade_title, r"confirm\(")))
    s = s.replace('lang="en"', 'lang="vi"').replace('Login |', 'Đăng nhập |')
    s = re.sub(
        r"(@if\s*\(\$order->status\)\s*)Paid(\s*@else\s*)Due(\s*@endif)",
        r"\g<1>Đã thanh toán\g<2>Còn nợ\g<3>", s,
    )
    if ".DataTable({" in s:
        language = json.dumps(datatable_language, ensure_ascii=False)
        s = s.replace(".DataTable({", f".DataTable({{\n        language: {language},")
        s = s.replace('[10, 25, 50, 100, "All"]', '[10, 25, 50, 100, "Tất cả"]')
    if ".daterangepicker(" in s:
        locale = json.dumps(date_range_language, ensure_ascii=False)
        s = s.replace(".daterangepicker()", f".daterangepicker({{locale: {locale}}})")
        s = s.replace(".daterangepicker({\n", f".daterangepicker({{\n        locale: {locale},\n")
        for label in ("Today", "Yesterday", "Last 7 Days", "Last 30 Days", "This Month", "Last Month"):
            s = s.replace(f"'{label}':", f"'{translate(label)}':")
        s = s.replace(".format('MMMM D, YYYY')", ".format('DD/MM/YYYY')")
    s = s.replace("->format('M-d Y, h:i A')", "->format('d/m/Y H:i')")
    write(p, s)

patch("resources/views/backend/orders/collection/index.blade.php",
      "{{$transaction->paid_by}}", "{{ $transaction->paid_by === 'cash' ? 'Tiền mặt' : $transaction->paid_by }}")

for p in Path("resources/js").rglob("*.jsx"):
    s = p.read_text(encoding="utf-8")
    s = re.sub(html_text, lambda m: translate(m[0]), s)
    s = translate_literals(s, "|".join((attribute, js_label, js_message)))
    write(p, s)

pos = "resources/js/components/Pos.jsx"
patch(pos, 'err?.message || fallback', 'fallback')
for text in ('Change to return: ${change}', 'Due: ${due}'):
    patch(pos, '`' + text + '`', '`' + translate(text) + '`')
customer_select = "resources/js/components/CutomerSelect.jsx"
patch(customer_select, '<CreatableSelect', """<CreatableSelect
            noOptionsMessage={() => "Không tìm thấy khách hàng"}
            formatCreateLabel={(name) => "Thêm khách hàng: " + name}""")
patch("resources/js/components/Purchase/Suppliers.jsx", "<Select", """<Select
                noOptionsMessage={() => "Không tìm thấy nhà cung cấp"}""")
purchase = "resources/js/components/Purchase/Purchase.jsx"
patch(purchase, 'import DatePicker from "react-datepicker";',
      'import DatePicker from "react-datepicker";\nimport { vi } from "date-fns/locale";')
patch(purchase, "<DatePicker", '<DatePicker locale={vi} todayButton="Hôm nay"')
login = Path("resources/views/frontend/authentication/login.blade.php")
write(login, re.sub(
    r'(?m)^[ \t]*<p><b>[^<]*</b>\s*(?:demo@qtecsolution\.net|87654321)</p>[ \t]*\n',
    '', login.read_text(encoding="utf-8"),
))
for name in ("login-otp", "password-reset"):
    patch(f"resources/views/mail/{name}.blade.php", "<html>", '<html lang="vi">')
patch("database/seeders/StartUpSeeder.php","bcrypt(87654321)","bcrypt(env('ADMIN_PASSWORD'))")
patch("database/seeders/StartUpSeeder.php","demo@qtecsolution.net","admin@h2store.test")
for old, new in [("Mr Admin","Quản trị viên"),("Walking Customer","Khách lẻ"),("Own Supplier","Nhà cung cấp nội bộ")]:
    patch("database/seeders/StartUpSeeder.php",old,new)
currency = "database/seeders/CurrencySeeder.php"
patch(currency,"'৳','active'=>true","'৳'")
patch(currency,"'Vietnamese Dong', 'code' => 'VND', 'symbol' => '₫'","'Đồng Việt Nam', 'code' => 'VND', 'symbol' => '₫', 'active'=>true")
config = Path("config/system.php")
s = config.read_text(encoding="utf-8")
for key, value in {"site_name":"Cửa hàng H2 (dùng thử)","app_name":"Cửa hàng H2 (dùng thử)","meta_title":"Cửa hàng H2 (dùng thử)","meta_description":"Quản lý bán hàng và kho","meta_keywords":"bán hàng, kho hàng","site_logo":"h2-logo.svg","favicon_icon":"h2-logo.svg","favicon_icon_apple":"h2-logo.svg","note_to_customer_invoice":"Cảm ơn quý khách đã mua hàng tại Cửa hàng H2 (dùng thử).","contact_address":"","contact_phone":"","contact_email":"","contact_mobile":"","contact_fax":"","working_hour":""}.items():
    s = re.sub(r"('"+key+r"'\s*=>\s*)'[^']*'", lambda m: m[1]+"'"+value+"'", s)
write(config, s.replace("'http://localhost/QPOS/public'", "env('APP_URL')"))
patch("app/Providers/AppServiceProvider.php", "Paginator::useBootstrap();", """Paginator::useBootstrap();
        app()->setLocale('vi');
        if (str_starts_with(config('app.url'), 'https://')) {
            \\Illuminate\\Support\\Facades\\URL::forceScheme('https');
        }""")
for p in Path("app").rglob("*.php"):
    s = p.read_text(encoding="utf-8")
    s = translate_literals(s, "|".join((flash, php_message)))
    # Các bộ điều khiển trả về cả nhãn HTML cho bảng tải qua Ajax.
    s = re.sub(php_html_text, lambda m: m[1] + translate(m[2]), s)
    for old, new in {
        "'Permission with id ' . $id . ' note found'": "'Không tìm thấy quyền có mã ' . $id",
        "'Role with id ' . $id . ' note found'": "'Không tìm thấy vai trò có mã ' . $id",
        "$role->name . ' permissions has been updated'": "'Đã cập nhật quyền của vai trò ' . $role->name",
    }.items():
        s = s.replace(old, new)
    write(p, s)

patch("app/Mail/PasswordReset.php", "subject: 'Password Reset'", "subject: 'Đặt lại mật khẩu'")
patch("app/Rules/ValidImageType.php", "The :attribute must be a valid image (JPEG, PNG, GIF, BMP, or WebP).",
      "Trường :attribute phải là ảnh JPEG, PNG, GIF, BMP hoặc WebP hợp lệ.")
patch("app/Http/Controllers/Backend/Product/PurchaseController.php", "->format('d M, Y')", "->format('d/m/Y')")
patch("app/Http/Controllers/Backend/DashboardController.php",
      "'from '. $startDate . ' to ' . $endDate",
      "'Từ ' . Carbon::parse($startDate)->format('d/m/Y') . ' đến ' . Carbon::parse($endDate)->format('d/m/Y')")

# Giữ điểm kiểm tra sức khỏe cũ cho dịch vụ trên Render.
with Path("routes/web.php").open("a", encoding="utf-8") as routes:
    routes.write("\nRoute::get('/api.php', function () { \\Illuminate\\Support\\Facades\\DB::select('SELECT 1'); return response()->json(['status'=>'ok']); });\n")
