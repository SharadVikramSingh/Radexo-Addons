# Bildansicht (Image View)

Zeigt Bilder im REDAXO-Backend normal, klein oder gar nicht. So bleiben lange Seiten beim Bearbeiten übersichtlich. Die Website selbst ändert sich nicht.

## Ansicht umschalten

Unten rechts im Backend gibt es einen Schalter mit drei Möglichkeiten.

**Normal**: Bilder in voller Größe

![Seite mit großen Bildern](assets/help/normal-de.webp)

**Klein**: Bilder als kleine Vorschau

![Dieselbe Seite mit kleinen Bildern](assets/help/small-de.webp)

**Ausblenden**: keine Bilder, nur Text

![Dieselbe Seite ohne Bilder](assets/help/hide-de.webp)

Ihr Browser merkt sich die Wahl. Andere Benutzer sind davon nicht betroffen.

## Einstellungen

Öffnen Sie **Bildansicht → Einstellungen** (nur für Administratoren).

![Einstellungen der Bildansicht](assets/help/settings-de.webp)

1. **Startansicht**: gilt für alle, die noch nicht selbst umgeschaltet haben.
2. **Größe der kleinen Bilder**: zwischen 40 und 400 Pixel.
3. **Wo soll es gelten?**: beim Bearbeiten von Inhalten, im Medienpool oder auf allen anderen Backend-Seiten.

Klicken Sie danach auf **Speichern**.

## Fehlt ein Bild?

- Schalten Sie unten rechts auf **Normal**.
- Fehlt der Schalter, ist die Seite unter **Wo soll es gelten?** nicht angehakt.

## Installieren

Ordner `image_view` nach `redaxo/src/addons/` hochladen, dann im Backend unter **AddOns** auf **installieren** klicken.
