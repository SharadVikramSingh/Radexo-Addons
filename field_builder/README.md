# Field Builder

Eigene Abschnitte aus Feldern zusammenklicken, wie mit ACF in WordPress.

## 1. Feldgruppe anlegen

Öffnen Sie **Field Builder → Feldgruppen**.

![Liste der Feldgruppen](assets/help/list-de.webp)

1. **Neue Feldgruppe** legt einen neuen Abschnitt an.
2. **Bearbeiten** öffnet einen vorhandenen, **Duplizieren** kopiert ihn.

![Neue Feldgruppe mit allen Feldtypen](assets/help/add-de.webp)

1. **Titel** eingeben. So heißt der Abschnitt später unter „Block hinzufügen“. Der Kurzname wird automatisch ausgefüllt.
2. **Feld hinzufügen** anklicken und einen Feldtyp wählen.

## 2. Felder einstellen

![Geöffnetes Feld mit seinen Einstellungen](assets/help/field-de.webp)

1. Ein Klick auf den Namen öffnet und schließt das Feld.
2. **Bezeichnung**: steht im Formular über dem Feld.
3. **Kurzname**: wird im Code genutzt. Später möglichst nicht mehr ändern, sonst wird der gespeicherte Inhalt nicht mehr angezeigt.
4. **Pflichtfeld**: Das Feld muss ausgefüllt werden.
5. Mit den Symbolen verschieben, duplizieren oder entfernen Sie das Feld. Ziehen am Griff links geht auch.

**Wiederholung** ist ein besonderes Feld: Es enthält eigene Felder, die Redakteure beliebig oft hinzufügen, zum Beispiel für Personen oder Karten.

## 3. Ausgabe und Speichern

![Ausgabe-Code und Speichern](assets/help/output-de.webp)

6. **Ausgabe-Code automatisch erstellen**: Lassen Sie das Häkchen gesetzt, wenn Sie keinen eigenen Code schreiben möchten.
7. Ohne Häkchen schreiben Sie hier Ihr eigenes HTML.
8. **Speichern** legt den Abschnitt (Modul) an oder aktualisiert ihn.

## 4. Auf einer Seite verwenden

Öffnen Sie eine Seite, klicken Sie auf **Block hinzufügen** und wählen Sie den Abschnitt. Füllen Sie die Felder aus und speichern Sie mit **Block hinzufügen**.

![Eingabeformular des Abschnitts](assets/help/slice-de.webp)

So sieht das Beispiel „Team“ auf der Website aus:

![Beispiel Team auf der Website](assets/help/website-de.webp)

## Eigene Ausgabe schreiben

Sie können das HTML auch direkt im Modul (**Module**) ändern. An beiden Stellen steht immer derselbe Code. Nur die erste und die letzte Zeile des Moduls müssen bleiben.

![Code im Modul](assets/help/module-de.webp)

Diese Funktionen gibt es:

| Funktion | Ergebnis |
|---|---|
| `the_field('name')` | Gibt ein Feld aus. Text wird maskiert, Bilder werden zu `<img>`. |
| `the_field('name', '<h2>', '</h2>')` | Gibt das Feld mit HTML darum aus, oder gar nichts, wenn das Feld leer ist |
| `get_field('name')` | Liefert den Wert, zum Beispiel für `if (...)` |
| `have_rows('name')` und `the_row()` | Eine Wiederholung durchlaufen |
| `the_sub_field('name')`, `get_sub_field('name')` | Feld in einer Wiederholung |

```php
<h2><?php the_field('title') ?></h2>

<?php while (have_rows('cards')): the_row(); ?>
    <h3><?php the_sub_field('title') ?></h3>
    <?php the_sub_field('image') ?>
<?php endwhile; ?>
```

Bilder und Dateien liefern mit `get_field()` ein Array: `url`, `alt`, `title`, `filename`, `width`, `height`, `size`. Eine Galerie ist eine Liste davon. Links liefern die fertige Adresse.

Die Funktionen gelten nur in Abschnitten des Field Builders. Wird das AddOn abgeschaltet, bleiben diese Abschnitte leer, der Rest der Seite läuft weiter.

## Von lokal nach live

![Export und Import](assets/help/transfer-de.webp)

1. Lokal unter **Export / Import** die Gruppen anhaken und auf **Export** klicken.
2. Auf der Live-Website dieselbe Seite öffnen, die Datei wählen und auf **Import** klicken.

Seiteninhalte sind nicht enthalten. Importieren Sie nur Dateien, denen Sie vertrauen.

## Installieren

Benötigt wird das AddOn **MForm 9**. Ordner `field_builder` nach `redaxo/src/addons/` hochladen, dann im Backend unter **AddOns** auf **installieren** klicken.
