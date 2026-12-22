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

// rotate admin's password every start. stored plaintext on purpose (another
// finding); nobody needs to know it, admin is reached via the login sqli.
query('UPDATE users SET password = ? WHERE username = ?', [bin2hex(random_bytes(10)), 'admin']);
