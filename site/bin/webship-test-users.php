<?php

/**
 * The accounts of the test app of webship/laminas-steps, by handle:
 * administrator (may add, edit and delete albums), editor (may add and edit)
 * and viewer (may only read the list). Accounts are configuration, never test
 * data: this script makes them, a feature never does.
 *
 *   php bin/webship-test-users.php add      make or reset the accounts
 *   php bin/webship-test-users.php cancel   remove them
 *   php bin/webship-test-users.php list     list them (no passwords)
 *   php bin/webship-test-users.php counts   count the accounts and albums
 *
 * The password of every account is read from the file named by
 * WEBSHIP_TEST_PASSWORD_FILE (one line; the script deletes nothing), else from
 * WEBSHIP_TEST_PASSWORD, else it is the workspace's shared test password.
 * WEBSHIP_TEST_USERS="handle:role,handle:role" replaces the list.
 */

declare(strict_types=1);

chdir(dirname(__DIR__));
$config = (require 'config/autoload/webship-test.global.php')['authentication']['pdo'];
$pdo = new PDO($config['dsn'], $config['username'], $config['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

$accounts = ['administrator' => 'administrator', 'editor' => 'editor', 'viewer' => 'viewer'];
if (getenv('WEBSHIP_TEST_USERS')) {
    $accounts = [];
    foreach (explode(',', (string) getenv('WEBSHIP_TEST_USERS')) as $pair) {
        [$handle, $role] = array_map('trim', explode(':', $pair) + [1 => 'viewer']);
        if ($handle !== '') {
            $accounts[$handle] = $role;
        }
    }
}

$password = 'dD.123123ddd';
if (getenv('WEBSHIP_TEST_PASSWORD_FILE') && is_readable((string) getenv('WEBSHIP_TEST_PASSWORD_FILE'))) {
    $password = trim((string) file_get_contents((string) getenv('WEBSHIP_TEST_PASSWORD_FILE')));
} elseif (getenv('WEBSHIP_TEST_PASSWORD')) {
    $password = (string) getenv('WEBSHIP_TEST_PASSWORD');
}

switch ($argv[1] ?? 'list') {
    case 'add':
        $insert = $pdo->prepare('REPLACE INTO users (username, password, email, display_name, role) VALUES (?, ?, ?, ?, ?)');
        foreach ($accounts as $handle => $role) {
            $insert->execute([$handle, password_hash($password, PASSWORD_DEFAULT), $handle . '@example.com', ucfirst($handle), $role]);
            echo "Account {$handle} ({$role}) ready.\n";
        }
        break;
    case 'cancel':
        $delete = $pdo->prepare('DELETE FROM users WHERE username = ?');
        foreach (array_keys($accounts) as $handle) {
            $delete->execute([$handle]);
            echo "Account {$handle} removed.\n";
        }
        break;
    case 'counts':
        echo 'users: ' . $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() . "\n";
        echo 'albums: ' . $pdo->query('SELECT COUNT(*) FROM album')->fetchColumn() . "\n";
        echo 'album rows: ' . md5(implode('|', $pdo->query('SELECT CONCAT(artist, "/", title) FROM album ORDER BY artist, title')->fetchAll(PDO::FETCH_COLUMN))) . "\n";
        break;
    default:
        foreach ($pdo->query('SELECT username, email, role FROM users ORDER BY username') as $row) {
            echo "{$row['username']}\t{$row['email']}\t{$row['role']}\n";
        }
}
