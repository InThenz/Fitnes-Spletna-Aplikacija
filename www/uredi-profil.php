<?php
session_start();
require_once "db.php";

// Preverjanje prijave
if (!isset($_SESSION["id_uporabnik"])) {
    header("Location: prijava.php");
    exit;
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

$id = (int)$_SESSION["id_uporabnik"];
$dejanje = $_POST["dejanje"] ?? "";

// Spreminjanje uporabniškega imena
if ($dejanje === "ime") {

    $ime = $_POST["uporabnisko_ime"] ?? "";

    if (!is_string($ime)) {
        exit("Neveljavno uporabniško ime.");
    }

    $ime = trim($ime);

    if (strlen($ime) < 3 || strlen($ime) > 50) {
        exit("Uporabniško ime mora vsebovati od 3 do 50 znakov.");
    }

    // Preverimo, ali je ime že zasedeno
    $stmt = $pdo->prepare(
        "SELECT id_uporabnik FROM uporabnik
         WHERE (uporabnisko_ime = ? OR email = ?)
         AND id_uporabnik != ?"
    );

    $stmt->execute([$ime, $ime, $id]);

    if ($stmt->fetchColumn()) {
        header("Location: profil.php?napaka=ime");
        exit;
    }

    $stmt = $pdo->prepare(
        "UPDATE uporabnik SET uporabnisko_ime = ?
         WHERE id_uporabnik = ?"
    );

    $stmt->execute([$ime, $id]);

    $_SESSION["uporabnisko_ime"] = $ime;
}

// Spreminjanje gesla
elseif ($dejanje === "geslo") {

    $staro = $_POST["staro_geslo"] ?? "";
    $novo = $_POST["novo_geslo"] ?? "";
    $ponovi = $_POST["ponovi_geslo"] ?? "";

    if (!is_string($staro) || !is_string($novo) || !is_string($ponovi)) {
        exit("Neveljavni podatki.");
    }

    $stmt = $pdo->prepare(
        "SELECT geslo_hash FROM uporabnik WHERE id_uporabnik = ?"
    );

    $stmt->execute([$id]);
    $hash = $stmt->fetchColumn();

    // Preverimo trenutno geslo
    if (!$hash || !password_verify($staro, $hash)) {
        header("Location: profil.php?napaka=geslo");
        exit;
    }

    // Preverimo novo geslo
    if (strlen($novo) < 8 || $novo !== $ponovi) {
        header("Location: profil.php?napaka=ujemanje");
        exit;
    }

    // Hashiranje novega gesla
    $novHash = password_hash($novo, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare(
        "UPDATE uporabnik SET geslo_hash = ?
         WHERE id_uporabnik = ?"
    );

    $stmt->execute([$novHash, $id]);

    session_regenerate_id(true);

} else {
    exit("Neveljavno dejanje.");
}

header("Location: profil.php?uspeh=1");
exit;