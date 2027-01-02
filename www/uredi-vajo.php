<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["id_uporabnik"])) {
    header("Location: prijava.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Neveljavna zahteva.");
}

// CSRF zaščita
$token = $_POST["csrf_token"] ?? "";

if (
    !is_string($token) ||
    !isset($_SESSION["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $token)
) {
    http_response_code(403);
    exit("Neveljaven varnostni žeton.");
}

// Podatki iz obrazca
$id_vaja = filter_input(INPUT_POST, "id_vaja", FILTER_VALIDATE_INT);
$ime = $_POST["ime_vaje"] ?? "";
$skupina = $_POST["misicna_skupina"] ?? "";
$opis = $_POST["opis_vaje"] ?? "";

if (
    !$id_vaja ||
    !is_string($ime) ||
    !is_string($skupina) ||
    !is_string($opis)
) {
    http_response_code(400);
    exit("Neveljavni podatki.");
}

$ime = trim($ime);
$skupina = trim($skupina);
$opis = trim($opis);

if ($ime === "" || $skupina === "") {
    http_response_code(400);
    exit("Ime vaje in mišična skupina sta obvezna.");
}

// Posodobimo samo vajo prijavljenega uporabnika
// Pridobimo izbrano mapo
$id_uporabnik = (int)$_SESSION["id_uporabnik"];
$id_mapa = filter_input(INPUT_POST, "id_mapa", FILTER_VALIDATE_INT);

if ($id_mapa === false || $id_mapa === null || $id_mapa < 0) {
    exit("Neveljavna mapa.");
}

// Preverimo lastništvo mape
if ($id_mapa > 0) {
    $stmt = $pdo->prepare(
        "SELECT id_mapa FROM mapa
         WHERE id_mapa = ? AND id_uporabnik = ?"
    );

    $stmt->execute([$id_mapa, $id_uporabnik]);

    if (!$stmt->fetchColumn()) {
        exit("Nimaš dostopa do te mape.");
    }
} else {
    $id_mapa = null;
}

// Posodobimo samo vajo prijavljenega uporabnika
$stmt = $pdo->prepare("
    UPDATE vaja
    SET ime_vaje = ?,
        misicna_skupina = ?,
        opis_vaje = ?,
        id_mapa = ?
    WHERE id_vaja = ?
      AND id_uporabnik = ?
");

$stmt->execute([
    $ime,
    $skupina,
    $opis,
    $id_mapa,
    $id_vaja,
    $id_uporabnik
]);

$_SESSION["uspesno_vaja_urejena"] = true;

header("Location: index.php?id_vaja=" . $id_vaja);
exit;