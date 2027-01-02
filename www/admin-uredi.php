<?php
session_start();
require_once "db.php";

// Preverjanje administratorske vloge
$stmt = $pdo->prepare(
    "SELECT vloga FROM uporabnik WHERE id_uporabnik = ?"
);

$stmt->execute([$_SESSION["id_uporabnik"] ?? 0]);

if ($stmt->fetchColumn() !== "admin") {
    http_response_code(403);
    exit("Nimaš dovoljenja.");
}

// Preverjanje zahteve in varnostnega žetona
if (
    $_SERVER["REQUEST_METHOD"] !== "POST" ||
    empty($_SESSION["csrf_token"]) ||
    !is_string($_POST["csrf_token"] ?? null) ||
    !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
) {
    http_response_code(403);
    exit("Neveljavna zahteva.");
}

$id = filter_input(INPUT_POST, "id_uporabnik", FILTER_VALIDATE_INT);
$dejanje = $_POST["dejanje"] ?? "";

if ($id <= 0) {
    exit("Neveljaven uporabnik.");
}

// Urejanje uporabnika
if ($dejanje === "uredi_uporabnika") {

    $ime = trim($_POST["uporabnisko_ime"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $vloga = $_POST["vloga"] ?? "";

    if (
        strlen($ime) < 3 ||
        strlen($ime) > 50 ||
        strlen($email) > 255 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        !in_array($vloga, ["admin", "uporabnik"], true)
    ) {
        exit("Neveljavni podatki.");
    }

    // Administrator ne more odstraniti lastne vloge
    if ($id === (int)$_SESSION["id_uporabnik"] && $vloga !== "admin") {
        exit("Ne moreš odstraniti lastne administratorske vloge.");
    }

    $stmt = $pdo->prepare(
        "UPDATE uporabnik
         SET uporabnisko_ime = ?, email = ?, vloga = ?
         WHERE id_uporabnik = ?"
    );

    $stmt->execute([$ime, $email, $vloga, $id]);
}

// Urejanje vaje
if ($dejanje === "uredi_vajo") {

    $id_vaja = filter_input(INPUT_POST, "id_vaja", FILTER_VALIDATE_INT);
    $ime = $_POST["ime_vaje"] ?? "";
    $skupina = $_POST["misicna_skupina"] ?? "";

    if (!is_string($ime) || !is_string($skupina)) {
        exit("Neveljavni podatki.");
    }

    $ime = trim($ime);
    $skupina = trim($skupina);

    if ($id_vaja <= 0 || $ime === "" || $skupina === "" ||
        strlen($ime) > 100 || strlen($skupina) > 100) {
        exit("Neveljavni podatki.");
    }

    $stmt = $pdo->prepare(
        "UPDATE vaja
         SET ime_vaje = ?, misicna_skupina = ?
         WHERE id_vaja = ? AND id_uporabnik = ?"
    );

    $stmt->execute([$ime, $skupina, $id_vaja, $id]);
}

// Brisanje vaje
if ($dejanje === "izbrisi_vajo") {

    $id_vaja = filter_input(INPUT_POST, "id_vaja", FILTER_VALIDATE_INT);

    if ($id_vaja <= 0) {
        exit("Neveljavna vaja.");
    }

    $stmt = $pdo->prepare(
        "DELETE FROM vaja
         WHERE id_vaja = ? AND id_uporabnik = ?
         AND NOT EXISTS (
             SELECT 1 FROM zapis_vaje
             WHERE zapis_vaje.id_vaja = vaja.id_vaja
         )"
    );

    $stmt->execute([$id_vaja, $id]);

    if ($stmt->rowCount() === 0) {
        exit("Vaja ne obstaja ali pa vsebuje treninge.");
    }
}

header("Location: admin-uporabnik.php?id=" . $id);
exit;