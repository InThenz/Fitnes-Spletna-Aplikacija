<?php
session_start();

if (!isset($_SESSION["id_uporabnik"])) {
    header("Location: prijava.php");
    exit;
}

require_once "db.php";
require_once "2fa-funkcije.php";

$id = (int) $_SESSION["id_uporabnik"];

// Pridobimo podatke prijavljenega uporabnika
$stmt = $pdo->prepare(
    "SELECT email, email_2fa, geslo_hash
     FROM uporabnik
     WHERE id_uporabnik = ?"
);

$stmt->execute([$id]);
$uporabnik = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt->execute([$id]);
$uporabnik = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$uporabnik) {
    exit("Uporabnik ne obstaja.");
}

$vklopljena = (bool) $uporabnik["email_2fa"];
$namen = $vklopljena ? "deaktivacija" : "aktivacija";

$sporocilo = "";
$napaka = "";

// CSRF zaščita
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

    $dejanje = $_POST["dejanje"] ?? "";

    // 2FA je namenjena računom z geslom
    if (empty($uporabnik["geslo_hash"])) {

        $napaka = "Tvoj račun nima nastavljenega gesla.";

    } elseif ($dejanje === "poslji") {

        $geslo = $_POST["geslo"] ?? "";

        if (!is_string($geslo) ||
            !password_verify($geslo, $uporabnik["geslo_hash"])) {

            $napaka = "Napačno geslo.";

        } elseif (poslji2FAKodo(
            $pdo, $id, $uporabnik["email"], $namen
        )) {

            $sporocilo = "Koda je bila poslana na tvojo e-pošto.";

        } else {

            $napaka = "Pošiljanje ni uspelo. Poskusi čez minuto.";
        }

    } elseif ($dejanje === "potrdi") {

        $koda = $_POST["koda"] ?? "";

        if (preveri2FAKodo($id, $namen, $koda)) {

            $novaVrednost = $vklopljena ? 0 : 1;

            $stmt = $pdo->prepare(
                "UPDATE uporabnik
                SET email_2fa = ?, email_2fa_zadnja_koda = 0
                WHERE id_uporabnik = ?"
            );

            $stmt->execute([$novaVrednost, $id]);

            $vklopljena = (bool) $novaVrednost;

            $sporocilo = $vklopljena
                ? "2FA je bila uspešno aktivirana."
                : "2FA je bila uspešno deaktivirana.";

        } else {

            $napaka = "Koda je napačna ali je potekla.";
        }
    }
}

$izziv = $_SESSION["email_2fa_koda"] ?? [];

$kodaPoslana =
    ($izziv["id"] ?? null) === $id &&
    ($izziv["namen"] ?? "") === $namen &&
    ($izziv["veljavnost"] ?? 0) > time() &&
    ($izziv["poskusi"] ?? 0) > 0;
?>






<!DOCTYPE html>
<html lang="sl" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Nastavitve 2FA</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/tema.js"></script>
</head>

<body>

<main class="container mt-4" style="max-width: 500px;">

    <a href="index.php" class="btn btn-outline-primary mb-4">
        Nazaj
    </a>

    <h1>2FA avtentikacija</h1>

    <p>
        Status:
        <?php if ($vklopljena): ?>
            <span class="text-success">Aktivirana</span>
        <?php else: ?>
            <span class="text-secondary">Deaktivirana</span>
        <?php endif; ?>
    </p>

    <?php if ($sporocilo !== ""): ?>
        <div class="alert alert-success" role="alert">
            <?= htmlspecialchars($sporocilo) ?>
        </div>
    <?php endif; ?>

    <?php if ($napaka !== ""): ?>
        <div class="alert alert-danger" role="alert">
            <?= htmlspecialchars($napaka) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($uporabnik["geslo_hash"])): ?>

        <p>2FA je na voljo uporabnikom, ki imajo nastavljeno geslo.</p>

    <?php elseif (!$kodaPoslana): ?>

        <form method="POST">

            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

            <input type="hidden" name="dejanje" value="poslji">

            <div class="mb-3">
                <label for="geslo" class="form-label">
                    Potrdi svoje geslo
                </label>

                <input type="password"
                       name="geslo"
                       id="geslo"
                       class="form-control"
                       autocomplete="current-password"
                       required>
            </div>

            <button type="submit"
                    class="btn <?= $vklopljena ? "btn-outline-danger" : "btn-primary" ?>">

                <?= $vklopljena ? "Deaktiviraj 2FA" : "Aktiviraj 2FA" ?>

            </button>
        </form>

    <?php else: ?>

        <form method="POST">

            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

            <input type="hidden" name="dejanje" value="potrdi">

            <div class="mb-3">
                <label for="koda" class="form-label">
                    Šestmestna varnostna koda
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
                Potrdi
            </button>
        </form>

    <?php endif; ?>

</main>

<script src="assets/js/geslo.js"></script>
</body>
</html>