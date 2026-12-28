<?php
function db() {
    static $pdo = null;
    if (!$pdo) {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}
function q($sql, $p = []) { $s = db()->prepare($sql); $s->execute($p); return $s; }
function one($sql, $p = []) { return q($sql, $p)->fetch(); }
function all($sql, $p = []) { return q($sql, $p)->fetchAll(); }
function val($sql, $p = []) { return q($sql, $p)->fetchColumn(); }
function insert($t, $d) {
    $c = array_keys($d);
    $ph = implode(',', array_fill(0, count($c), '?'));
    q("INSERT INTO `$t` (`" . implode('`,`', $c) . "`) VALUES ($ph)", array_values($d));
    return db()->lastInsertId();
}
function update($t, $d, $where, $wp = []) {
    $set = implode(',', array_map(fn($c) => "`$c`=?", array_keys($d)));
    q("UPDATE `$t` SET $set WHERE $where", array_merge(array_values($d), $wp));
}
function del($t, $where, $wp = []) { q("DELETE FROM `$t` WHERE $where", $wp); }
