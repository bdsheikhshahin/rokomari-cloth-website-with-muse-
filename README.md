# Rokomari Cloth — Live Catalog Website

Laravel 13 (PHP 8.3) + MySQL + Blade + Alpine.js + Tailwind CSS.
Live lot saree selling: global cart, 2-minute reservation hold, order
tracking, Steadfast courier, GTM + Meta CAPI, admin dashboard.

## Eta ki layout?

Ei repo-te **FLAT layout** ache — puro app `rokomari/public/` docroot-er
vitore thake. Karon: ExonHost shared hosting-er web PHP
`/home/infotec2/rokomari/`-te sudhu `public/`-tai dekhte pay (split-brain),
tai standard Laravel layout (code docroot-er baire) ekhane cholbe na.

Dev source of truth: `site/` (standard Laravel layout). Kono change-er por
`deploy/build-flat.sh` chalale `site-flat/` (ei repo) regenerate hoy.

## Deploy — GitHub → cPanel (ar zip upload lagbe na)

1. cPanel → **Git Version Control** → Create → Clone URL (ei repo) →
   Repository Path: `/home/infotec2/rokomari-repo`
2. Prothombar: **Manage → Pull or Deploy** — `.cpanel.yml` repo-r file-gulo
   `/home/infotec2/rokomari/public/`-te copy korbe.
3. Tarpor theke: GitHub-e push korlei cPanel-e **Pull or Deploy**-e click
   koro (ba GitHub webhook bosale auto-deploy hobe).
4. `.env` repo-te NEI — server-er `rokomari/public/.env` alada thake,
   deploy-e overwrite hobe na. DB-o touch hobe na.

## Kokhon extra step lagbe?

- **Sudhu code change** (blade, controller, JS/CSS, route): push + Pull/Deploy — ar kichu na.
- **Migration change** (notun table/column): tarpor ekbar `migrate` chalate hobe (cron ba web script diye).
- **Config change** (`config/*.php`): tarpor ekbar `config:cache` chalate hobe.
- **`composer.json` change** (notun package): `vendor/` repo-tei commit kora thake, tai deploy-ei chole asbe — alada `composer install` lagbe na.

## Local run

```bash
cd site
php artisan migrate:fresh --seed
php artisan serve        # http://127.0.0.1:8000
```

Demo admin: `admin@rokomari.local` / `admin123` (live-e login-er por password bodle nio).
