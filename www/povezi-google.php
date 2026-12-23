<?php
session_start();

require_once "db.php";

$povezava = $_SESSION["google_povezava"] ?? null;
$id = (int)($_SESSION["id_uporabnik"] ?? 0);

if (!$povezava ||
    $id !== $povezava["id_uporabnik"] ||
    time() > $povezava["velja_do"]) {

    unset($_SESSION["google_povezava"]);
    exit("Povezava ni veljavna ali je potekla.");
}

// Pridobimo obstoječega uporabnika
$stmt = $pdo->prepare(
    "SELECT email, geslo_hash, google_id
     FROM uporabnik
     WHERE id_uporabnik = ?"
);

$stmt->execute([$id]);
$uporabnik = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$uporabnik ||
    !empty($uporabnik["google_id"]) ||
    empty($uporabnik["geslo_hash"]) ||
    strcasecmp($uporabnik["email"], $povezava["email"]) !== 0) {

    unset($_SESSION["google_povezava"]);
    exit("Tega Google računa ni mogoče povezati.");
}

$napaka = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!isset($_SESSION["csrf_token"]) ||
        !is_string($token) ||
        !hash_equals($_SESSION["csrf_token"], $token)) {

        exit("Neveljaven varnostni žeton.");
    }

    $geslo = $_POST["geslo"] ?? "";

    if (!is_string($geslo) ||
        !password_verify($geslo, $uporabnik["geslo_hash"])) {

        $napaka = "Napačno geslo.";

    } else {

        try {
            $stmt = $pdo->prepare(
                "UPDATE uporabnik SET google_id = ?
                 WHERE id_uporabnik = ?
                 AND google_id IS NULL"
            );

            $stmt->execute([$povezava["google_id"], $id]);

            if ($stmt->rowCount() !== 1) {
                exit("Povezava ni uspela.");
            }

        } catch (PDOException $e) {
            exit("Google računa ni mogoče povezati. Morda je že povezan z drugim uporabnikom.");
        }

        unset($_SESSION["google_povezava"]);
        session_regenerate_id(true);

        header("Location: index.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="sl" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Poveži Google račun</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/tema.js"></script>
</head>
<body>

<main class="container mt-5" style="max-width: 500px;">

    <h1 class="h3 mb-4">Poveži Google račun</h1>

    <p>Za povezavo potrdi svoje obstoječe geslo.</p>

    <?php if ($napaka !== ""): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($napaka) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <input type="hidden"
               name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

        <div class="mb-3">
            <label for="geslo" class="form-label">Geslo</label>

            <input type="password"
                   id="geslo"
                   name="geslo"
                   class="form-control"
                   autocomplete="current-password"
                   required>
        </div>

        <button type="submit" class="btn btn-primary">
            Poveži račun
        </button>

        <a href="index.php" class="btn btn-outline-secondary">
            Prekliči
        </a>

    </form>

</main>

</body>
</html>