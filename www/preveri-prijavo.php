<?php
session_start();
require_once "db.php";

// Dovolimo samo POST zahteve
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    exit("Neveljavna zahteva.");
}



// Pridobimo podatke iz obrazca
$prijava = $_POST["prijava"] ?? "";
$geslo = $_POST["geslo"] ?? "";

if (!is_string($prijava) || !is_string($geslo)) {
    exit("Neveljavni podatki.");
}

$prijava = trim($prijava);

// Poiščemo uporabnika po e-pošti ali uporabniškem imenu
$sql = "SELECT id_uporabnik, uporabnisko_ime, geslo_hash,
               email, email_2fa
        FROM uporabnik
        WHERE email = ? OR uporabnisko_ime = ?
        ORDER BY (email = ?) DESC
        LIMIT 1";

$stmt = $pdo->prepare($sql);
$stmt->execute([$prijava, $prijava, $prijava]);

$uporabnik = $stmt->fetch(PDO::FETCH_ASSOC);

// Preverimo uporabnika in geslo
if (!$uporabnik ||
    empty($uporabnik["geslo_hash"]) ||
    !password_verify($geslo, $uporabnik["geslo_hash"])) {

    header("Location: prijava.php?napaka=1");
    exit;
}

// Pripravimo novo sejo
$_SESSION = [];
session_regenerate_id(true);

$id = (int) $uporabnik["id_uporabnik"];

// Preverimo, ali ima uporabnik aktivirano 2FA
if ((int) $uporabnik["email_2fa"] === 1) {

    require_once "2fa-funkcije.php";

    if (poslji2FAKodo($pdo, $id, $uporabnik["email"], "prijava")) {

        $_SESSION["2fa_prijava_id"] = $id;

        header("Location: preveri-2fa.php");
        exit;
    }

    header("Location: prijava.php?napaka_2fa=1");
    exit;
}

// Običajna prijava brez 2FA
$_SESSION["id_uporabnik"] = $id;
$_SESSION["uporabnisko_ime"] = $uporabnik["uporabnisko_ime"];

// Preusmeritev na glavno stran
header("Location: index.php");
exit;