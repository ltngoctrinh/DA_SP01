<?php
declare(strict_types=1);
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Strict','use_strict_mode'=>true]);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function respond($data, int $code=200): never {
    http_response_code($code);
    echo json_encode($data,JSON_UNESCAPED_UNICODE);
    exit;
}
function reject(int $code,string $reason): never { throw new DomainException($reason,$code); }
function run(string $sql,array $args=[]): PDOStatement {
    global $db;
    $s=$db->prepare($sql);
    $s->execute($args);
    return $s;
}
function allowed(array $roles): void {
    if (!isset($_SESSION['uid'])) reject(401,'Vui lòng đăng nhập.');
    if (!in_array($_SESSION['role'],$roles,true)) reject(403,'Tài khoản thiếu quyền thực hiện.');
}
function integer($value,int $min): int {
    if (!is_int($value) || $value<$min || $value>1000000000) reject(422,'Giá trị số ngoài phạm vi.');
    return $value;
}
function nameField($value): string {
    if (!is_string($value) || trim($value)==='' || strlen(trim($value))>160) reject(422,'Tên không hợp lệ.');
    return trim($value);
}
function product(int $id): array {
    $row=run('SELECT * FROM products WHERE id=?',[$id])->fetch();
    if (!$row) reject(404,'Không tìm thấy sản phẩm.');
    return $row;
}
function cart(): array {
    $lines=[];
    foreach ($_SESSION['cart']??[] as $id=>$quantity) {
        $lines[]=product($id)+['quantity'=>$quantity];
    }
    return $lines;
}
$dsn=getenv('DB_DSN') ?: 'sqlite:/var/lib/h2/store.sqlite';
$baseline=getenv('APP_VERSION')==='1.0';
try {
    $db=new PDO($dsn,getenv('DB_USER')?:null,getenv('DB_PASSWORD')?:null,[
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC
    ]);
    $sqlite=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite';
    if ($sqlite) $db->exec('PRAGMA busy_timeout=8000');
    require __DIR__.'/bootstrap.php';
    $_SESSION['token']??=bin2hex(random_bytes(24));
    $route=$_GET['r']??'session';
    $read=in_array($route,['session','products','categories','cart','orders'],true);
    if ($_SERVER['REQUEST_METHOD']!==($read?'GET':'POST')) reject(405,'Sai phương thức.');
    if (!$read) {
        if (!hash_equals($_SESSION['token'],$_SERVER['HTTP_X_CSRF_TOKEN']??'')) reject(403,'Phiên thao tác không hợp lệ.');
        $in=json_decode(file_get_contents('php://input'),true);
        if (!is_array($in)) reject(400,'Cần dữ liệu JSON.');
    }
    $roles=['customer','staff','admin'];
    switch ($route) {
    case 'session': respond(['csrf'=>$_SESSION['token'],'role'=>$_SESSION['role']??null,'version'=>$baseline?'1.0':'1.1']);
    case 'register': case 'login':
        $email=strtolower(trim(is_string($in['email']??null)?$in['email']:''));
        $password=$in['password']??null;
        if (!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>254 || !is_string($password) || strlen($password)<8 || strlen($password)>72) reject(422,'Kiểm tra email và mật khẩu (8–72 byte).');
        if ($route==='register') {
            run("INSERT INTO users(email,digest,role) VALUES (?,?,'customer')",[$email,password_hash($password,PASSWORD_DEFAULT)]);
            respond(['email'=>$email],201);
        }
        $u=run('SELECT * FROM users WHERE email=?',[$email])->fetch();
        if (!$u || !password_verify($password,$u['digest'])) reject(401,'Email hoặc mật khẩu chưa đúng.');
        session_regenerate_id(true);
        $_SESSION['uid']=(int)$u['id'];
        $_SESSION['role']=$u['role'];
        $_SESSION['cart']=[];
        respond(['role'=>$u['role']]);
    case 'logout':
        $_SESSION=[];
        session_regenerate_id(true);
        respond(['ok'=>true]);
    case 'categories': respond(run('SELECT * FROM categories ORDER BY id')->fetchAll());
    case 'products':
        $q=$_GET['q']??''; $cat=$_GET['category']??'';
        if (!is_string($q)||!is_string($cat)) reject(422,'Bộ lọc không hợp lệ.');
        respond(run("SELECT p.*,c.name AS category FROM products p JOIN categories c ON c.id=p.category_id WHERE instr(lower(p.name),lower(?))>0 AND (?='' OR c.name=?) ORDER BY p.id",[$q,$cat,$cat])->fetchAll());
    case 'category.save':
        allowed(['admin']);
        $name=nameField($in['name']??null);
        if (isset($in['id'])) {
            $id=integer($in['id'],1);
            if (!run('SELECT id FROM categories WHERE id=?',[$id])->fetch()) reject(404,'Không tìm thấy danh mục.');
            run('UPDATE categories SET name=? WHERE id=?',[$name,$id]); respond(['id'=>$id]);
        }
        run('INSERT INTO categories(name) VALUES (?)',[$name]); respond(['id'=>(int)$db->lastInsertId()],201);
    case 'category.delete':
        allowed(['admin']);
        if (!run('DELETE FROM categories WHERE id=?',[integer($in['id']??null,1)])->rowCount()) reject(404,'Không tìm thấy danh mục.');
        respond(null,204);
    case 'product.save':
        allowed(['staff','admin']);
        $values=[nameField($in['name']??null),integer($in['category_id']??null,1),integer($in['price']??null,$baseline?0:1),integer($in['stock']??null,0)];
        if (isset($in['id'])) {
            $id=integer($in['id'],1); product($id);
            run('UPDATE products SET name=?,category_id=?,price=?,stock=? WHERE id=?',[...$values,$id]); respond(['id'=>$id]);
        }
        run('INSERT INTO products(name,category_id,price,stock) VALUES (?,?,?,?)',$values);
        respond(['id'=>(int)$db->lastInsertId()],201);
    case 'product.delete':
        allowed(['admin']);
        $id=integer($in['id']??null,1); product($id);
        run('DELETE FROM products WHERE id=?',[$id]); respond(null,204);
    case 'cart': allowed($roles); respond(cart());
    case 'cart.set':
        allowed($roles);
        $id=integer($in['id']??null,1); $qty=integer($in['quantity']??null,0);
        if ($qty>product($id)['stock']) reject(409,'Số lượng vượt tồn kho.');
        if ($qty===0) unset($_SESSION['cart'][$id]); else $_SESSION['cart'][$id]=$qty;
        respond(cart());
    case 'checkout':
        allowed($roles);
        if (empty($_SESSION['cart'])) reject(422,'Giỏ hàng trống.');
        $db->beginTransaction();
        run("INSERT INTO orders(user_id,total,status) VALUES (?,0,'new')",[$_SESSION['uid']]);
        $id=(int)$db->lastInsertId(); $total=0;
        foreach (cart() as $line) {
            $qty=$line['quantity'];
            if (!run('UPDATE products SET stock=stock-? WHERE id=? AND stock>=?',[$qty,$line['id'],$qty])->rowCount()) reject(409,'Tồn kho đã thay đổi.');
            run('INSERT INTO lines(order_id,product_id,quantity,price) VALUES (?,?,?,?)',[$id,$line['id'],$qty,$line['price']]);
            $total+=$qty*$line['price'];
        }
        run('UPDATE orders SET total=? WHERE id=?',[$total,$id]);
        $db->commit(); $_SESSION['cart']=[];
        respond(['id'=>$id,'total'=>$total],201);
    case 'orders':
        allowed($roles);
        respond(($_SESSION['role']==='customer'?run('SELECT * FROM orders WHERE user_id=? ORDER BY id DESC',[$_SESSION['uid']]):run('SELECT * FROM orders ORDER BY id DESC'))->fetchAll());
    case 'order.status':
        allowed(['staff','admin']);
        $id=integer($in['id']??null,1);
        $to=$in['status']??'';
        $from=match($to){'confirmed','cancelled'=>'new','complete'=>'confirmed',default=>null};
        if (!$from) reject(422,'Trạng thái không hợp lệ.');
        $db->beginTransaction();
        if (!run('UPDATE orders SET status=? WHERE id=? AND status=?',[$to,$id,$from])->rowCount()) reject(409,'Không thể chuyển trạng thái.');
        if ($to==='cancelled') foreach(run('SELECT * FROM lines WHERE order_id=?',[$id]) as $l) run('UPDATE products SET stock=stock+? WHERE id=?',[$l['quantity'],$l['product_id']]);
        $db->commit(); respond(['status'=>$to]);
    default: reject(404,'Không tìm thấy API.');
    }
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    if ($e instanceof DomainException) respond(['error'=>$e->getMessage()],$e->getCode());
    if ($e instanceof PDOException && $e->getCode()==='23000') respond(['error'=>'Dữ liệu trùng hoặc đang được sử dụng.'],409);
    error_log($e->getMessage()); respond(['error'=>'Lỗi máy chủ.'],500);
}
