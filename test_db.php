<?php
// test_db.php — a quick check that PHP can talk to MySQL. Delete this file after the test.
require_once __DIR__ . '/includes/db.php';

$count = $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
echo '<h2 style="font-family:sans-serif;color:#0b8a6f">Connected to ' . DB_NAME . '</h2>';
echo '<p style="font-family:sans-serif">The users table has ' . $count . ' rows.</p>';
