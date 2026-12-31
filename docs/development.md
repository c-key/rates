# Entwicklung und Prüfungen

PHP muss nicht installiert sein. Container mit allen Werkzeugen bauen und öffnen (PowerShell):

```powershell
docker build -f docker/Dockerfile --target tools -t rates-tools .
docker run --rm -it -v "${PWD}:/app" -v rates-vendor:/app/vendor rates-tools bash
```

Darin einmal `composer install --no-plugins --no-scripts`, danach:

| Befehl | Prüft |
| --- | --- |
| `composer test` | PHPUnit mit echten Dateien |
| `composer quality:audit` | bekannte Lücken in den Werkzeugen |
| `composer quality:phpstan` | Typen, Level 8 |
| `composer quality:style` | PSR-12, Komplexität bis 10 |
| `composer quality:layers` | Schichten nach `deptrac.yaml` |
| `composer quality:taint` | ungeprüfte Eingaben mit Psalm |
| `composer quality:mutation` | Aussagekraft der Tests, mindestens 85 % |
| `bash tools/smoke.sh` | `.htaccess` und Kopfzeilen, braucht den laufenden Container aus dem [README](../README.md#lokal-starten) |

Die CI führt alles bei jedem Push aus, die Tests mit PHP 8.5 und 8.6. Dazu sucht gitleaks nach Schlüsseln in der Git-Historie. Alles blockiert.

## Regeln

- Code, Kommentare und Commits sind englisch, Doku und Meldungen der Kommandozeile deutsch.
- PHP-Dateien beginnen mit `declare(strict_types=1);`. Klassen sind `final`, Wertobjekte und Dienste `readonly`.
- Kurse bleiben Zeichenketten, keine Gleitkommazahlen.
- „Heute“ kommt als Parameter, damit Tests nicht vom Datum abhängen.
- GitHub Actions sind auf Commit-SHAs festgelegt, Container-Images auf ihren Digest. Dependabot schlägt monatlich Updates vor.
- Die Betreffzeile eines Commits ist ein englischer Imperativ.

## Bewusst weggelassen

| Baustein | Grund |
| --- | --- |
| Router, PSR-7, Monolog, Container für Abhängigkeiten | eine Route, zwei Einstiegspunkte |
| OWASP ZAP | zwei Parameter, keine Anmeldung, keine Schreibzugriffe. Tests und Psalm decken die Eingaben ab. |
| Deployment-Skript | vier Ordner und Dateien ohne Bauschritt |
