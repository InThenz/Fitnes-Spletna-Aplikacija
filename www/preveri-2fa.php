<?php
session_start();

require_once "db.php";
require_once "2fa-funkcije.php";

// Preverimo, ali je uporabnik že potrdil geslo
if (!isset($_SESSION["2fa_prijava_id"])) {
    header("Location: prijava.php");
    exit;
}

$id = (int) $_SESSION["2fa_prijava_id"];
$napaka = "";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!is_string($token) ||
        !hash_equals($_SESSION["csrf_token"], $token)) {

        http_response_code(403);
        exit("Neveljaven varnostni žeton.");
    }

    $koda = $_POST["koda"] ?? "";

    if (preveri2FAKodo($id, "prijava", $koda)) {

        $stmt = $pdo->prepare(
            "SELECT id_uporabnik, uporabnisko_ime
             FROM uporabnik
             WHERE id_uporabnik = ? AND email_2fa = 1"
        );

        $stmt->execute([$id]);
        $uporabnik = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$uporabnik) {
            unset($_SESSION["2fa_prijava_id"]);
            header("Location: prijava.php");
            exit;
        }

        // Šele zdaj ustvarimo prijavljeno sejo
        session_regenerate_id(true);

        unset($_SESSION["2fa_prijava_id"]);

        $_SESSION["id_uporabnik"] = $id;
        $_SESSION["uporabnisko_ime"] = $uporabnik["uporabnisko_ime"];

        header("Location: index.php");
        exit;

    } else {

        $napaka = "Napačna koda, potekla veljavnost ali preveč poskusov.";
    }
}
?>


<!DOCTYPE html>
<html lang="sl" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Potrditev prijave</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/tema.js"></script>
</head>

<body>

<main class="container mt-5" style="max-width: 500px;">

    <h1>Potrditev prijave</h1>

    <p>Na tvojo e-pošto smo poslali šestmestno varnostno kodo.</p>

    <?php if ($napaka !== ""): ?>
        <div class="alert alert-danger" role="alert">
            <?= htmlspecialchars($napaka) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <input type="hidden"
               name="csrf_token"
               value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

        <div class="mb-3">

            <label for="koda" class="form-label">
                Varnostna koda
            </label>

            <input type="text"
                   name="koda"
                   id="koda"
                   class="form-control"
                   inputmode="numeric"
                   autocomplete="one-time-code"
                   pattern="[0-9]{6}"
                   maxlength="6"
                   required>

        </div>

        <button type="submit" class="btn btn-primary">
            Potrdi prijavo
        </button>

    </form>

    <a href="prijava.php" class="btn btn-outline-secondary mt-3">
        Nazaj na prijavo
    </a>

</main>

</body>
</html>