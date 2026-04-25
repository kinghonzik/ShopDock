# SMTP a doručitelnost emailů

Poznámka pro budoucí já / ostatní: tahle dokumentace vznikla jako vysvětlení proč
`mail()` z PHP nestačí a jaké jsou cesty k profi doručitelnosti. Datum: 2026-04-25.

## Proč PHP `mail()` končí ve spamu

Když pustíš `mail('zakaznik@seznam.cz', ...)`, PHP zavolá lokální `sendmail` na
hostingu. Ten otevře spojení k MX serveru cílové domény (seznam.cz) a tvrdí:
„mám tu zprávu od `info@lkkosmetika.cz`". Příjemce kontroluje tři věci:

1. **SPF** (DNS TXT záznam) — je tahle IP autorizovaná posílat poštu pro doménu
   `lkkosmetika.cz`?
2. **DKIM** (DNS TXT záznam + podpis v hlavičce) — je zpráva digitálně podepsaná
   klíčem, jehož veřejnou část lze najít v DNS domény?
3. **DMARC** (DNS TXT záznam) — co dělat, když SPF nebo DKIM selže? (reject /
   quarantine / none)

Default `mail()` z hostingu typicky odesílá:
- z **IP adresy hostingu** (sdílená s desítkami až stovkami webů, často s
  poškozenou reputací kvůli jiným zákazníkům)
- **bez DKIM podpisu**
- bez koordinovaného SPF (záznam často chybí nebo neodpovídá IP)

Pro Seznam, Gmail, Outlook to znamená: „neznámý odesílatel, nepodepsáno, IP má
nízké skóre" → spam, někdy rovnou hard bounce.

## Co je SMTP

Protokol pro odesílání pošty (typicky port 587 STARTTLS nebo 465 SMTPS).
„Použít SMTP" v Laravelu znamená: aplikace se přihlásí (user + heslo) k externímu
poštovnímu serveru a ten odešle zprávu za tebe — **z jeho IP, jeho jménem, s jeho
reputací**. Hostingový PHP server poštu nefiluje, jen předává.

## Možnosti, ranked

### A) SMTP od hostingového poskytovatele (Wedos, Forpsi, Active24…)

- Schránka `info@lkkosmetika.cz` + SMTP přístupy se typicky kupují společně s
  hostingem.
- V Laravel `.env`:
  ```
  MAIL_MAILER=smtp
  MAIL_HOST=smtp.wedos.cz   # příklad
  MAIL_PORT=587
  MAIL_USERNAME=info@lkkosmetika.cz
  MAIL_PASSWORD=...
  MAIL_ENCRYPTION=tls
  MAIL_FROM_ADDRESS=info@lkkosmetika.cz
  MAIL_FROM_NAME="LK Kosmetika"
  ```
- Když máš u poskytovatele i doménu, často SPF/DKIM nastaví automaticky.
- **Limity**: typicky 100–500 mailů / den, dostatečné pro malý e-shop.
- **Cena**: v ceně hostingu.
- **Risk**: pokud jiný zákazník z téhož serveru spamuje, padá s ním i tvoje IP.

### B) Seznam / Gmail SMTP

- Funguje, **ale jen z jejich domény** (`@seznam.cz`, `@gmail.com`).
- Pro `info@lkkosmetika.cz` se nedá použít — Gmail/Seznam blokují odesílání za
  cizí doménu, příjemce vidí `info@lkkosmetika.cz via gmail.com`.
- Použitelné jen pro neprofesionální `lkkosmetika@seznam.cz` — vyřazeno.

### C) Transakční email služby (Brevo, Resend, Postmark, Mailgun)

- Specializované na „aplikační" maily (potvrzení objednávky, reset hesla).
- Excelentní reputace IP, doručitelnost typicky 99 %+.
- DKIM/SPF nastavíš v jejich UI, oni dají DNS záznamy.
- Web UI s logy: vidíš každý odeslaný mail, otevření, bounce, blokace.
- **Free tier** často stačí navždy:
  - **Resend** 3 000 mailů / měsíc zdarma
  - **Brevo** (dříve Sendinblue) 300 mailů / den zdarma
- **Setup**: ~30 minut.

### D) Vlastní SMTP server (Postfix / Mailcow / Mail-in-a-Box)

Možné, ale pro malý e-shop **nedoporučuji**. Důvody:

- Reputace IP se buduje měsíce. Nová VPS IP má skóre v půlce — Gmail tě
  v prvních týdnech tichá většinou ignoruje.
- Musíš spravovat: TLS certifikáty, blacklisty (Spamhaus, Barracuda), reverse
  DNS (PTR), SPF/DKIM/DMARC, monitoring fronty, antivirus, antispam ven
  i dovnitř, šifrování, log retention.
- Hostingoví poskytovatelé (Hetzner, Digital Ocean) často **blokují port 25
  ven** — bez něj nemůžeš mail vůbec odesílat.
- Když ti jednou IP upadne do Spamhausu, dostat ji ven je dlouhý proces, někdy
  nemožné.
- Ekonomicky: VPS 200 Kč/měsíc + 5–10 hodin práce / měsíc na údržbu vs. Brevo
  za 0 Kč.

Vlastní SMTP dává smysl jen pokud:
- posíláš statisíce mailů měsíčně
- máš dedikovaného admina
- máš velkou kontrolu nad obsahem (specifické compliance, právní omezení)

Pro salon: ne.

## Doporučení pro LK Kosmetika

**MVP**: SMTP od hostingového poskytovatele (varianta A). Důvody:
- už platíš za hosting, schránka je v ceně
- pro objem MVP (řádově jednotky až desítky mailů / den) reputace stačí
- když poskytovatel řeší DNS (SPF/DKIM), nemusíš se o nic starat
- migrace na Brevo/Resend později je 30 minut práce v `.env` + 3 DNS záznamy

**Po MVP** (až bude víc objednávek nebo problém s doručitelností): přechod na
**Brevo** (CZ-friendly, dobré skóre na Seznamu) nebo **Resend** (čisté API).

`mail()` z PHP **nepoužívat** ani v MVP, je to jen o pár minut horší než SMTP
poskytovatele a doručitelnost je výrazně horší.

## Konfigurace v Laravelu

Mailer má Laravel zabudovaný, jen jiný driver. Smtp variantu výše už znáš.
Pro Brevo / Resend / Postmark existují buď SMTP credentials, nebo API drivery
(rychlejší, méně retry logiky):

```env
# Brevo přes SMTP
MAIL_MAILER=smtp
MAIL_HOST=smtp-relay.brevo.com
MAIL_PORT=587
MAIL_USERNAME=apikey-username
MAIL_PASSWORD=apikey-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=info@lkkosmetika.cz
MAIL_FROM_NAME="LK Kosmetika"

# Resend přes oficiální balíček
# composer require resend/resend-laravel
MAIL_MAILER=resend
RESEND_API_KEY=re_xxx
```

## Test po konfiguraci

```bash
php artisan tinker
>>> Mail::raw('SMTP test', fn($m) => $m->to('senk93@seznam.cz')->subject('test'))
```

Pak zkontrolovat:
- že mail dorazil do **Doručené** na seznamu (ne do **Hromadné** / **Spam**)
- v hlavičce zprávy `Authentication-Results: spf=pass; dkim=pass; dmarc=pass`

## DNS záznamy ve zkratce

Až bude doména:

- **SPF**: `v=spf1 include:_spf.poskytovatel.cz -all` (TXT na root domény)
- **DKIM**: `selector._domainkey.lkkosmetika.cz` TXT s veřejným klíčem
  (poskytovatel ho dá hotový)
- **DMARC**: `_dmarc.lkkosmetika.cz` TXT,
  pro start `v=DMARC1; p=none; rua=mailto:postmaster@lkkosmetika.cz`
  (později zpřísnit na `p=quarantine` nebo `p=reject` až budeš jistý)
