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

    case 'GET /support':
        $user = require_user();
        render('support', ['title' => 'Support', 'tickets' => ticket_list($user['id'])]);
        break;

    case 'POST /support':
        $user = require_user();
        $message = input($_POST, 'message');
        if ($message === '' || strlen($message) > 2000) {
            flash('Enter a message (up to 2000 characters).');
            redirect('/support');
        }
        $file = $_FILES['attachment'] ?? null;
        if ($file !== null && $file['error'] !== UPLOAD_ERR_OK && $file['error'] !== UPLOAD_ERR_NO_FILE) {
            flash('Upload failed.');
            redirect('/support');
        }
        if ($file !== null && $file['error'] === UPLOAD_ERR_OK && $file['size'] > 2_000_000) {
            flash('Attachment must be under 2MB.');
            redirect('/support');
        }
        $attached = ($file !== null && $file['error'] === UPLOAD_ERR_OK) ? $file : null;
        $id = ticket_create($user['id'], $message, $attached);
        flash("Ticket #$id submitted.");
        redirect("/support/view?id=$id");

    case 'GET /support/view':
        $user = require_user();
        $ticket = ticket_find($user['id'], (int) input($_GET, 'id'));
        if (!$ticket) {
            not_found();
        }
        render('support_view', ['title' => "Ticket #{$ticket['id']}", 'ticket' => $ticket]);
        break;

    case 'GET /account':
        $user = require_user();
        render('account', ['title' => 'Account', 'secret' => get_secret($user['id'])]);
        break;

    case 'POST /account/secret':
        $user = require_user();
        $secret = input($_POST, 'secret');
        if (strlen($secret) > 200) {
            flash('Note too long (max 200 characters).');
            redirect('/account');
        }
        set_secret($user['id'], $secret);
        flash('Saved.');
        redirect('/account');

    case 'GET /admin':
        $user = require_user();
        if ($user['username'] !== 'admin') {
            http_response_code(403);
            render('not_found', ['title' => 'Forbidden']);
            break;
        }
        render('admin', ['title' => 'Admin', 'rows' => all_secrets()]);
        break;

    default:
        not_found();
}
