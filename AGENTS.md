# WIBEST — wdrożenia

- Serwer `deploy@vps-7c6be4c7.vps.ovh.net` służy wyłącznie do projektu WIBEST. Używaj go do wdrożeń tego projektu; nie wdrażaj na nim innych projektów.
- Katalog aplikacji na VPS: `/var/www/wibest`.
- Nie używaj wcześniejszego adresu `vps-699e8f36.vps.ovh.net` do wdrożeń WIBEST.
- Procesy PM2 aplikacji: `wibest-queue` oraz `wibest-reverb`. Po wdrożeniu zrestartuj oba i wykonaj `pm2 save`; sprawdź, czy oba pozostają `online`.
- Przy wdrożeniu uwzględnij build frontendu (`npm run build`), migracje (`php artisan migrate --force`) oraz odświeżenie cache Laravel.
- Katalog widoków musi mieć nazwę `resources/views/admin/rcp` (małe litery). Zmianę wielkości liter zapisuj w Git; Linux rozróżnia `RCP` i `rcp`. Katalog komponentów `resources/views/components/RCP` jest odrębny i odpowiada istniejącym odwołaniom `x-RCP.*`.
- Zachowuj lokalne zmiany konfiguracji na VPS i sprawdzaj stan repozytorium przed pullem. Nie nadpisuj ich bez sprawdzenia.
- Podczas wdrożenia 2026-11-25 stwierdzono problemy uprawnień plików cache, blokujące `php artisan queue:restart`. Restart przez PM2 zadziałał; nie zakładaj, że uprawnienia cache zostały naprawione. Poprzedni build i zmiany serwerowe zachowano w `/home/deploy/backups`.
