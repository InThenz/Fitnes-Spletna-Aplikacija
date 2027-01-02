<?php
session_start();

if (!isset($_SESSION["id_uporabnik"])) {
    header("Location: prijava.php");
    exit;
}

require_once "db.php";

// Pridobimo podatke prijavljenega uporabnika
$stmt = $pdo->prepare(
    "SELECT uporabnisko_ime, email, vloga, geslo_hash
     FROM uporabnik
     WHERE id_uporabnik = ?"
);

$stmt->execute([$_SESSION["id_uporabnik"]]);
$uporabnik = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$uporabnik) {
    exit("Uporabnik ne obstaja.");
}

$jeAdmin = $uporabnik["vloga"] === "admin";
?>

<!DOCTYPE html>
<html lang="sl" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Moj profil | Fitnes zapisnik</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">

    <script src="assets/js/tema.js"></script>
</head>

<body>

<?php require __DIR__ . "/navbar.php"; ?>

<main class="container mt-4" style="max-width: 700px;">

    <a href="index.php" class="btn btn-outline-secondary mb-4">
        <i class="bi bi-arrow-left me-2"></i>Nazaj
    </a>

    <h1 class="h3 mb-4">Moj profil</h1>

    <?php if (isset($_GET["uspeh"])): ?>
    <div class="alert alert-success">
        Spremembe so bile uspešno shranjene.
    </div>
    <?php endif; ?>

    <?php if (($_GET["napaka"] ?? "") === "ime"): ?>
        <div class="alert alert-danger">
            Uporabniško ime je že zasedeno.
        </div>
    <?php endif; ?>

    <?php if (($_GET["napaka"] ?? "") === "geslo"): ?>
        <div class="alert alert-danger">
            Trenutno geslo ni pravilno.
        </div>
    <?php endif; ?>

    <?php if (($_GET["napaka"] ?? "") === "ujemanje"): ?>
        <div class="alert alert-danger">
            Gesli se morata ujemati in vsebovati vsaj 8 znakov.
        </div>
    <?php endif; ?>

    <!-- Osnovni podatki -->
    <div class="card mb-4">
        <div class="card-body p-4">

            <div class="d-flex align-items-center gap-3">

                <div class="profil-avatar profil-avatar-velik">
                    <?= htmlspecialchars($zacetnica) ?>
                </div>

                <div class="flex-grow-1 text-break">
                    <h4 class="mb-1">
                        <?= htmlspecialchars($uporabnik["uporabnisko_ime"]) ?>
                    </h4>

                    <small class="text-body-secondary">
                        <?= $jeAdmin ? "Administrator" : "Uporabnik" ?>
                    </small>
                </div>

                <button type="button" class="btn btn-outline-primary btn-sm"
                        data-bs-toggle="collapse" data-bs-target="#urediIme"
                        aria-label="Uredi uporabniško ime">
                    <i class="bi bi-pencil"></i>
                </button>

            </div>

            <!-- Urejanje uporabniškega imena -->
            <div class="collapse mt-3" id="urediIme">

                <form action="uredi-profil.php" method="POST">

                    <input type="hidden" name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                    <input type="hidden" name="dejanje" value="ime">

                    <label class="form-label">Novo uporabniško ime</label>
                    <input type="text" name="uporabnisko_ime"
                        class="form-control mb-3"
                        minlength="3" maxlength="50"
                        value="<?= htmlspecialchars($uporabnik['uporabnisko_ime']) ?>"
                        required>

                    <button type="submit" class="btn btn-primary btn-sm">
                        Shrani spremembe
                    </button>

                </form>

            </div>

            <hr class="my-4">

            <p class="text-body-secondary mb-1">E-pošta</p>
            <p class="fw-semibold text-break mb-0">
                <?= htmlspecialchars($uporabnik["email"]) ?>
            </p>

        </div>
    </div>

    <!-- Varnost računa -->
    <h5 class="mb-3">Varnost računa</h5>

    <div class="card">
        <div class="card-body p-4">

            <div class="d-flex justify-content-between align-items-center gap-2">

                <span>
                    <i class="bi bi-google me-2"></i>
                    Google račun
                </span>

                <?php if ($googlePovezan): ?>

    <span class="text-success">
        <i class="bi bi-check-circle me-1"></i>Povezan
    </span>

            <?php else: ?>
                <form action="google-prijava.php" method="POST">
                    <input type="hidden" name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                    <button type="submit" class="btn btn-outline-primary btn-sm">
                        Poveži
                    </button>
                </form>
            <?php endif; ?>

            </div>

            <hr class="my-3">

            <div class="d-flex justify-content-between align-items-center gap-2">

                <span>
                    <i class="bi bi-shield-lock me-2"></i>
                    Dvostopenjska prijava
                </span>

                <?php if ($ima2FA): ?>
                    <span class="text-success">Aktivirana</span>
                <?php else: ?>
                    <span class="text-body-secondary">Neaktivna</span>
                <?php endif; ?>

            </div>

            <a href="nastavitve-2fa.php"
               class="btn btn-outline-primary w-100 mt-4">
                Nastavitve 2FA
            </a>

            <!-- Spreminjanje gesla -->
            <?php if (!empty($uporabnik["geslo_hash"])): ?>

                <hr class="my-4">

                <button type="button" class="btn btn-outline-secondary w-100"
                        data-bs-toggle="collapse" data-bs-target="#urediGeslo">

                    <i class="bi bi-key me-2"></i>Spremeni geslo
                </button>

                <div class="collapse mt-3" id="urediGeslo">

                    <form action="uredi-profil.php" method="POST">

                        <input type="hidden" name="csrf_token"
                            value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                        <input type="hidden" name="dejanje" value="geslo">

                        <label class="form-label">Trenutno geslo</label>
                        <input type="password" name="staro_geslo"
                            class="form-control mb-3"
                            autocomplete="current-password" required>

                        <label class="form-label">Novo geslo</label>
                        <input type="password" name="novo_geslo"
                            class="form-control mb-3"
                            autocomplete="new-password" minlength="8" required>

                        <label class="form-label">Ponovi novo geslo</label>
                        <input type="password" name="ponovi_geslo"
                            class="form-control mb-3"
                            autocomplete="new-password" minlength="8" required>

                        <button type="submit" class="btn btn-primary w-100">
                            Shrani geslo
                        </button>

                    </form>

                </div>

            <?php endif; ?>

        </div>
    </div>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/geslo.js"></script>
</body>
</html>