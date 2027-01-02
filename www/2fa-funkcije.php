<?php

require_once "email.php";

function poslji2FAKodo($pdo, $id, $email, $namen) {

    // Omejimo pošiljanje na enkrat na minuto
    $stmt = $pdo->prepare(
        "UPDATE uporabnik
         SET email_2fa_zadnja_koda = ?
         WHERE id_uporabnik = ?
         AND email_2fa_zadnja_koda <= ?"
    );

    $stmt->execute([time(), $id, time() - 60]);

    if ($stmt->rowCount() === 0) {
        return false;
    }

    // Generiramo naključno šestmestno kodo
    $koda = (string) random_int(100000, 999999);

    // Odstranimo morebitno prejšnjo kodo
    unset($_SESSION["email_2fa_koda"]);

    // Pošljemo kodo uporabniku
    $uspeh = posljiEmail(
        $email,
        "Fitnes zapisnik - varnostna koda",
        "Tvoja varnostna koda je: " . $koda .
        "\n\nKoda je veljavna 3 minute."
    );

    if (!$uspeh) {
        return false;
    }

    // Podatke začasno shranimo v sejo
    $_SESSION["email_2fa_koda"] = [
        "id" => (int) $id,
        "namen" => $namen,
        "hash" => password_hash($koda, PASSWORD_DEFAULT),
        "veljavnost" => time() + 180,
        "poskusi" => 5
    ];

    return true;
    
}

function preveri2FAKodo($id, $namen, $koda) {

    // Preverimo, ali koda obstaja v seji
    if (!isset($_SESSION["email_2fa_koda"])) {
        return false;
    }

    $podatki = $_SESSION["email_2fa_koda"];

    // Preverimo uporabnika in namen kode
    if ($podatki["id"] !== (int) $id ||
        $podatki["namen"] !== $namen) {
        return false;
    }

    // Preverimo veljavnost in število poskusov
    if (time() >= $podatki["veljavnost"] ||
        $podatki["poskusi"] <= 0) {

        unset($_SESSION["email_2fa_koda"]);
        return false;
    }

    // Zmanjšamo število preostalih poskusov
    $_SESSION["email_2fa_koda"]["poskusi"]--;

    // Preverimo vpisano kodo
    if (is_string($koda) &&
        password_verify($koda, $podatki["hash"])) {

        unset($_SESSION["email_2fa_koda"]);
        return true;
    }

    return false;
}