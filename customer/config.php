<?php
// config.php
$DB_HOST = 'localhost';
$DB_USER = 'f32ee';
$DB_PASS = 'f32ee';
$DB_NAME = 'nourishntu';

function db() {
  global $DB_HOST, $DB_USER, $DB_PASS, $DB_NAME;
  $mysqli = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
  if ($mysqli->connect_error) {
    http_response_code(500);
    die("DB connection failed: " . htmlspecialchars($mysqli->connect_error));
  }
  $mysqli->set_charset('utf8mb4');
  return $mysqli;
}
