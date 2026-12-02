# RanselWeb

Hjemmesiden for Ransel Logistik ApS på https://ransel.dk. Almindelig HTML, CSS og JavaScript uden byggetrin.

```
site/                  ← alt, der uploades til webhotellet (/public_html/)
├── index.html         ← hele siden (forside, ydelser, om os)
├── send.php           ← sender "Ring mig op"-formularen til info@ransel.dk
├── kontakt.js         ← skjuler e-mail og telefon for robotter (se kommentar i filen)
├── .htaccess          ← sender gamle WordPress-adresser videre til forsiden
└── img/               ← logo, favicon og fotos
.github/workflows/
├── deploy.yml         ← uploader site/ via FTP ved hver ændring på main
└── hent-billeder.yml  ← henter fotos fra den gamle side (allerede kørt)
```

## Daglig brug

Ret filer i `site/` og gem dem på `main`. GitHub uploader ændringerne automatisk til `/public_html/`.
Under fanen **Actions** kan du følge med. Kun ændrede filer uploades.
Starter uploaden ikke af sig selv, så kør *Actions → Deploy → Run workflow*.

## Opsætning

- **Secrets** (*Settings → Secrets and variables → Actions → Secrets*): `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`.
- **Variables** (valgfrit): `FTP_SERVER_DIR` (standard `/public_html/`) og `FTP_PROTOCOL` (standard `ftps`).

## Den gamle WordPress-side

WordPress blev 2. december 2026 flyttet til `/wordpress-gammel/` på webhotellet. Mappen ligger uden for
`public_html` og kan ikke ses fra nettet. Den gamle database ligger stadig hos Simply.com.
Begge dele kan slettes, når den nye side har kørt et stykke tid uden problemer.
