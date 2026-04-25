# Deployment checklist — hukot.cz, subdomain new.lkkosmetika.cz

Pre-flight pro první nasazení MVP. Pořadí kroků zachovat.

## 1. Domény a DNS

- [ ] Subdoména `new.lkkosmetika.cz` směruje na hukot.cz hosting
- [ ] Backend doména rozhodnuta:
  - **Varianta A**: BE na stejné doméně, jiný path (`new.lkkosmetika.cz/api`)
    — vyžaduje routing v Apache, BE servuje `/api/*` přes Laravel, FE servuje
    statiku ze stejného document rootu. Komplikovanější `.htaccess`.
  - **Varianta B**: BE na vedlejší subdoméně (`api.new.lkkosmetika.cz`)
    — čistší, FE a BE oddělené document rooty. **Doporučuji.**
- [ ] HTTPS certifikát (Let's Encrypt přes hukot, automaticky)
- [ ] DNS záznamy pro mail (po nastavení schránky):
  - SPF (TXT na root domény nebo subdoméně)
  - DKIM (selector přidat z hukot UI)
  - DMARC (TXT `_dmarc.lkkosmetika.cz`, začít s `p=none`)

## 2. Backend (Laravel)

- [ ] Vytvořit databázi v hukot administraci
- [ ] Zkopírovat `backend/.env.production.example` → `.env`, vyplnit:
  - [ ] `APP_KEY` — vygenerovat lokálně `php artisan key:generate --show`,
        zkopírovat hodnotu
  - [ ] DB credentials z hukot
  - [ ] SMTP credentials z hukot (host / port / user / password)
  - [ ] `APP_URL` na finální BE URL
  - [ ] `SHOPDOCK_STOREFRONT_URL=https://new.lkkosmetika.cz`
- [ ] Nahrát kód (FTP / git deploy)
- [ ] `composer install --no-dev --optimize-autoloader`
- [ ] `php artisan migrate --force`
- [ ] `php artisan db:seed --force` (pro Lunar základní data — pokud je třeba)
- [ ] `php artisan storage:link`
- [ ] `php artisan config:cache`
- [ ] `php artisan route:cache`
- [ ] `php artisan view:cache`
- [ ] Otestovat `/api/cart` (mělo by vrátit prázdný košík JSON)
- [ ] Otestovat `/sitemap.xml` (XML s produkty)
- [ ] Vyrobit admin uživatele pro Filament: `php artisan make:filament-user`

## 3. Frontend (Nuxt static)

Lokálně před uploadem:

```bash
cd frontend
NUXT_PUBLIC_SITE_URL=https://new.lkkosmetika.cz \
NUXT_PUBLIC_API_BASE_URL=https://api.new.lkkosmetika.cz/api \
npx nuxi generate
```

- [ ] Build proběhl bez errorů
- [ ] V `.output/public/index.html` najít og:url, og:image — musí obsahovat
      finální doménu, ne localhost
- [ ] V `.output/public/.htaccess` zkontrolovat existenci, případně odkomentovat
      HTTPS redirect (řádky `RewriteCond %{HTTPS} !=on` …)
- [ ] Nahrát celý obsah `.output/public/` do document rootu FE subdomény

## 4. Sitemap & robots

- [ ] Aktualizovat `frontend/public/robots.txt`:
  ```
  User-Agent: *
  Disallow: /pokladna
  Disallow: /kosik
  Disallow: /oblibene

  Sitemap: https://api.new.lkkosmetika.cz/sitemap.xml
  ```
  (sitemap servíruje BE — viz SitemapController)

- [ ] Po nasazení odeslat sitemap do **Google Search Console**:
  https://search.google.com/search-console
- [ ] (volitelně) **Seznam Webmaster**:
  https://www.seznam.cz/webmaster/

## 5. Test první objednávky

- [ ] Vytvořit testovací produkt v adminu (nebo použít existující)
- [ ] Projít: katalog → detail → košík → pokladna → odeslat objednávku
- [ ] Ověřit příchod e-mailu majitelce I zákazníkovi
- [ ] Pokud mail nedorazil:
  - zkontrolovat `storage/logs/laravel.log` na error
  - zkontrolovat hukot mail UI (často mají log odeslaných mailů)
  - zkontrolovat SPAM složku
  - poslat testovací mail přes `php artisan tinker`:
    `Mail::raw('test', fn($m) => $m->to('senk93@seznam.cz')->subject('test'))`

## 6. Po nasazení (úklid)

- [ ] Smazat z prod serveru: `.env.production.example`, `tests/`, `.git/`,
      `node_modules/` (FE už netřeba), `storage/logs/*.log` historie
- [ ] Nastavit cron pro `php artisan schedule:run` každou minutu
      (na hukot v cron UI: `* * * * * cd /www/... && php artisan schedule:run`)
- [ ] Zálohování DB — pokud hukot neposkytuje, přidat denní `mysqldump` cron

## 7. Monitoring (volitelné, doporučené)

- [ ] **UptimeRobot** zdarma — ping na `/` a `/api/cart` každých 5 minut
- [ ] **Umami** analytics (cookieless, GDPR-friendly) — instalace separátní

## Co NEPROVÁDĚT

- ❌ `APP_DEBUG=true` v produkci (úniky stack traces se secrets)
- ❌ Commit `.env` do gitu
- ❌ Použít stejné `APP_KEY` co v dev (pro každé prostředí jiný)
- ❌ Direct PHP `mail()` — viz `smtp-and-deliverability.md`
