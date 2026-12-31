# Architektur, Sicherheit und Datenschutz

```mermaid
flowchart LR
    cron[Cronjob] --> console[bin/console.php] --> ecb[EZB, XML]
    console --> data[(data/2026/12/31.json)]
    client[Aufrufer] --> index[public/index.php] --> data
```

Abruf und Auslieferung sind getrennt. Fällt die EZB aus, liefert die Schnittstelle weiter die gespeicherten Kurse.

## Schichten

| Ordner | Inhalt | Darf nutzen |
| --- | --- | --- |
| `src/Domain` | `Day`, `RateQuery` mit den Regeln für `date` und `symbols` | nichts |
| `src/Application` | `FindRates`, `UpdateRates` und die Ports `RateStore`, `RateSource` | Domain |
| `src/Infrastructure` | Tagesdateien, Abruf und Prüfung der EZB-Daten | Application, Domain |
| `src/Presentation` | HTTP-Antworten, Kommandozeile | Application, Domain |

`public/index.php` und `bin/console.php` verbinden die Schichten. Deptrac prüft die Regeln.

## Entscheidungen

| Entscheidung | Grund |
| --- | --- |
| Eine JSON-Datei je Tag statt SQLite | keine Migration, vorhandene Daten bleiben lesbar. Der gesamte Verlauf seit 1999 dauert im lokalen Container etwa 0,2 Sekunden. |
| Keine Laufzeitpakete, eigener Autoloader | Es gibt eine Route und zwei Parameter. Ohne Pakete muss auf dem Webspace nichts aktualisiert werden. |
| Kurse nur über die Kommandozeile laden | Über das Internet kann niemand einen Import auslösen. |

## Sicherheit

- Nur `public/` ist erreichbar. Die `.htaccess` im Hauptordner sperrt alles, falls die Domain falsch zeigt.
- Ein Datum wird geprüft und aus Zahlen neu zusammengesetzt, bevor es Teil eines Dateipfads wird. Zeiträume enden am 04.01.1999 und heute, deshalb gibt es keine endlosen Abfragen.
- Der Abruf läuft über HTTPS mit Zertifikatsprüfung, ohne Umleitungen, mit 30 Sekunden Wartezeit und höchstens 32 MB. Enthält die XML-Datei einen unerwarteten Wert, speichert der Lauf nichts.
- Dateien entstehen neben dem Ziel und werden dann umbenannt. Eine Anfrage sieht nie eine halbe Datei.
- Fehlermeldungen stehen im PHP-Protokoll, nicht in der Antwort. PHP und seine Version sind nicht erkennbar.
- Jeder Aufrufer darf 60 Anfragen je Minute stellen, danach kommt 429 mit `Retry-After`. Die Zahl steht in `public/index.php`. Bei IPv6 zählt das /64-Netz als ein Aufrufer.
- Kann der Server den Zähler nicht schreiben, antwortet die Schnittstelle ohne Grenze und meldet das im PHP-Protokoll.
- Die Grenze zählt nur `REMOTE_ADDR`. `X-Forwarded-For` kann jeder fälschen. Gegen Angriffe von vielen Adressen hilft nur der Hoster.

## Datenschutz

Die Anwendung setzt keine Cookies und speichert keine IP-Adressen im Klartext.

Für die Anfragegrenze legt sie je Minute und Aufrufer eine Datei unter `data/limits/` an. Der Name ist ein Hash der IP-Adresse mit einem Zufallsschlüssel, die Dateigröße ist die Zahl der Anfragen. Solange der Schlüssel existiert, ist der Hash ein pseudonymes personenbezogenes Datum. Beides löscht die erste Anfrage ab der übernächsten Minute. Ohne weitere Anfragen bleibt es liegen.

Zur EZB gehen nur die Abrufe des Servers, keine Daten der Aufrufer. Das Zugriffsprotokoll des Webservers führt der Hoster. Speicherdauer und Kürzung der IP-Adressen stellst du dort ein.
