# Product CSV Preflight – deutsche Kurzanleitung

**Vorabversion 0.1.3:** Synthetische Analysatests, ausgewählte Prüfungen gegen den echten WooCommerce-Importer und offizieller Plugin Check abgeschlossen. Die umfassende WooCommerce-Integration bleibt ungeprüft.

## Zweck

Produktdateien vor dem WooCommerce-Import auf typische Fehler untersuchen: doppelte Artikelnummern, ungültige Preise, fehlende Varianten-Eltern und widersprüchliche Angaben. Es werden keine Produkte importiert oder geändert.

## Installation und Bedienung

1. `nakaryu-product-csv-preflight-0.1.3.zip` unter [Releases](https://github.com/harukyu/wc-product-csv-preflight/releases/tag/v0.1.3) laden oder mit `python3 tools/package.py` selbst bauen.
2. Auf einer Entwicklungsinstallation als Plugin hochladen und aktivieren.
3. **Werkzeuge → Product CSV Preflight** öffnen, CSV und Trennzeichen wählen und prüfen.

Benötigt die Berechtigung `manage_woocommerce`, die WooCommerce üblicherweise Administratoren und Shop-Managern erteilt. Vorgesehene Mindestversionen: WordPress 6.0 und PHP 7.4. Die Oberfläche ist englisch.

## Format

UTF-8 mit englischen Spaltennamen des eingebauten WooCommerce-Importers, etwa `SKU`, `Name`, `Type`, `Parent`, `Regular price`, `Sale price` und `GTIN, UPC, EAN, or ISBN`. Mindestens eine der Spalten SKU, ID, Name oder `GTIN, UPC, EAN, or ISBN` muss vorkommen. Eigene Spaltenzuordnungen und deutsche Spaltennamen werden nicht automatisch erkannt. Komma, Semikolon oder Tab sind auswählbar. Preise brauchen einen Dezimalpunkt ohne Währungssymbol.

Varianten verweisen mit einer Artikelnummer oder `id:123` auf ihr Elternprodukt. Ein Verweis außerhalb der Datei wird nur als Warnung gemeldet: Das Produkt könnte bereits im Shop bestehen. Der Shop wird nicht abgefragt.

Die Spalte `Published` akzeptiert `1` (veröffentlicht), `0` (privat), `-1` (Entwurf), `2` (Prüfung ausstehend) sowie `true`/`false` (veröffentlicht/Entwurf, ohne Beachtung der Großschreibung).

WooCommerce 11.2+ kann bei leerer ID und SKU eine zugeordnete globale Produktkennung verwenden, wenn **bestehende Produkte aktualisieren** gewählt wurde. Ab 11.4 wird die exportierte Spaltenüberschrift standardmäßig zugeordnet; davor muss die Zuordnung im Importdialog geprüft werden. Der Preflight erkennt diese Überschrift und meldet exakt doppelte nichtleere Kennungen, prüft aber weder deren Format noch den Importmodus oder vorhandene Shopprodukte. Bei komma-getrennten Dateien muss die Überschrift wegen ihrer Kommas in Anführungszeichen stehen; führende Nullen erhalten.

## Ergebnis

- Fehler müssen anhand der Quelldatei geklärt werden.
- Warnungen können bei Teilaktualisierungen beabsichtigt sein.
- Datensatznummern zählen den Kopf als 1. Bei mehrzeiligen Feldern sind sie keine Editor-Zeilennummern.
- Artikelnummern, Namen und andere Produktwerte erscheinen nicht im Bericht.
- Nur die ersten 200 Befunde werden angezeigt; die Gesamtzahlen berücksichtigen alle Befunde.
- Maximal 5 MiB, 10.000 Datensätze, 256 Spalten und 100.000 Zellen.

Ein leerer Fehlerbericht garantiert keinen erfolgreichen Import. Attribute, Bilder, Shopbestand, Datumsangaben und Erweiterungsspalten werden nicht geprüft. Ein vollständig eingelesener Bericht beschreibt nur den unterstützten Prüfumfang.

## Ohne WordPress

```sh
php bin/preflight.php products.csv
php bin/preflight.php products.csv semicolon
wp nakaryu csv preflight products.csv
```

Die eigenständige Variante benötigt nur PHP. Rückgabecodes: 0 ohne Befund, 1 Warnungen, 2 Fehlerbefunde, 3 Eingabefehler.

Im Backend wird die Datei an euren eigenen WordPress-Server übertragen und nur aus der temporären PHP-Datei gelesen. Das Plugin speichert keine Kopie und sendet nichts an Nakaryu. Andere Serverkomponenten können eigene Protokolle führen.

Entwickelt von [Nakaryu GmbH](https://nakaryu.de), unabhängig von den Verkaufsplugins. GPL-2.0-or-later.
