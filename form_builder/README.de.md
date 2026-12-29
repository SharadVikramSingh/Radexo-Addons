# Formulare (Form Builder)

Formulare zusammenklicken, wie mit Contact Form 7 in WordPress: mit Datei-Upload, gespeicherten Nachrichten und Mail-Test.

## 1. Formular anlegen

Öffnen Sie **Formulare → Formulare**.

![Liste der Formulare](assets/help/list-de.webp)

1. Starten Sie mit einer Vorlage, zum Beispiel **Neues Kontaktformular**.
2. Diesen Code können Sie in jeden Text schreiben, um das Formular dort zu zeigen.
3. **Bearbeiten** öffnet ein vorhandenes Formular.

## 2. Felder einstellen

![Felder eines Formulars, der Datei-Upload ist geöffnet](assets/help/fields-de.webp)

1. Ein Klick auf den Namen öffnet und schließt das Feld.
2. **Erlaubte Dateitypen** beim Datei-Upload, mit Komma getrennt.
3. **MB pro Datei**: höchste Größe einer Datei.
4. **Anzahl Dateien**, die ein Besucher senden darf.
5. **Feld hinzufügen** zeigt alle Feldtypen.

## 3. E-Mail und Bestätigung

![Einstellungen für E-Mail und Bestätigung](assets/help/email-de.webp)

6. **Platzhalter**: Ein Klick fügt ihn ein. `[all]` steht für alle ausgefüllten Felder.
7. **Empfänger**: An diese Adresse gehen die Nachrichten.
8. **E-Mail-Vorlage**: Design der E-Mail.
9. **Danke-Seite**: öffnet sich nach dem Absenden. Ohne Seite erscheint der Text darunter.
10. **Bestätigung**: Der Besucher erhält selbst eine E-Mail. Dafür braucht das Formular ein Feld vom Typ „E-Mail“.

Klicken Sie am Ende auf **Speichern**.

## 4. Formular auf einer Seite zeigen

Öffnen Sie eine Seite, klicken Sie auf **Block hinzufügen** und wählen Sie **Formular / Form**.

![Formular als Block hinzufügen](assets/help/slice-de.webp)

1. Wählen Sie das Formular und klicken Sie auf **Block hinzufügen**.

So sehen es die Besucher:

![Formular auf der Website](assets/help/website-de.webp)

Senden Sie das Formular einmal selbst ab und sehen Sie unter **Nachrichten** nach.

## Nachrichten lesen

![Liste der Nachrichten](assets/help/messages-de.webp)

1. **Status der E-Mail**: gesendet, fehlgeschlagen oder Spam.
2. **Öffnen** zeigt die ganze Nachricht und ihre Dateien.
3. **CSV** speichert die Nachrichten für Excel.

## Die E-Mail kommt nicht an?

Jede Nachricht wird gespeichert, bevor die E-Mail gesendet wird. Nichts geht verloren.

![Fehlgeschlagene Nachricht mit Grund](assets/help/failed-de.webp)

1. Öffnen Sie die Nachricht. Dort steht der Grund. Korrigieren Sie die Einstellungen und klicken Sie auf **E-Mail erneut senden**.

**Prüfen & testen** zeigt, ob alles richtig eingestellt ist:

![Seite Prüfen und testen](assets/help/check-de.webp)

1. Geben Sie Ihre Adresse ein.
2. Klicken Sie auf **Test-E-Mail senden**. Falls etwas nicht stimmt, steht dort der genaue Grund.

- „Could not authenticate“ bedeutet: Benutzername oder Passwort in PHPMailer ist falsch.
- Steht der Status auf „gesendet“, aber nichts kommt an: Sehen Sie im Spam-Ordner nach. Die Absenderadresse in PHPMailer sollte zu Ihrer Domain gehören.

## E-Mail-Vorlagen

![Liste der E-Mail-Vorlagen](assets/help/templates-de.webp)

1. **Neue Vorlage** legt ein eigenes Design an.
2. **Bearbeiten** ändert ein vorhandenes.

![Vorlage bearbeiten mit Vorschau](assets/help/template-de.webp)

1. **Design** wählen.
2. **Logo** und seine Breite. PNG, JPG oder GIF verwenden, viele Mailprogramme zeigen SVG und WebP nicht an.
3. **Farben** wählen.
4. Die **Vorschau** ändert sich beim Tippen.

**Eigenes HTML**: `[content]` ist der Platz für den Text der E-Mail und Pflicht. Außerdem möglich: `[logo]`, `[header]`, `[footer]`, `[accent]`, `[background]`, `[site]` und alle Felder des Formulars.

## Datei-Upload

- Dateitypen, Größe und Anzahl legen Sie für jedes Feld fest.
- Zusätzlich gelten immer die Grenzen Ihres Hostings. **Prüfen & testen** zeigt sie an.
- Dateien liegen in `redaxo/data/addons/form_builder/files` und sind von außen nicht erreichbar. Der Typ wird auch am Inhalt geprüft.
- Sind alle Dateien zusammen größer als 15 MB, bleiben sie im Backend und die E-Mail weist darauf hin, weil viele Mailserver größere E-Mails ablehnen.

## Spamschutz

Verstecktes Feld, Zeitprüfung und höchstens 30 Nachrichten pro Stunde und Besucher. Ohne Cookies und ohne externen Dienst. Verdächtige Nachrichten bleiben mit dem Status „Spam“ gespeichert, werden aber nicht gesendet.

## Gut zu wissen

- Die Texte für Besucher erscheinen je nach Seite auf Deutsch oder Englisch. Für eine zweite Sprache das Formular duplizieren und die Bezeichnungen übersetzen.
- Benutzer ohne Admin-Rechte können Nachrichten lesen, wenn ihre Rolle das Recht „Formulare: Nachrichten lesen“ hat.
- Für Entwickler: `echo form_builder::html('kurzname');` Das Browser-Ereignis `form_builder:sent` eignet sich für Statistiken.
- Farben: `--form-accent`, `--form-border`, `--form-error` oder `--form-text` für `.form-builder` im eigenen Stylesheet setzen.
- Beim Entfernen des AddOns bleiben die Tabellen `rex_form_builder` und `rex_form_builder_message` sowie die Dateien erhalten, damit keine Nachricht versehentlich verloren geht.

## Installieren

Benötigt wird das AddOn **PHPMailer**, darin tragen Sie die Zugangsdaten Ihres Mail-Servers ein. Ordner `form_builder` nach `redaxo/src/addons/` hochladen, dann im Backend unter **AddOns** auf **installieren** klicken.
