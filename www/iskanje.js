document.addEventListener("DOMContentLoaded", () => {

    const obrazec = document.getElementById("obrazecIskanje");
    const seznam = document.getElementById("dinamicneVaje");
    const iskanjeVaj = document.getElementById("iskanjeVaj");

    if (!obrazec || !seznam || !iskanjeVaj) return;

    const iskalnik = obrazec.querySelector('[name="iskanje"]');
    const kartice = seznam.querySelectorAll(".accordion-item");

    let casovnik;
    let zadnjaZahteva = 0;

    // Fokus na iskalno polje ob odprtju
    iskanjeVaj.addEventListener("shown.bs.collapse", () => {
        iskalnik.focus();
    });

    // Pridobivanje vaj preko AJAX
    async function osveziVaje() {

        const stevilkaZahteve = ++zadnjaZahteva;

        const podatki = new URLSearchParams(new FormData(obrazec));

        try {
            const odgovor = await fetch("iskanje-vaj.php?" + podatki);

            if (!odgovor.ok) {
                throw new Error("Napaka pri pridobivanju vaj.");
            }

            const rezultat = await odgovor.json();

            // Prezremo zastarele rezultate
            if (stevilkaZahteve !== zadnjaZahteva) return;

            const ids = rezultat.ids.map(Number);

            // Prikažemo samo ustrezne vaje
            kartice.forEach(kartica => {

                const id = Number(kartica.dataset.idVaja);

                kartica.classList.toggle("d-none", !ids.includes(id));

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

    // Preprečimo osveževanje strani ob pritisku Enter
    obrazec.addEventListener("submit", (dogodek) => {
        dogodek.preventDefault();
        clearTimeout(casovnik);
        osveziVaje();
    });

});