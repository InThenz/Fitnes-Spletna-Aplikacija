<?php
session_start();

if (!isset($_SESSION["id_uporabnik"])) {
    header("Location: prijava.php");
    exit;
}

require_once "db.php";

$token = $_POST["csrf_token"] ?? "";

if (
    $_SERVER["REQUEST_METHOD"] !== "POST" ||
    !is_string($token) ||
    !isset($_SESSION["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $token)
) {
    http_response_code(403);
    exit("Neveljavna zahteva.");
}

$id_uporabnik = (int)$_SESSION["id_uporabnik"];
$id_mapa = filter_input(INPUT_POST, "id_mapa", FILTER_VALIDATE_INT);
$dejanje = $_POST["dejanje"] ?? "";

if ($id_mapa <= 0) {
    exit("Neveljavna mapa.");
}

// Preimenovanje mape
if ($dejanje === "uredi") {

    $ime = $_POST["ime_mape"] ?? "";

    if (!is_string($ime)) {
        exit("Neveljavno ime.");
    }

    $ime = trim($ime);

    if ($ime === "" || mb_strlen($ime) > 100) {
        exit("Neveljavno ime.");
    }

    $stmt = $pdo->prepare(
        "UPDATE mapa SET ime_mape = ?
         WHERE id_mapa = ? AND id_uporabnik = ?"
    );

    $stmt->execute([$ime, $id_mapa, $id_uporabnik]);

// Brisanje mape
} elseif ($dejanje === "izbrisi") {

    $stmt = $pdo->prepare(
        "DELETE FROM mapa
         WHERE id_mapa = ? AND id_uporabnik = ?"
    );

    $stmt->execute([$id_mapa, $id_uporabnik]);

} else {
    exit("Neveljavno dejanje.");
}

header("Location: index.php");
exit;