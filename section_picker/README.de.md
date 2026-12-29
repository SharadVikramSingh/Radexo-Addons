# Abschnitt-Auswahl (Section Picker)

Beim Klick auf **Block hinzufügen** öffnet sich ein Popup mit Vorschaubild, Titel und kurzem Text statt der einfachen Liste.

## Einen Abschnitt einfügen

Öffnen Sie unter **Struktur** eine Seite.

![Seite im Editiermodus mit der Schaltfläche Block hinzufügen](assets/help/button-de.webp)

1. Klicken Sie auf **Block hinzufügen**, genau dort, wo der neue Abschnitt stehen soll.

Das Popup öffnet sich:

![Popup mit Vorschaubildern aller Abschnitte](assets/help/popup-de.webp)

1. **Suchen**: Tippen Sie einen Teil des Namens.
2. **Gruppen**: Zeigen Sie nur Banner, Texte, Leistungen und so weiter.
3. **Karte**: Ein Klick fügt den Abschnitt ein. Danach füllen Sie wie gewohnt die Felder aus.

Mit der Taste Esc schließen Sie das Popup, ohne etwas einzufügen.

## Bild, Titel und Text ändern

Öffnen Sie **Abschnitt-Auswahl → Abschnitte**.

![Liste aller Abschnitte](assets/help/sections-de.webp)

1. Klicken Sie beim gewünschten Abschnitt auf **bearbeiten**.

![Formular zum Bearbeiten eines Abschnitts](assets/help/edit-de.webp)

- **Titel** und **Kurzer Text**: Leere Felder zeigen den grauen Standardtext.
- **Bild**: ein Bild aus dem Medienpool, am besten 1280 × 800 Pixel.
- **Gruppe**: bestimmt, unter welcher Gruppe der Abschnitt im Popup steht.
- **Eigene Farbe**: für Nummer und Rahmen dieser Karte.
- **Sichtbarkeit**: blendet den Abschnitt im Popup aus.
- **Zurücksetzen**: stellt die Standardwerte wieder her.

## Farben und Aufteilung ändern

Öffnen Sie **Abschnitt-Auswahl → Design**. Die Vorschau oben ändert sich sofort, gespeichert wird erst mit **Speichern**.

![Design-Seite mit Vorschau und Farben](assets/help/design-de.webp)

Hier stellen Sie Farben, Karten pro Reihe, Bildformat, runde Ecken, sichtbare Teile, Texte und die Namen der Gruppen ein.

## Gut zu wissen

- Rechte und Position bleiben wie in REDAXO üblich. Kann das Popup nicht geöffnet werden, erscheint die normale Liste.
- Ausblenden entfernt einen Abschnitt nur aus dem Popup. Wirklich verbieten lässt er sich über die Rollen der Benutzer.
- Das Popup funktioniert für alle Benutzer. Die Einstellungen sehen Administratoren und Benutzer mit dem Recht „Abschnitt-Auswahl: Einstellungen ändern“.
- Für Entwickler: Standardtexte stehen in `defaults.php`, Standardbilder in `assets/previews/<Modul-Key>.webp`.

## Installieren

Ordner `section_picker` nach `redaxo/src/addons/` hochladen, dann im Backend unter **AddOns** auf **installieren** klicken.
