<?php
require_once __DIR__ . "/db.php";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Preverimo povezavo z Googlom in stanje 2FA
$stmt = $pdo->prepare(
    "SELECT uporabnisko_ime, google_id, email_2fa
     FROM uporabnik
     WHERE id_uporabnik = ?"
);

$stmt->execute([$_SESSION["id_uporabnik"]]);

$nastavitve = $stmt->fetch(PDO::FETCH_ASSOC);

$googlePovezan = !empty($nastavitve["google_id"]);
$ima2FA = !empty($nastavitve["email_2fa"]);

$uporabniskoIme = $nastavitve["uporabnisko_ime"];

// Pridobimo prvo črko uporabniškega imena
preg_match('/^./u', $uporabniskoIme, $crke);
$zacetnica = $crke[0] ?? "";
?>

<nav class="navbar bg-body border-bottom">
    <div class="container">

        <a class="navbar-brand p-0" href="index.php">
            <img src="assets/img/logo512.png"
                alt="Fitnes zapisnik"
                class="navbar-logo">
        </a>

        <!-- Hamburger gumb -->
        <button class="btn"
                type="button"
                data-bs-toggle="offcanvas"
                data-bs-target="#glavnaNavigacija"
                aria-controls="glavnaNavigacija"
                aria-label="Odpri navigacijo">

            <i class="bi bi-list fs-3" aria-hidden="true"></i>

        </button>

        <!-- Stranski meni -->
        <div class="offcanvas offcanvas-end"
             tabindex="-1"
             id="glavnaNavigacija"
             aria-labelledby="naslovMenija">

            <div class="offcanvas-header">
                <h5 class="offcanvas-title" id="naslovMenija">
                    Meni
                </h5>

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="offcanvas"
                        aria-label="Zapri meni">
                </button>
            </div>

            <div class="offcanvas-body d-flex flex-column">

                <!-- Aplikacija -->
                <small class="text-body-secondary mb-2">
                    APLIKACIJA
                </small>

                <div class="list-group list-group-flush">

                    <button type="button"
                            id="gumbTema"
                            class="list-group-item list-group-item-action">
                        Temni način
                    </button>

                    <a href="porocilo-pdf.php"
                       class="list-group-item list-group-item-action">
                        <i class="bi bi-file-earmark-pdf me-2" aria-hidden="true"></i>
                        Prenesi PDF
                    </a>

                </div>

                <hr>

                <!-- Račun in varnost -->
                <small class="text-body-secondary mb-2">
                    RAČUN IN VARNOST
                </small>

                <div class="list-group list-group-flush">

                    <!-- Google račun -->
                    <?php if ($googlePovezan): ?>

                        <div class="list-group-item text-success">
                            <i class="bi bi-google me-2" aria-hidden="true"></i>
                            Google račun povezan
                            <i class="bi bi-check-circle ms-1" aria-hidden="true"></i>
                        </div>

                    <?php else: ?>

                        <form action="google-prijava.php" method="POST">

                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                            <button type="submit"
                                    class="list-group-item list-group-item-action">
                                <i class="bi bi-google me-2" aria-hidden="true"></i>
                                Poveži Google račun
                            </button>

                        </form>

                    <?php endif; ?>

                    <!-- 2FA -->
                    <?php if ($ima2FA): ?>

                        <a href="nastavitve-2fa.php"
                           class="list-group-item list-group-item-action text-success">
                            <i class="bi bi-shield-check me-2" aria-hidden="true"></i>
                            2FA aktivirana
                        </a>

                    <?php else: ?>

                        <a href="nastavitve-2fa.php"
                           class="list-group-item list-group-item-action">
                            <i class="bi bi-shield-lock me-2" aria-hidden="true"></i>
                            Aktiviraj 2FA
                        </a>

                    <?php endif; ?>

                    <!-- Administracija -->
                    <?php if ($jeAdmin ?? false): ?>

                        <a href="admin.php"
                           class="list-group-item list-group-item-action">
                            <i class="bi bi-gear me-2" aria-hidden="true"></i>
                            Administracija
                        </a>

                    <?php endif; ?>

                </div>

                <!-- Uporabniški profil -->
                <div class="mt-auto">
                    <hr>
                    <a href="profil.php"
                    class="list-group-item list-group-item-action d-flex align-items-center gap-3">
                        <div class="profil-avatar">
                            <?= htmlspecialchars($zacetnica) ?>
                        </div>

                        <div class="flex-grow-1 text-truncate">
                            <div class="fw-semibold text-truncate">
                                <?= htmlspecialchars($uporabniskoIme) ?>
                            </div>

                            <small class="text-body-secondary">
                                Moj profil
                            </small>
                        </div>
                        <i class="bi bi-chevron-right" aria-hidden="true"></i>
                    </a>
                </div>

                <!-- Odjava -->
                <form action="odjava.php" method="POST">
                    <hr>
                    <input type="hidden"
                           name="csrf_token"
                           value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                    <button type="submit"
                            class="list-group-item list-group-item-action text-danger w-100">

                        <i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>
                        Odjava
                    </button>
                </form>
            </div>
        </div>
    </div>
</nav>