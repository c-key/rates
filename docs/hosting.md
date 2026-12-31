# Installation und Betrieb

Der Hoster braucht PHP ab 8.5 mit `xmlreader` und `openssl`, `allow_url_fopen`, Apache mit `mod_rewrite` und `mod_headers` und einen Cronjob, der PHP-Skripte startet.

## Neu einrichten

1. `.htaccess`, `bin/`, `public/` und `src/` in einen Ordner auf dem Webspace laden. Composer ist dort nicht nötig.
2. Die Domain auf den Ordner `public/` legen.
3. `php bin/console.php update history` einmal ausführen. Das legt etwa 7.200 Dateien unter `data/` an und dauert wenige Sekunden. Ohne Shell einen Cronjob dafür anlegen und danach wieder löschen.
4. Täglichen Cronjob einrichten, z. B. um 17:30 Uhr:

   ```
   30 17 * * * /pfad/zu/php /pfad/zu/rates/bin/console.php update
   ```

   Über das Internet lässt sich das Update nicht starten. Von Hand geht es mit demselben Befehl in der Shell.

PHP muss auf dem Webspace in `data/` schreiben dürfen, auch bei Webanfragen. Dort liegt der Zähler für die Anfragegrenze.

Bei einem Fehler endet der Befehl mit Code 1 und einer Meldung auf der Fehlerausgabe. Gespeicherte Kurse bleiben dann, wie sie sind.

## Von der alten Fassung umsteigen

1. Neu einrichten wie oben, zuerst neben der alten Fassung.
2. Vorhandene Tagesdateien sind verwendbar: Der Inhalt des alten Ordners `Rates/` kann nach `data/` umziehen. Einfacher ist `update history`.
3. Antworten vergleichen, dann die Domain umstellen.
4. Den alten Cronjob und `rates.php` löschen. Jeder konnte damit über das Internet den vollen Import starten.

Gültige Anfragen liefern dieselben Antworten wie vorher. Anders ist:

| Anfrage | Vorher | Jetzt |
| --- | --- | --- |
| unlesbares `date`, z. B. `abc` | Kurse von heute | 400 |
| unmögliches Datum, z. B. `2026-99-99` | 500 | 400 |
| Beginn nach Ende | leeres Ergebnis | 400 |
| kein Treffer | `"rates":[]` | `"rates":{}` |
| `symbols=usd` | kein Treffer | wie `USD` |
| mehr als 60 Anfragen je Minute | Antwort | 429 |
| Aufruf über `http://` | Antwort | Umleitung auf `https://` |
| Tagesdateien unter `/Rates/…` | abrufbar | nicht mehr öffentlich |

## Prüfen

- `https://<domain>/?symbols=USD` liefert das Datum von heute.
- `https://<domain>/.user.ini` und `https://<domain>/rates.php` liefern 404.
- Nach 60 Anfragen in einer Minute kommt 429, von einem zweiten Anschluss aus aber weiter 200. Kommt auch dort 429, sieht PHP hinter einem Proxy nur dessen Adresse. Dann muss der Hoster die echte Adresse in `REMOTE_ADDR` eintragen.
- [SSL Labs](https://www.ssllabs.com/ssltest/) prüft TLS. Dort „Do not show the results on the boards“ ankreuzen. TLS 1.2 und 1.3 stellt der Hoster ein, HSTS setzt `public/.htaccess`.

## Sichern

Nicht nötig. `update history` stellt alle Kurse wieder her.
