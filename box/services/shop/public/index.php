<?php
// front controller and router for the php built-in server

declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';

// static files, everything else goes through the routes below
if ($path === '/style.css' || str_starts_with($path, '/uploads/')) {
    return false;
}

require __DIR__ . '/../lib.php';

start_session();

$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'POST') {
    csrf_check();
}

switch ("$method $path") {
    case 'GET /':
        $search = input($_GET, 'q');
        $products = query(
            'SELECT * FROM products WHERE name LIKE ? OR description LIKE ? ORDER BY id',
            ["%$search%", "%$search%"]
        )->fetchAll();
        render('home', ['title' => 'Shop', 'products' => $products, 'search' => $search]);
        break;

    case 'GET /product':
        $product = query('SELECT * FROM products WHERE id = ?', [(int) input($_GET, 'id')])->fetch();
        if (!$product) {
            not_found();
        }
        render('product', ['title' => $product['name'], 'product' => $product]);
        break;

    case 'GET /register':
        render('auth', ['title' => 'Register', 'mode' => 'register']);
        break;

    case 'POST /register':
        $username = strtolower(input($_POST, 'username'));
        $password = input($_POST, 'password');
        if (!preg_match('/^[a-z0-9_]{3,64}$/D', $username)) {
            flash('Username must be 3-64 characters: a-z, 0-9 or _.');
            redirect('/register');
        }
        if (strlen($password) < 1 || strlen($password) > 72) {
            flash('Password must be 1-72 characters.');
            redirect('/register');
        }
        $stmt = query(
            'INSERT OR IGNORE INTO users (username, password) VALUES (?, ?)',
            [$username, $password]
        );
        if ($stmt->rowCount() === 0) {
            flash('That username is taken.');
            redirect('/register');
        }
        log_in((int) db()->lastInsertId());
        flash("Welcome, $username!");
        redirect('/');

    case 'GET /login':
        render('auth', ['title' => 'Log in', 'mode' => 'login']);
        break;

    case 'POST /login':
        // VULNERABLE: username and password go straight into the SQL string.
        // intended bypass ->  username: admin   password: ' OR '1'='1' --;
        $username = strtolower(input($_POST, 'username'));
        $password = input($_POST, 'password');
        $row = db()->query(
            "SELECT id FROM users WHERE username = '$username' AND password = '$password'"
        )->fetch();
        if (!$row) {
            flash('Wrong username or password.');
            redirect('/login');
        }
        log_in((int) $row['id']);
        redirect('/');

    case 'POST /logout':
        $_SESSION = [];
        session_regenerate_id(true);
        redirect('/login');

    case 'GET /cart':
        $user = require_user();
        $items = cart_items($user['id']);
        render('cart', ['title' => 'Your cart', 'items' => $items, 'total' => cart_total($items)]);
        break;

    case 'POST /cart/add':
        $user = require_user();
        $added = cart_add($user['id'], (int) input($_POST, 'product_id'), (int) input($_POST, 'qty'));
        flash($added ? 'Added to cart.' : 'That product does not exist.');
        redirect('/cart');

    case 'POST /cart/update':
        $user = require_user();
        cart_set($user['id'], (int) input($_POST, 'product_id'), (int) input($_POST, 'qty'));
        redirect('/cart');

    case 'POST /checkout':
        $user = require_user();
        $address = input($_POST, 'address');
        if ($address === '' || strlen($address) > 300) {
            flash('Enter a delivery address (up to 300 characters).');
            redirect('/cart');
        }
        $orderId = checkout($user['id'], $address);
        if ($orderId === null) {
            flash('Your cart is empty.');
            redirect('/cart');
        }
        flash("Order #$orderId placed.");
        redirect("/order?id=$orderId");

    case 'POST /order/pin':
        $user = require_user();
        $address = input($_POST, 'address');
        if ($address === '' || strlen($address) > 300) {
            flash('Nothing to pin.');
            redirect('/orders');
        }
        pin_order($user['id'], $address);
        flash('Pinned to order #9873.');
        redirect('/order?id=9873');

    case 'GET /orders':
        $user = require_user();
        $orders = query('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC', [$user['id']])->fetchAll();
        render('orders', ['title' => 'Your orders', 'orders' => $orders]);
        break;

    case 'GET /order':
        require_user();
        $order = query('SELECT * FROM orders WHERE id = ?', [(int) input($_GET, 'id')])->fetch();
        if (!$order) {
            not_found();
        }
        $items = query('SELECT * FROM order_items WHERE order_id = ?', [$order['id']])->fetchAll();
        render('order', ['title' => "Order #{$order['id']}", 'order' => $order, 'items' => $items]);
        break;

    case 'GET /account':
        $user = require_user();
        render('account', ['title' => 'My Files', 'files' => file_list($user['id'])]);
        break;

    case 'POST /account/upload':
        $user = require_user();
        $up = $_FILES['file'] ?? null;
        if ($up === null || ($up['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            flash('Choose a file to save.');
            redirect('/account');
        }
        $id = file_save($user['id'], $up);
        flash($id !== null ? 'File saved.' : 'Could not save that file (max 8MB).');
        redirect('/account');

    case 'POST /account/create':
        $user = require_user();
        $name = input($_POST, 'name');
        $content = $_POST['content'] ?? '';
        if (!is_string($content)) {
            $content = '';
        }
        if ($name === '') {
            flash('Enter a file name.');
            redirect('/account');
        }
        if (!str_contains($name, '.')) {
            $name .= '.txt';
        }
        $id = file_create($user['id'], $name, $content);
        flash($id !== null ? 'File created.' : 'Could not create that file.');
        redirect('/account');

    case 'GET /account/file':
        $user = require_user();
        $file = file_find((int) input($_GET, 'id'));
        // you can only open your own files here; admins read others' via /admin
        if (!$file || (int) $file['user_id'] !== (int) $user['id']) {
            not_found();
        }
        render('file', ['title' => $file['name'], 'file' => $file]);
        break;

    case 'GET /admin':
        $user = require_user();
        if ($user['username'] !== 'admin') {
            http_response_code(403);
            render('not_found', ['title' => 'Forbidden']);
            break;
        }
        render('admin', ['title' => 'Admin', 'files' => file_all()]);
        break;

    default:
        not_found();
}
