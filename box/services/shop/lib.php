<?php
// shared helpers: database, sessions, auth, csrf, cart, files

declare(strict_types=1);

const DATA_DIR = __DIR__ . '/data';
const UPLOAD_DIR = __DIR__ . '/public/uploads';
const MAX_QTY = 99;
const MAX_FILE_BYTES = 8_000_000;

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('sqlite:' . DATA_DIR . '/shop.db', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA busy_timeout = 5000');
        $pdo->exec('PRAGMA foreign_keys = ON');
        migrate($pdo);
    }
    return $pdo;
}

// creates/updates the schema. incremental so an already-running box picks up
// new tables without wiping its data.
function migrate(PDO $pdo): void
{
    $pdo->exec('PRAGMA journal_mode = WAL');
    if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() >= 2) {
        return;
    }
    $pdo->exec('BEGIN IMMEDIATE');
    $v = (int) $pdo->query('PRAGMA user_version')->fetchColumn();
    if ($v >= 2) {
        $pdo->exec('COMMIT');
        return;
    }

    if ($v < 1) {
        $pdo->exec('
            CREATE TABLE users (
                id INTEGER PRIMARY KEY,
                username TEXT NOT NULL UNIQUE,
                password TEXT NOT NULL
            );
            CREATE TABLE products (
                id INTEGER PRIMARY KEY,
                name TEXT NOT NULL,
                description TEXT NOT NULL,
                icon TEXT NOT NULL,
                price_cents INTEGER NOT NULL
            );
            CREATE TABLE cart_items (
                user_id INTEGER NOT NULL REFERENCES users(id),
                product_id INTEGER NOT NULL REFERENCES products(id),
                qty INTEGER NOT NULL,
                PRIMARY KEY (user_id, product_id)
            );
            CREATE TABLE orders (
                id INTEGER PRIMARY KEY,
                user_id INTEGER NOT NULL REFERENCES users(id),
                address TEXT NOT NULL,
                total_cents INTEGER NOT NULL,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            );
            CREATE TABLE order_items (
                order_id INTEGER NOT NULL REFERENCES orders(id),
                name TEXT NOT NULL,
                price_cents INTEGER NOT NULL,
                qty INTEGER NOT NULL
            );
        ');

        // admin is seeded first (id 1). password is random and rotated by
        // bin/bootstrap.php; nobody is meant to know it - admin is reached via
        // the login sqli, not by guessing this.
        $pdo->prepare('INSERT INTO users (username, password) VALUES (?, ?)')
            ->execute(['admin', bin2hex(random_bytes(10))]);

        $seed = $pdo->prepare('INSERT INTO products (name, description, icon, price_cents) VALUES (?, ?, ?, ?)');
        foreach ([
            ['Mechanical Keyboard', 'Tactile switches, white backlight, USB-C.', '⌨️', 18900],
            ['Wireless Mouse', 'Silent clicks and a battery that lasts months.', '🖱️', 5900],
            ['Headphones', 'Over-ear, closed back, very comfortable.', '🎧', 12900],
            ['USB Stick 64GB', 'Small, fast, easy to lose.', '💾', 2500],
            ['Webcam', '1080p with a built-in privacy shutter.', '📷', 9900],
            ['Laptop Stickers', 'Pack of 20. Adds at least 10% more hacking power.', '🏷️', 1200],
            ['Coffee Mug', 'Holds 400ml of debugging fuel.', '☕', 3200],
            ['Backpack', 'Padded laptop sleeve, water resistant.', '🎒', 14500],
        ] as $p) {
            $seed->execute($p);
        }
    }

    // v2: saved files feature
    $pdo->exec('
        CREATE TABLE IF NOT EXISTS files (
            id INTEGER PRIMARY KEY,
            user_id INTEGER NOT NULL REFERENCES users(id),
            name TEXT NOT NULL,
            stored TEXT NOT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )
    ');

    $pdo->exec('PRAGMA user_version = 2');
    $pdo->exec('COMMIT');
}

function query(string $sql, array $args = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($args);
    return $stmt;
}

function start_session(): void
{
    ini_set('session.use_strict_mode', '1');
    // the system cron does not clean custom session folders
    ini_set('session.gc_probability', '1');
    ini_set('session.gc_maxlifetime', '7200');
    session_save_path(DATA_DIR . '/sessions');
    session_name('shopsid');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

function e(string|int $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function money(int $cents): string
{
    return 'RM ' . number_format($cents / 100, 2);
}

// reads a POST/GET value as a string, so array input like name[]=x cannot crash a page
function input(array $source, string $key): string
{
    $value = $source[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function redirect(string $path): never
{
    header('Location: ' . $path, true, 303);
    exit;
}

function flash(string $message): void
{
    $_SESSION['flash'] = $message;
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    if (!hash_equals(csrf_token(), input($_POST, 'csrf'))) {
        http_response_code(400);
        exit('invalid csrf token, go back and reload the page');
    }
}

function current_user(): ?array
{
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    return query('SELECT id, username FROM users WHERE id = ?', [$_SESSION['user_id']])->fetch() ?: null;
}

function require_user(): array
{
    $user = current_user();
    if ($user === null) {
        flash('Please log in first.');
        redirect('/login');
    }
    return $user;
}

function log_in(int $userId): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
}

function cart_items(int $userId): array
{
    return query(
        'SELECT p.id, p.name, p.icon, p.price_cents, c.qty
         FROM cart_items c JOIN products p ON p.id = c.product_id
         WHERE c.user_id = ? ORDER BY p.id',
        [$userId]
    )->fetchAll();
}

function cart_total(array $items): int
{
    return array_sum(array_map(fn (array $i) => $i['price_cents'] * $i['qty'], $items));
}

function cart_count(int $userId): int
{
    return (int) query('SELECT COALESCE(SUM(qty), 0) FROM cart_items WHERE user_id = ?', [$userId])->fetchColumn();
}

function cart_add(int $userId, int $productId, int $qty): bool
{
    if (!query('SELECT 1 FROM products WHERE id = ?', [$productId])->fetchColumn()) {
        return false;
    }
    query(
        'INSERT INTO cart_items (user_id, product_id, qty) VALUES (?, ?, ?)
         ON CONFLICT (user_id, product_id) DO UPDATE SET qty = MIN(qty + excluded.qty, ' . MAX_QTY . ')',
        [$userId, $productId, max(1, min($qty, MAX_QTY))]
    );
    return true;
}

// a quantity of 0 or less removes the item
function cart_set(int $userId, int $productId, int $qty): void
{
    if ($qty <= 0) {
        query('DELETE FROM cart_items WHERE user_id = ? AND product_id = ?', [$userId, $productId]);
        return;
    }
    query(
        'UPDATE cart_items SET qty = ? WHERE user_id = ? AND product_id = ?',
        [min($qty, MAX_QTY), $userId, $productId]
    );
}

// turns the cart into an order, returns the order id or null if the cart is empty
function checkout(int $userId, string $address): ?int
{
    db()->exec('BEGIN IMMEDIATE');
    try {
        $items = cart_items($userId);
        if (!$items) {
            db()->exec('ROLLBACK');
            return null;
        }
        query(
            'INSERT INTO orders (user_id, address, total_cents) VALUES (?, ?, ?)',
            [$userId, $address, cart_total($items)]
        );
        $orderId = (int) db()->lastInsertId();
        foreach ($items as $i) {
            query(
                'INSERT INTO order_items (order_id, name, price_cents, qty) VALUES (?, ?, ?, ?)',
                [$orderId, $i['name'], $i['price_cents'], $i['qty']]
            );
        }
        query('DELETE FROM cart_items WHERE user_id = ?', [$userId]);
        db()->exec('COMMIT');
        return $orderId;
    } catch (Throwable $err) {
        db()->exec('ROLLBACK');
        throw $err;
    }
}

// pins an order at the fixed id 9873 (overwriting whatever was there), owned by
// the caller. the gameserver uses this so the current idor flag is always readable
// at /order?id=9873. GET /order still has no ownership check (that is the bug).
function pin_order(int $userId, string $address): void
{
    db()->exec('BEGIN IMMEDIATE');
    try {
        query('DELETE FROM order_items WHERE order_id = 9873');
        query('DELETE FROM orders WHERE id = 9873');
        query('INSERT INTO orders (id, user_id, address, total_cents) VALUES (9873, ?, ?, ?)', [$userId, $address, 0]);
        db()->exec('COMMIT');
    } catch (Throwable $e) {
        db()->exec('ROLLBACK');
        throw $e;
    }
}

// saves an uploaded file for a user. NO extension or content-type check (that is
// the rce bug: .txt files are include()d when viewed - see views/file.php).
// returns the new file id, or null if nothing valid was uploaded.
function file_save(int $userId, array $upload): ?int
{
    if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }
    if (($upload['size'] ?? 0) <= 0 || $upload['size'] > MAX_FILE_BYTES) {
        return null;
    }
    $name = basename((string) $upload['name']);
    if ($name === '') {
        return null;
    }
    $stored = bin2hex(random_bytes(8)) . '_' . $name;
    if (!move_uploaded_file($upload['tmp_name'], UPLOAD_DIR . '/' . $stored)) {
        return null;
    }
    query('INSERT INTO files (user_id, name, stored) VALUES (?, ?, ?)', [$userId, $name, $stored]);
    return (int) db()->lastInsertId();
}

function file_create(int $userId, string $name, string $content): ?int
{
    $name = basename($name);
    if ($name === '' || strlen($name) > 100) {
        return null;
    }
    if (strlen($content) > MAX_FILE_BYTES) {
        return null;
    }
    $stored = bin2hex(random_bytes(8)) . '_' . $name;
    if (file_put_contents(UPLOAD_DIR . '/' . $stored, $content) === false) {
        return null;
    }
    query('INSERT INTO files (user_id, name, stored) VALUES (?, ?, ?)', [$userId, $name, $stored]);
    return (int) db()->lastInsertId();
}

function file_list(int $userId): array
{
    return query('SELECT * FROM files WHERE user_id = ? ORDER BY id DESC', [$userId])->fetchAll();
}

function file_find(int $id): ?array
{
    return query('SELECT * FROM files WHERE id = ?', [$id])->fetch() ?: null;
}

// every user's files, with the owner's name - used by the admin page.
function file_all(): array
{
    return query(
        'SELECT f.*, u.username FROM files f JOIN users u ON u.id = f.user_id ORDER BY f.id DESC'
    )->fetchAll();
}

function render(string $view, array $vars = []): void
{
    $vars['user'] = current_user();
    $vars['cartCount'] = $vars['user'] ? cart_count($vars['user']['id']) : 0;
    $vars['flash'] = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    extract($vars);
    ob_start();
    require __DIR__ . "/views/$view.php";
    $content = ob_get_clean();
    require __DIR__ . '/views/layout.php';
}

function not_found(): never
{
    http_response_code(404);
    render('not_found', ['title' => 'Not found']);
    exit;
}
