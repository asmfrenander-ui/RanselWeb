# RanselWeb

Ny hjemmeside til Ransel Logistik ApS. Almindelig HTML, CSS og JavaScript uden byggetrin.

```
site/                  ← alt, der uploades til webhotellet
├── index.html         ← hele siden (forside, ydelser, om os)
├── send.php           ← sender "Ring mig op"-formularen til info@ransel.dk
└── img/               ← logo, favicon og fotos
.github/workflows/
├── deploy.yml         ← uploader site/ via FTP ved hver ændring på main
└── hent-billeder.yml  ← henter fotos fra den gamle side (køres én gang)
```

## Opsætning (én gang)

1. **FTP-oplysninger:** Gå til *Settings → Secrets and variables → Actions*.
   Under fanen **Secrets** oprettes `FTP_SERVER`, `FTP_USERNAME` og `FTP_PASSWORD`.
2. **Mappe på serveren (valgfrit):** Under fanen **Variables** kan `FTP_SERVER_DIR` sættes.
   Standard er `/public_html/nyt/`, så siden først lægges i en testmappe (ransel.dk/nyt).
   Hvis webhotellet ikke understøtter krypteret FTP, sættes `FTP_PROTOCOL` til `ftp`.
3. **Billeder:** Gå til *Actions → Hent billeder → Run workflow*.
   Fotos hentes i høj kvalitet fra den nuværende ransel.dk og gemmes i `site/img`.
   Når det er færdigt, starter en upload automatisk.

## Daglig brug

Ret filer i `site/` og gem dem på `main`. GitHub uploader ændringerne automatisk.
Under fanen **Actions** kan du følge med. Kun ændrede filer uploades.

## Før siden erstatter WordPress

- Tjek siden på ransel.dk/nyt og test kontaktformularen.
- Tag en fuld backup af WordPress (filer og database).
- Sæt derefter `FTP_SERVER_DIR` til rodmappen, fx `/public_html/`.
  Bemærk, at WordPress' egen `index.php` kan have forrang for `index.html`. Den skal flyttes eller slettes.
