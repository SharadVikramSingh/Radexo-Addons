# REDAXO AddOns

**Deutsch** · [English](README.en.md)

Sechs AddOns für [REDAXO](https://redaxo.org/): fünf machen die Arbeit im Backend einfacher, eines beantwortet Fragen der Besucher. Jedes AddOn funktioniert für sich allein.

> **Nutzung nur mit Erlaubnis**, siehe [Lizenz](#lizenz).

| AddOn | Wofür? | Version | Anleitung | Download |
|---|---|---|---|---|
| **Chatbot** (`chatbot`) | Beantwortet Fragen der Besucher mit fertigen Antworten, auf Wunsch zusätzlich mit KI (Claude, ChatGPT, Gemini, Mistral oder andere) | 1.0.1 | [Lesen](chatbot/README.de.md) | [ZIP](downloads/chatbot.zip) |
| **Formulare** (`form_builder`) | Formulare zusammenklicken, mit Datei-Upload, gespeicherten Nachrichten, E-Mail-Vorlagen und Mail-Test | 1.2.0 | [Lesen](form_builder/README.de.md) | [ZIP](downloads/form_builder.zip) |
| **Field Builder** (`field_builder`) | Eigene Abschnitte aus Feldern zusammenklicken, ähnlich wie ACF in WordPress | 1.2.0 | [Lesen](field_builder/README.de.md) | [ZIP](downloads/field_builder.zip) |
| **Abschnitt-Auswahl** (`section_picker`) | Popup mit Vorschaubildern statt der einfachen Liste bei „Block hinzufügen“ | 1.1.0 | [Lesen](section_picker/README.de.md) | [ZIP](downloads/section_picker.zip) |
| **Bildansicht** (`image_view`) | Bilder im Backend normal, klein oder gar nicht anzeigen | 1.1.0 | [Lesen](image_view/README.de.md) | [ZIP](downloads/image_view.zip) |
| **AddOn-Download** (`addon_zip`) | Installierte AddOns als ZIP-Datei herunterladen | 1.1.0 | [Lesen](addon_zip/README.de.md) | [ZIP](downloads/addon_zip.zip) |

## So sieht es aus

**Chatbot**: antwortet mit den Texten der eigenen Website

![Chatbot auf der Website](chatbot/assets/help/chat-de.webp)

**Formulare**: Felder, Datei-Upload und E-Mails ohne Programmieren einstellen

![Formular bearbeiten](form_builder/assets/help/fields-de.webp)

**Field Builder**: aus 14 Feldtypen eigene Abschnitte bauen

![Neue Feldgruppe mit allen Feldtypen](field_builder/assets/help/add-de.webp)

**Abschnitt-Auswahl**: Abschnitte nach Bild auswählen

![Popup mit Vorschaubildern](section_picker/assets/help/popup-de.webp)

## Voraussetzungen

- REDAXO ab 5.18
- PHP ab 8.1
- Formulare: AddOn **PHPMailer** ab 2.10
- Field Builder: AddOn **MForm** 9
- Chatbot: für KI-Antworten ein eigener Schlüssel (API-Key) beim gewählten Anbieter, sonst nichts
- AddOn-Download: PHP-Erweiterung **zip**

## Installieren

1. ZIP-Datei oben in der Tabelle herunterladen und entpacken.
2. Den Ordner, zum Beispiel `form_builder`, nach `redaxo/src/addons/` hochladen. Der Name des Ordners darf sich nicht ändern.
3. Im Backend **AddOns** öffnen und auf **installieren** klicken.

Die Anleitung mit Bildern finden Sie danach auch im Backend, im AddOn unter **Hilfe**.

## Aktualisieren

1. Sicherung der Website und der Datenbank anlegen.
2. Den alten Ordner des AddOns durch den neuen ersetzen.
3. Unter **AddOns** auf **reinstallieren** klicken. Einstellungen und Inhalte bleiben erhalten.

Was sich geändert hat, steht im [Änderungsverlauf](CHANGELOG.md).

## Fragen und Fehler

Bitte ein [Issue](https://github.com/SharadVikramSingh/Radexo-Addons/issues) anlegen, mit den Versionen von REDAXO, PHP und AddOn. Bitte keine Passwörter oder Kundendaten hineinschreiben.

## Lizenz

**Nutzung nur mit Erlaubnis.** Sie dürfen den Code ansehen. Zum Installieren, Nutzen, Ändern oder Weitergeben brauchen Sie vorher eine schriftliche Erlaubnis. Anfragen über [redaxoagentur.com](https://redaxoagentur.com/) oder als [Issue](https://github.com/SharadVikramSingh/Radexo-Addons/issues). Einzelheiten: [LICENSE](LICENSE).
