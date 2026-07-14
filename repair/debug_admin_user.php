<?php
require_once 'db.php';
$conn = db_init();

$result = $conn->query("SHOW TABLES LIKE 'users'");
if (!$result) {
    echo "TABLE_CHECK_FAILED: " . $conn->error;
    exit;
}
if ($result->num_rows === 0) {
    echo "NO_USERS_TABLE\n";
    exit;
}

$result = $conn->query("SELECT id, username, password FROM users WHERE username='tnsu.mkm.admin'");
if (!$result) {
    echo "QUERY_FAILED: " . $conn->error;
    exit;
}
if ($result->num_rows === 0) {
    echo "MISSING_USER\n";
} else {
    while ($row = $result->fetch_assoc()) {
        echo "FOUND: id=" . $row['id'] . ", username=" . $row['username'] . ", password=" . $row['password'] . "\n";
    }
}
$conn->close();
