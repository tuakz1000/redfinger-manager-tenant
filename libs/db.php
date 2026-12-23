<?php
/**
 * Database connection + helper functions
 */

require_once __DIR__ . '/../config.php';

// PHP >= 8.1 mặc định ném mysqli_sql_exception; code này viết theo kiểu trả false.
mysqli_report(MYSQLI_REPORT_OFF);

$GLOBALS['db_connection'] = null;

function db_connect() {
    if ($GLOBALS['db_connection'] !== null) {
        return $GLOBALS['db_connection'];
    }

    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die('Kết nối database thất bại: ' . $conn->connect_error);
    }
    $conn->set_charset('utf8mb4');
    $GLOBALS['db_connection'] = $conn;
    return $conn;
}

function db_query($sql, $params = [], $types = '') {
    $conn = db_connect();
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        $GLOBALS['db_last_error'] = $conn->error;
        return false;
    }

    if (!empty($params)) {
        if (empty($types)) {
            $types = str_repeat('s', count($params));
        }
        $stmt->bind_param($types, ...$params);
    }

    if (!$stmt->execute()) {
        $GLOBALS['db_last_error'] = $stmt->error;
        return false;
    }
    return $stmt;
}

function db_last_error() {
    return $GLOBALS['db_last_error'] ?? '';
}

function db_fetch_all($sql, $params = [], $types = '') {
    $stmt = db_query($sql, $params, $types);
    if (!$stmt) return [];

    $result = $stmt->get_result();
    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    $stmt->close();
    return $rows;
}

function db_fetch_one($sql, $params = [], $types = '') {
    $stmt = db_query($sql, $params, $types);
    if (!$stmt) return null;

    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    return $row;
}

function db_execute($sql, $params = [], $types = '') {
    $stmt = db_query($sql, $params, $types);
    if (!$stmt) return false;

    $affected = $stmt->affected_rows;
    $stmt->close();
    return $affected;
}

function db_insert($sql, $params = [], $types = '') {
    $conn = db_connect();
    $stmt = db_query($sql, $params, $types);
    if (!$stmt) return false;

    $id = $conn->insert_id;
    $stmt->close();
    return $id;
}

function db_escape($value) {
    $conn = db_connect();
    return $conn->real_escape_string($value);
}
