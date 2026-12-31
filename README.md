# Rates

Liefert die Euro-Referenzkurse der Europäischen Zentralbank (EZB) seit 1999 als JSON. Läuft auf normalem PHP-Webspace, ohne Datenbank und ohne fremde Pakete.

```
GET /?date=2026-12-30..2026-12-31&symbols=USD,CHF
```

```json
{"base":"EUR","start_date":"2026-12-30","end_date":"2026-12-31","rates":{"2026-12-30":{"USD":"1.0610","CHF":"0.9215"},"2026-12-31":{"USD":"1.0585","CHF":"0.9209"}}}
```

Die Kurse im Beispiel sind erfunden.

## Schnittstelle

| Parameter | Wert | Bedeutung |
| --- | --- | --- |
| `date` | fehlt | heute |
| | `2026-12-01..2026-12-31` | Zeitraum |
| | `2026-12-31..2026-12-31` | ein Tag |
| | `2026-12-01` | Zeitraum von diesem Tag bis heute |
| `symbols` | `USD,CHF` | nur diese Währungen, sonst alle |

- Die Kurse sind Zeichenketten, damit keine Nachkommastelle verloren geht. „Heute“ gilt nach UTC.
- An Wochenenden und Feiertagen gibt es keine Kurse. Hat der erste Tag keine, stehen dort die letzten davor. Bei einem Zeitraum tragen sie ihr eigenes Datum, bei einem einzelnen Tag bleibt `date` der angefragte Tag.
- Fehler kommen als `{"error":"…"}` mit Status 400 (ungültige Angabe), 405 (nicht `GET` oder `HEAD`), 429 (mehr als 60 Anfragen je Minute) oder 500. Bei 429 nennt `Retry-After` die Wartezeit in Sekunden.
- Antworten dürfen 5 Minuten zwischengespeichert werden. Mit `If-None-Match` kommt 304, wenn sich nichts geändert hat.

## Kurse laden

```sh
php bin/console.php update history   # einmalig, alle Kurse seit 1999
php bin/console.php update           # täglich per Cronjob, die letzten 90 Tage
```

Der tägliche Lauf liest 90 Tage, damit ausgefallene Läufe keine Lücken lassen. Er schreibt nur geänderte Tage.

## Lokal starten

Voraussetzung ist Docker. Die Schnittstelle läuft danach auf http://127.0.0.1:8113.

```sh
docker compose -f docker/compose.yml up -d --build
docker compose -f docker/compose.yml exec -u www-data web php bin/console.php update
```

## Dokumentation

- [Installation und Betrieb](docs/hosting.md)
- [Architektur, Sicherheit und Datenschutz](docs/architecture.md)
- [Entwicklung und Prüfungen](docs/development.md)

## Quelle der Kurse

Die Kurse stammen von der [EZB](https://www.ecb.europa.eu/stats/policy_and_exchange_rates/euro_reference_exchange_rates/html/index.en.html). Sie veröffentlicht sie an Bankarbeitstagen gegen 16 Uhr und nur zur Information, nicht für Transaktionen.

## Lizenz

MIT, siehe [LICENSE](LICENSE). Sie gilt für den Code, nicht für die Kurse.
