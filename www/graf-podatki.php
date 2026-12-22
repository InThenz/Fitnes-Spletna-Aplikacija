<?php
//Lazy loading grafov, da se ne naložijo vsi naenkrat ko osvežim stran.
session_start();

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

if (!isset($_SESSION["id_uporabnik"])) {
    http_response_code(401);
    echo json_encode(["napaka" => "Uporabnik ni prijavljen."]);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    http_response_code(405);
    echo json_encode(["napaka" => "Neveljavna zahteva."]);
    exit;
}

require_once "db.php";

$id_uporabnik = (int)$_SESSION["id_uporabnik"];
$id_vaja = filter_input(INPUT_GET, "id_vaja", FILTER_VALIDATE_INT);

if (!$id_vaja || $id_vaja <= 0) {
    http_response_code(400);
    echo json_encode(["napaka" => "Neveljaven ID vaje."]);
    exit;
}

// Preverimo, ali vaja pripada prijavljenemu uporabniku
$stmt = $pdo->prepare("
    SELECT id_vaja
    FROM vaja
    WHERE id_vaja = ? AND id_uporabnik = ?
");

$stmt->execute([$id_vaja, $id_uporabnik]);

if (!$stmt->fetchColumn()) {
    http_response_code(404);
    echo json_encode(["napaka" => "Vaja ne obstaja."]);
    exit;
}

// Podatki za graf
$stmt = $pdo->prepare("
    SELECT datum, teza_kg
    FROM zapis_vaje
    WHERE id_vaja = ? AND id_uporabnik = ?
    ORDER BY datum ASC, id_zapis ASC
");

$stmt->execute([$id_vaja, $id_uporabnik]);

$zapisi = $stmt->fetchAll(PDO::FETCH_ASSOC);

$datumi = array_column($zapisi, "datum");
$teze = array_map("floatval", array_column($zapisi, "teza_kg"));

echo json_encode([
    "datumi" => $datumi,
    "teze" => $teze
], JSON_UNESCAPED_UNICODE);
