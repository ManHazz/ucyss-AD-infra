<?php
// runs once per service start (called from start.sh before the server
// listens). ensures the schema and seed data exist, then rotates the
// admin account's password so it is never the same across restarts.
//
// this does not block the sql injection on /login on purpose - that bug
// stays reachable regardless of what the real password is.

declare(strict_types=1);

require __DIR__ . '/../lib.php';

db(); // triggers migrate() on a fresh database

$password = bin2hex(random_bytes(10));
query('UPDATE users SET password_hash = ? WHERE username = ?', [hash('sha256', $password), 'admin']);
