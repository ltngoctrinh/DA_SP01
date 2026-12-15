"""Apply the H2 storefront overlay to the pinned upstream checkout before Vite builds."""
import json
import re
from pathlib import Path

words = json.loads(Path(__file__).with_name("vi.json").read_text())
labels = {k.casefold(): v for k, v in words.items()}

def translate(value):
    key = " ".join(value.strip().split())
    ending = ":" if key.endswith(":") else ""
    result = labels.get(key.rstrip(":").casefold())
    if not result:
        return value
    return value.replace(value.strip(), result + ending)

def patch(path, old, new):
    p = Path(path)
    source = p.read_text()
    if old not in source:
        raise ValueError(f"Upstream marker missing: {path}")
    p.write_text(source.replace(old, new))

for p in [*Path("resources/views").rglob("*.blade.php"), *Path("resources/js").rglob("*.jsx")]:
    s = p.read_text()
    s = re.sub(r'(?<=>)([^<>{}]+)(?=<)', lambda m: translate(m[0]), s)
    s = re.sub(r'(placeholder|aria-label|alt|title)="([^"{}]*)"', lambda m: m[1]+'="'+translate(m[2])+'"', s)
    s = s.replace('lang="en"', 'lang="vi"').replace('Login |', 'Đăng nhập |')
    p.write_text(s)

login = Path("resources/views/frontend/authentication/login.blade.php")
login.write_text(re.sub(r'<p><b>[^<]*</b>\s*(?:demo@qtecsolution\.net|87654321)</p>', '', login.read_text()))
patch("database/seeders/StartUpSeeder.php","bcrypt(87654321)","bcrypt(env('ADMIN_PASSWORD'))")
patch("database/seeders/StartUpSeeder.php","demo@qtecsolution.net","admin@h2store.test")
for old, new in [("Mr Admin","Quản trị viên"),("Walking Customer","Khách lẻ"),("Own Supplier","Nhà cung cấp nội bộ")]:
    patch("database/seeders/StartUpSeeder.php",old,new)
currency = "database/seeders/CurrencySeeder.php"
patch(currency,"'৳','active'=>true","'৳'")
patch(currency,"'Vietnamese Dong', 'code' => 'VND', 'symbol' => '₫'","'Đồng Việt Nam', 'code' => 'VND', 'symbol' => '₫', 'active'=>true")
config = Path("config/system.php")
s = config.read_text()
for key, value in {"site_name":"H2 store (test)","app_name":"H2 store (test)","meta_title":"H2 store (test)","meta_description":"Quản lý bán hàng và kho","meta_keywords":"bán hàng, kho hàng","site_logo":"h2-logo.svg","favicon_icon":"h2-logo.svg","favicon_icon_apple":"h2-logo.svg","note_to_customer_invoice":"Cảm ơn quý khách đã mua hàng tại H2 store (test).","contact_address":"","contact_phone":"","contact_email":"","contact_mobile":"","contact_fax":"","working_hour":""}.items():
    s = re.sub(r"('"+key+r"'\s*=>\s*)'[^']*'", lambda m: m[1]+"'"+value+"'", s)
config.write_text(s.replace("'http://localhost/QPOS/public'", "env('APP_URL')"))
patch("app/Providers/AppServiceProvider.php", "Paginator::useBootstrap();", """Paginator::useBootstrap();
        app()->setLocale('vi');
        if (str_starts_with(config('app.url'), 'https://')) {
            \\Illuminate\\Support\\Facades\\URL::forceScheme('https');
        }""")
for p in Path("app/Http/Controllers").rglob("*.php"):
    s = p.read_text()
    for key in ("success","error","warning"):
        s = re.sub(r"(with\('"+key+r"',\s*')([^']+)('\))",lambda m:m[1]+translate(m[2])+m[3],s)
    p.write_text(s)

# The existing Render service may still probe the original health-check path.
with Path("routes/web.php").open("a") as routes:
    routes.write("\nRoute::get('/api.php', function () { \\Illuminate\\Support\\Facades\\DB::select('SELECT 1'); return response()->json(['status'=>'ok']); });\n")
