# Magyarországi beállítások

Az alapértelmezett angol nyelv és EUR pénznem változatlan. A magyar műhelyhez az adminisztrátori Beállítások menüben válassza ki:

- Területi beállítások: Magyar, Europe/Budapest, `Y. m. d.`, `H:i`, km.
- Pénznem és áfa: HUF; az áfakulcsot a műhely adózási helyzetének megfelelően állítsa be.
- Egyéni nyelv: a felhasználó nyelvválasztása felülírhatja a műhely alapértelmezését.

A HUF megjelenítése egész összegnél 25 000 Ft, tört összegnél 25 000,50 Ft. A tárolási és számítási pontosság, valamint a meglévő dokumentumok pénzneme változatlan. A CSV gépi export formátuma szándékosan nem változik.

## Natív production frissítés

Az alkalmazás könyvtárában, az éles konfiguráció és adatbázis biztonsági mentése után, a jóváhagyott és tesztelt verzióra váltva:

```sh
export APP_ENV=prod APP_DEBUG=0
composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console cache:clear
php bin/console asset-map:compile
```

A `DATABASE_URL` legyen a meglévő MariaDB 11.8 adatbázisra konfigurálva. Az Nginx webgyökere továbbra is a `public/` könyvtár. A PHP-FPM felhasználó számára a `var/` és a feltöltések könyvtára legyen írható. Éles adatbázison ne futtasson fixture betöltést.

Ellenőrizze a magyar felületet, egy HUF-os árajánlatot és munkalapot, a PDF-ben az ő/ű karaktereket és az e-mail előnézetet. A naptár időpontjainak ellenőrzéséhez a böngésző időzónáját is állítsa Europe/Budapest értékre.
