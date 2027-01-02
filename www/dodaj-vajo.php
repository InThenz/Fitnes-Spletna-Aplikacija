<?php
session_start();

// Preverimo, ali je uporabnik prijavljen
if (!isset($_SESSION["id_uporabnik"])) {
    header("Location: prijava.php");
    exit;
}

if (isset($_POST["csrf_token"])) {
    $token = $_POST["csrf_token"];
} else {
    $token = "";
}

if (
    !is_string($token) ||
    !isset($_SESSION["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $token)
) {
    http_response_code(403);
    exit("Neveljaven varnostni žeton.");
}

require_once "db.php";

// POST metoda preveri podatke poslane v obrazcu.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    exit("Neveljavna zahteva.");
}

// Dobim podatke in jih shranim v custom vrednosti
$ime = trim($_POST["ime_vaje"] ?? "");
$skupina = trim($_POST["misicna_skupina"] ?? "");
$opis = trim($_POST["opis_vaje"] ?? "");
$tip_vaje = $_POST["tip_vaje"] ?? "moc";
if ($tip_vaje === "kardio") {
    $skupina = "Kardio";
}

// Preverim obvezna polja
if ($ime === "" || $skupina === "") {
    http_response_code(400);
    exit("Ime vaje in mišična skupina sta obvezna.");
}

if (!in_array($tip_vaje, ["moc", "kardio"], true)) {
    exit("Neveljaven tip vaje.");
}

$id_uporabnik = (int)$_SESSION["id_uporabnik"];

$sql = "INSERT INTO vaja
        (ime_vaje, misicna_skupina, opis_vaje, id_uporabnik, tip_vaje)
        VALUES (?, ?, ?, ?, ?)";

$stmt = $pdo->prepare($sql);
$stmt->execute([$ime, $skupina, $opis, $id_uporabnik, $tip_vaje]);

// Vrnitev na glavno stran, da nisem na blank page.
$_SESSION["uspesno_dodano"] = true;

header("Location: index.php");
exit;
