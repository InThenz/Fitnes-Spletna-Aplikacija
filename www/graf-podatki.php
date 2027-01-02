<?php
session_start();

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

if (!isset($_SESSION["id_uporabnik"])) {
    http_response_code(401);
    exit;
}

require_once "db.php";

$id_uporabnik = (int)$_SESSION["id_uporabnik"];
$id_vaja = filter_input(INPUT_GET, "id_vaja", FILTER_VALIDATE_INT);

if (!$id_vaja || $id_vaja <= 0) {
    http_response_code(400);
    exit;
}

// Preverimo lastništvo vaje
$stmt = $pdo->prepare(
    "SELECT id_vaja FROM vaja
     WHERE id_vaja = ? AND id_uporabnik = ?"
);

$stmt->execute([$id_vaja, $id_uporabnik]);

if (!$stmt->fetchColumn()) {
    http_response_code(404);
    exit;
}

// Pridobimo podatke za graf
$stmt = $pdo->prepare(
    "SELECT datum, teza_kg, trajanje_min, naklon_pct, hitrost_kmh, kcal
     FROM zapis_vaje
     WHERE id_vaja = ? AND id_uporabnik = ?
     ORDER BY datum ASC, id_zapis ASC"
);

$stmt->execute([$id_vaja, $id_uporabnik]);

$zapisi = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    "datumi" => array_column($zapisi, "datum"),
    "teze" => array_column($zapisi, "teza_kg"),
    "trajanja" => array_column($zapisi, "trajanje_min"),
    "nakloni" => array_column($zapisi, "naklon_pct"),
    "kalorije" => array_column($zapisi, "kcal"),
    "hitrosti" => array_column($zapisi, "hitrost_kmh")
], JSON_UNESCAPED_UNICODE);