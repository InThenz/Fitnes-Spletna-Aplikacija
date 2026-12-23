<?php
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Preverimo, ali ima uporabnik povezan Google račun
$stmtGoogle = $pdo->prepare(
    "SELECT google_id FROM uporabnik WHERE id_uporabnik = ?"
);

$stmtGoogle->execute([$_SESSION["id_uporabnik"]]);

$googlePovezan = !empty($stmtGoogle->fetchColumn());

require_once __DIR__ . "/db.php";

$ima2FA = false;

if (isset($_SESSION["id_uporabnik"])) {

    $stmt2FA = $pdo->prepare(
        "SELECT email_2fa
         FROM uporabnik
         WHERE id_uporabnik = ?"
    );

    $stmt2FA->execute([$_SESSION["id_uporabnik"]]);

    $ima2FA = (bool) $stmt2FA->fetchColumn();
}
?>

<nav class="navbar bg-body border-bottom">
    <div class="container">

        <a class="navbar-brand fw-semibold" href="index.php">
            Fitnes zapisnik
        </a>

        <!-- Hamburger gumb -->
        <button class="navbar-toggler" type="button"
                data-bs-toggle="offcanvas"
                data-bs-target="#glavnaNavigacija"
                aria-controls="glavnaNavigacija"
                aria-label="Odpri navigacijo">

            <span class="navbar-toggler-icon"></span>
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

            <div class="offcanvas-body d-flex flex-column gap-2">

                <!-- Dark Mode -->
                <button type="button"
                        id="gumbTema"
                        class="btn btn-outline-secondary">
                    🌙 Temni način
                </button>

                <!-- PDF poročilo -->
                <a href="porocilo-pdf.php"
                   class="btn btn-outline-primary">
                    Prenesi PDF
                </a>

                <!-- Administracija -->
                <?php if ($jeAdmin ?? false): ?>
                    <a href="admin.php"
                       class="btn btn-outline-primary">
                        Administracija
                    </a>
                <?php endif; ?>

                <?php if ($ima2FA): ?>

                    <a href="nastavitve-2fa.php" class="btn btn-outline-success">
                        2FA aktivirana
                    </a>

                <?php else: ?>

                    <a href="nastavitve-2fa.php" class="btn btn-outline-primary">
                        Aktiviraj 2FA
                    </a>

                <?php endif; ?>

                <?php if ($googlePovezan): ?>

                    <div class="alert alert-success text-center mb-0">
                        ✓ Google račun povezan
                    </div>

                <?php else: ?>

                    <form action="google-prijava.php" method="POST">

                        <input type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                        <button type="submit"
                                class="btn btn-outline-secondary w-100">
                            Poveži Google račun
                        </button>

                    </form>

                <?php endif; ?>

                <!-- Odjava -->
                <form action="odjava.php" method="POST" class="mt-auto">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                    <button type="submit"
                            class="btn btn-outline-danger w-100">
                        Odjava
                    </button>

                </form>

            </div>
        </div>
    </div>
</nav>