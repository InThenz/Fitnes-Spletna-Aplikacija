<?php
// Seja mora biti zagnana že v strani, ki vključuje navbar.
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}
?>

<nav class="navbar navbar-expand-lg bg-body border-bottom">
    <div class="container">

        <!-- Ime aplikacije -->
        <a class="navbar-brand fw-semibold" href="index.php">
            Fitnes zapisnik
        </a>

        <!-- Mobilni meni -->
        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse"
                data-bs-target="#glavnaNavigacija"
                aria-controls="glavnaNavigacija"
                aria-expanded="false"
                aria-label="Odpri navigacijo">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Navigacijski elementi -->
        <div class="collapse navbar-collapse" id="glavnaNavigacija">

    <div class="navbar-nav ms-auto align-items-start align-items-lg-center gap-2 mt-3 mt-lg-0">
                <?php if ($jeAdmin): ?>
                    <a href="admin.php" class="btn btn-outline-primary">
                        Administracija
                    </a>
                <?php endif; ?>

                <!-- Dark Mode -->
                <button type="button"
                        id="gumbTema"
                        class="btn btn-outline-secondary">
                    🌙 Temni način
                </button>

                <!-- Odjava -->
                <form action="odjava.php" method="POST" class="m-0">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                    <button type="submit"
                            class="btn btn-outline-danger">
                        Odjava
                    </button>

                </form>
            </div>
        </div>
    </div>
</nav>