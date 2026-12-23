const CACHE = "fitnes-offline-v3";

// Ob namestitvi shranimo stran za uporabo brez povezave.
self.addEventListener("install", function (dogodek) {
    dogodek.waitUntil(
        caches.open(CACHE).then(function (cache) {
            return cache.addAll([
                "./offline.html",
                "./assets/img/logo192.png",
                "./assets/img/logo512.png"
            ]);
        })
    );
});

// Odstranimo stare različice predpomnilnika te aplikacije.
self.addEventListener("activate", function (dogodek) {
    dogodek.waitUntil(
        caches.keys().then(function (imena) {
            return Promise.all(imena.map(function (ime) {
                if (ime.startsWith("fitnes-offline-") && ime !== CACHE) {
                    return caches.delete(ime);
                }
            }));
        }).then(function () {
            return self.clients.claim();
        })
    );
});

// Pri odpiranju strani najprej poskusimo dostopati do strežnika.
self.addEventListener("fetch", function (dogodek) {
    if (dogodek.request.method !== "GET" ||
        dogodek.request.mode !== "navigate" ||
        new URL(dogodek.request.url).origin !== self.location.origin) {
        return;
    }

    dogodek.respondWith(
        fetch(dogodek.request).catch(function () {
            return caches.match("./offline.html");
        })
    );
});
