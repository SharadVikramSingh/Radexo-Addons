# AddOn-Download

Lädt installierte AddOns als ZIP-Datei herunter, zum Beispiel um sie auf einer anderen Website zu nutzen. Nur für Administratoren.

## AddOns herunterladen

Öffnen Sie **AddOn-Download**.

![Liste aller AddOns mit Download-Schaltflächen](assets/help/list-de.webp)

1. **Ein AddOn**: Klicken Sie in der Zeile auf **ZIP herunterladen**.
2. **Mehrere AddOns**: Setzen Sie die Häkchen.
3. Klicken Sie dann auf **Ausgewählte als ein ZIP herunterladen**.

## Auf einer anderen Website installieren

1. ZIP-Datei auf dem Computer entpacken. Sie erhalten einen Ordner, zum Beispiel `form_builder`.
2. Den ganzen Ordner per FTP oder mit dem Dateimanager des Hostings nach `redaxo/src/addons/` hochladen. Richtig ist `redaxo/src/addons/form_builder/package.yml`, nicht `form_builder/form_builder/package.yml`.
3. Im Backend der anderen Website **AddOns** öffnen:

![Seite AddOns im Backend](assets/help/install-de.webp)

1. **Neues AddOn**: auf **installieren** klicken. Im Bild ist `cronjob` noch nicht installiert.
2. **Neue Version** eines vorhandenen AddOns: alten Ordner ersetzen und auf **reinstallieren** klicken.

## Was ist im ZIP?

- Enthalten ist der Ordner des AddOns samt Plugins.
- Nicht enthalten sind Einstellungen, Datenbank-Inhalte und Dateien aus `redaxo/data`.

## AddOn erscheint nicht in der Liste?

- Prüfen Sie den Ordner: `package.yml` muss direkt im Ordner des AddOns liegen.
- Der Ordner muss genauso heißen wie das AddOn, zum Beispiel `field_builder`.
- Kommt beim Installieren eine Meldung, fehlt meist ein anderes AddOn oder eine neuere REDAXO- oder PHP-Version. Die Meldung nennt den Grund.

## Installieren

Ordner `addon_zip` nach `redaxo/src/addons/` hochladen, dann im Backend unter **AddOns** auf **installieren** klicken.
