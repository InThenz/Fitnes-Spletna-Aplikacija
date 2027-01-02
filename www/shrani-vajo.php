<?php
session_start();

// Preverimo, ali je uporabnik prijavljen
if (!isset($_SESSION["id_uporabnik"])) {
    header("Location: prijava.php");
    exit;
}

require_once "db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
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

// Skupni podatki
$datum = $_POST["datum"] ?? "";
$opis = trim($_POST["opis"] ?? "");

$id_uporabnik = (int)$_SESSION["id_uporabnik"];
$id_vaja = filter_input(INPUT_POST, "id_vaja", FILTER_VALIDATE_INT);

if (!$id_vaja || $id_vaja <= 0 || $datum === "") {
    exit("Neveljavna vaja ali datum.");
}

// Preverimo lastništvo in pridobimo tip vaje
$sqlPreveri = "SELECT tip_vaje FROM vaja
               WHERE id_vaja = ? AND id_uporabnik = ?";

$stmtPreveri = $pdo->prepare($sqlPreveri);
$stmtPreveri->execute([$id_vaja, $id_uporabnik]);

$tip_vaje = $stmtPreveri->fetchColumn();

if (!$tip_vaje) {
    http_response_code(403);
    exit("Nimaš dostopa do te vaje.");
}

// Privzete vrednosti
$teza = null;
$trajanje = null;
$naklon = null;
$kcal = null;
$hitrost = null;

// Trening moči
if ($tip_vaje === "moc") {

    $teza = $_POST["teza"] ?? "";

    if (!is_numeric($teza) || $teza < 0) {
        exit("Vnesi veljavno težo.");
    }

// Kardio trening
} elseif ($tip_vaje === "kardio") {

    $trajanje = filter_var(
        $_POST["trajanje_min"] ?? "",
        FILTER_VALIDATE_INT
    );

    $naklon = $_POST["naklon_pct"] ?? "";
    $hitrost = $_POST["hitrost_kmh"] ?? "";
    $kcal = $_POST["kcal"] ?? "";
    

    if ($trajanje === false || $trajanje <= 0) {
        exit("Vnesi veljavno trajanje.");
    }

        // Hitrost je neobvezna
    if ($hitrost === "") {
        $hitrost = null;
    } elseif (!is_numeric($hitrost) || $hitrost < 0 || $hitrost > 999.99) {
        exit("Vnesi veljavno hitrost.");
    }

    // Naklon je neobvezen
    if ($naklon === "") {
        $naklon = null;
    } elseif (!is_numeric($naklon) || $naklon < 0 || $naklon > 100) {
        exit("Vnesi veljaven naklon.");
    }
    

    // Kalorije so neobvezne
    if ($kcal === "") {
        $kcal = null;
    } else {
        $kcal = filter_var($kcal, FILTER_VALIDATE_INT);

        if ($kcal === false || $kcal < 0) {
            exit("Vnesi veljavno število kalorij.");
        }
    }

} else {
    exit("Neveljaven tip vaje.");
}

// Shranimo trening
$sql = "INSERT INTO zapis_vaje
        (id_uporabnik, id_vaja, datum, teza_kg,
         trajanje_min, naklon_pct, hitrost_kmh, kcal, opis)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    $id_uporabnik,
    $id_vaja,
    $datum,
    $teza,
    $trajanje,
    $naklon,
    $hitrost,
    $kcal,
    $opis
]);

$_SESSION["uspesno_shranjeno"] = true;

header("Location: index.php?shranjeno=1&id_vaja=" . $id_vaja);
exit;