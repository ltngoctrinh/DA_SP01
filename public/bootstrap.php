<?php
if (!isset($db)) { http_response_code(404); exit; }
if ($sqlite) $db->exec('PRAGMA foreign_keys=ON');
$key=$sqlite?'INTEGER PRIMARY KEY':'INTEGER AUTO_INCREMENT PRIMARY KEY';
$db->exec("CREATE TABLE IF NOT EXISTS seed_state (id INTEGER PRIMARY KEY)");
if (run('SELECT id FROM seed_state WHERE id=1')->fetch()) return;
foreach ([
    "users(id $key,email VARCHAR(254) NOT NULL UNIQUE,digest VARCHAR(255) NOT NULL,role VARCHAR(20) NOT NULL)",
    "categories(id $key,name VARCHAR(160) NOT NULL UNIQUE)",
    "products(id $key,name VARCHAR(160) NOT NULL,category_id INTEGER NOT NULL,price BIGINT NOT NULL,stock INTEGER NOT NULL, FOREIGN KEY(category_id) REFERENCES categories(id))",
    "orders(id $key,user_id INTEGER NOT NULL,total BIGINT NOT NULL,status VARCHAR(20) NOT NULL, FOREIGN KEY(user_id) REFERENCES users(id))",
    "lines(order_id INTEGER NOT NULL,product_id INTEGER NOT NULL,quantity INTEGER NOT NULL,price BIGINT NOT NULL,PRIMARY KEY(order_id,product_id), FOREIGN KEY(order_id) REFERENCES orders(id), FOREIGN KEY(product_id) REFERENCES products(id))"
] as $table) $db->exec("CREATE TABLE IF NOT EXISTS $table");
$db->beginTransaction();
$insert=$sqlite?'INSERT OR IGNORE':'INSERT IGNORE';
if (run("$insert INTO seed_state(id) VALUES (1)")->rowCount()) {
    foreach (['Phụ kiện','Màn hình','Phần mềm'] as $i=>$name) run('INSERT INTO categories(id,name) VALUES (?,?)',[$i+1,$name]);
    foreach ([['Bàn phím cơ',1,650000,12],['Màn hình 24 inch',2,2590000,5],['Phần mềm kế toán',3,1490000,0]] as $i=>$row) run('INSERT INTO products(id,name,category_id,price,stock) VALUES (?,?,?,?,?)',[$i+1,...$row]);
    foreach (['admin','staff'] as $role) {
        $pass=getenv(strtoupper($role).'_PASSWORD');
        if ($pass) run('INSERT INTO users(email,digest,role) VALUES (?,?,?)',[$role.'@demo.test',password_hash($pass,PASSWORD_DEFAULT),$role]);
    }
}
$db->commit();
