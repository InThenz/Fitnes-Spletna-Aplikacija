
document.addEventListener("DOMContentLoaded", () => {

    const obrazec = document.getElementById("obrazecIskanje");
    const seznam = document.getElementById("dinamicneVaje");

    if (!obrazec || !seznam) return;

    const iskalnik = obrazec.querySelector('[name="iskanje"]');
    const sortiranje = obrazec.querySelector('[name="razvrsti"]');

    // Shranimo obstoječe kartice vaj
    const kartice = [...seznam.querySelectorAll(".accordion-item")];

    let casovnik;
    let zadnjaZahteva = 0;

    async function osveziVaje() {

        const stevilkaZahteve = ++zadnjaZahteva;

        // Pridobimo podatke iz obrazca
        const podatki = new URLSearchParams(new FormData(obrazec));

        try {
            // Pošljemo zahtevo PHP datoteki
            const odgovor = await fetch("iskanje-vaj.php?" + podatki);

            if (!odgovor.ok) {
                throw new Error("Napaka pri pridobivanju vaj.");
            }

            // Preberemo JSON odgovor
            const rezultat = await odgovor.json();

            // Prezremo zastarele rezultate
            if (stevilkaZahteve !== zadnjaZahteva) return;

            // Najprej skrijemo vse vaje
            kartice.forEach(kartica => {
                kartica.classList.add("d-none");
            });

            // Prikažemo ustrezne vaje v pravilnem vrstnem redu
            rezultat.ids.forEach(id => {

                const kartica = kartice.find(k =>
                    Number(k.dataset.idVaja) === Number(id)
                );

                if (kartica) {
                    kartica.classList.remove("d-none");
                    seznam.appendChild(kartica);
                }
            });

        } catch (napaka) {
            console.error(napaka);
        }
    }

    // Iskanje med tipkanjem
    iskalnik.addEventListener("input", () => {
        clearTimeout(casovnik);
        casovnik = setTimeout(osveziVaje, 300);
    });

    // Sortiranje ob spremembi izbire
    sortiranje.addEventListener("change", osveziVaje);

    // Preprečimo običajno osveževanje strani
    obrazec.addEventListener("submit", (dogodek) => {
        dogodek.preventDefault();
        clearTimeout(casovnik);
        osveziVaje();
    });

});
