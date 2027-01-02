<?php
session_start();

if (!isset($_SESSION["id_uporabnik"])) {
    header("Location: prijava.php");
    exit;
}

// Dovolimo samo POST zahtevke
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Neveljavna zahteva.");
}

// Preverimo varnostni žeton
$token = $_POST["csrf_token"] ?? "";

if (
    !is_string($token) ||
    !isset($_SESSION["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $token)
) {
    http_response_code(403);
    exit("Neveljaven varnostni žeton.");
}

require_once "db.php";

// Pridobimo podatke iz obrazca
$id_uporabnik = (int) $_SESSION["id_uporabnik"];

$id_zapis = filter_input(INPUT_POST, "id_zapis", FILTER_VALIDATE_INT);
$id_vaja = filter_input(INPUT_POST, "id_vaja", FILTER_VALIDATE_INT);

$datum = $_POST["datum"] ?? "";
$opis = $_POST["opis"] ?? "";

// Preverimo ID zapisa in vaje
if ($id_zapis <= 0 || $id_vaja <= 0) {
    exit("Neveljaven zapis ali vaja.");
}

// Preverimo datum in opis
if (!is_string($datum) || !is_string($opis)) {
    exit("Neveljavni podatki.");
}

$opis = trim($opis);

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $datum)) {
    exit("Neveljaven datum.");
}

$datumObjekt = DateTime::createFromFormat("!Y-m-d", $datum);

if (!$datumObjekt || $datumObjekt->format("Y-m-d") !== $datum) {
    exit("Neveljaven datum.");
}

// Preverimo lastništvo zapisa in pridobimo tip vaje
$stmt = $pdo->prepare(
    "SELECT v.tip_vaje
     FROM zapis_vaje z
     JOIN vaja v ON z.id_vaja = v.id_vaja
                AND z.id_uporabnik = v.id_uporabnik
     WHERE z.id_zapis = ?
     AND z.id_vaja = ?
     AND z.id_uporabnik = ?"
);

$stmt->execute([$id_zapis, $id_vaja, $id_uporabnik]);

$tip_vaje = $stmt->fetchColumn();

if ($tip_vaje === false) {
    http_response_code(403);
    exit("Nimaš dostopa do tega zapisa.");
}

// Privzete vrednosti
$teza = null;
$trajanje = null;
$naklon = null;
$kcal = null;
$hitrost = null;

// Kardio trening
if ($tip_vaje === "kardio") {

    $trajanje = $_POST["trajanje_min"] ?? "";
    $hitrost = $_POST["hitrost_kmh"] ?? "";
    $naklon = $_POST["naklon_pct"] ?? "";
    $kcal = $_POST["kcal"] ?? "";

    // Trajanje je obvezno
    if (!is_numeric($trajanje) ||
        $trajanje <= 0 ||
        $trajanje > 1440) {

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
    } elseif (!is_numeric($naklon) ||
              $naklon < 0 ||
              $naklon > 100) {

        exit("Vnesi veljaven naklon.");
    }

    // Kalorije so neobvezne
    if ($kcal === "") {
        $kcal = null;
    } elseif (filter_var($kcal, FILTER_VALIDATE_INT) === false ||
              $kcal < 0 ||
              $kcal > 99999) {

        exit("Vnesi veljavno število kalorij.");
    }

} else {

    // Trening za moč
    $teza = $_POST["teza"] ?? "";

    if (!is_numeric($teza) ||
        $teza < 0 ||
        $teza > 9999.99) {

        exit("Vnesi veljavno težo.");
    }
}

// Posodobimo izbrani trening
$sql = "UPDATE zapis_vaje
        SET datum = ?,
            teza_kg = ?,
            trajanje_min = ?,
            naklon_pct = ?,
            hitrost_kmh = ?,
            kcal = ?,
            opis = ?
        WHERE id_zapis = ?
        AND id_uporabnik = ?
        AND id_vaja = ?";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    $datum,
    $teza,
    $trajanje,
    $naklon,
    $hitrost,
    $kcal,
    $opis,
    $id_zapis,
    $id_uporabnik,
    $id_vaja
]);

// Prikažemo obvestilo po preusmeritvi
$_SESSION["uspesno_urejeno"] = true;

header("Location: index.php?id_vaja=" . $id_vaja);
exit;