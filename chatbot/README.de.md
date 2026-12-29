# Chatbot

Beantwortet Fragen der Besucher in einem Chat-Fenster auf der Website. Zuerst mit Ihren fertigen Antworten, auf Wunsch zusätzlich mit KI. Ohne KI kostet der Chatbot nichts und sendet nichts an andere Firmen.

![Chatbot auf der Website](assets/help/chat-de.webp)

## In drei Schritten starten

1. **Chatbot** öffnen. Beim ersten Mal sieht er Ihre Website selbst durch und legt Fragen mit Antworten an. Bitte lesen Sie die Liste kurz durch.
2. **Chatbot → Einstellungen**: Kontaktseite prüfen, Farben und Texte anpassen.
3. Häkchen bei **Chatbot auf der Website zeigen** setzen und speichern.

## Was macht der Chatbot auf einer neuen Website?

- **Ohne KI**: Er kopiert Fragen mit Antworten, die schon auf Ihren Seiten stehen, zum Beispiel aus FAQ-Bereichen, und findet die Kontaktseite. Das ist kostenlos, nichts wird verschickt.
- **Mit KI**: Klicken Sie unter **Antworten** auf **KI Fragen schreiben lassen**. Die KI liest die gewählten Seiten und schreibt bis zu fünf Vorschläge je Seite. Besucher sehen sie erst nach Ihrer Freigabe. Jede Seite ist eine bezahlte Anfrage.
- Danach antwortet der Chatbot nur mit Ihren Antworten und, wenn eingeschaltet, mit KI-Antworten aus den Texten dieser Website. Zu anderen Themen zeigt er die Kontaktmöglichkeiten.
- Gelesen werden Inhalte aus den Blöcken öffentlicher Seiten. Texte, die nur im Template oder in eigenen Datenbank-Tabellen stehen, zum Beispiel News oder Produkte, liest er nicht. Legen Sie dazu eigene Antworten an.

## Antworten

![Liste der Antworten](assets/help/answers-de.webp)

1. **Neue Antwort** anlegen.
2. **Fragen aus der Website übernehmen**: findet Fragen mit Antworten, die noch fehlen.
3. **Ausprobieren**: Geben Sie eine Frage ein und sehen Sie, was der Chatbot antwortet.
4. **Aktiv**: Antwort ein- oder ausschalten.

![Eine Antwort bearbeiten](assets/help/answer-de.webp)

1. **Frage**: so, wie Besucher sie stellen.
2. **Andere Formulierungen und Stichwörter**: je mehr, desto besser wird die Antwort gefunden. Kleine Tippfehler erkennt der Chatbot selbst.
3. **Antwort**: kurz halten. `**fett**`, Listen mit `- ` und Links sind möglich. `[Kontakt](11)` verweist auf die Seite mit der ID 11.
4. **Am Anfang des Chats**: höchstens vier Fragen je Sprache erscheinen als Schaltflächen.

So entscheidet der Chatbot:

- Passt eine Antwort sicher, wird sie gezeigt.
- Kommen mehrere infrage, wählen Besucher selbst. Haben sie der KI schon zugestimmt, antwortet diese gleich.
- Passt nichts, bietet er Kontaktseite und WhatsApp an, oder die KI, wenn sie eingeschaltet ist.

## Fragen der Besucher

![Fragen der Besucher](assets/help/questions-de.webp)

Hier sehen Sie, was noch fehlt. Mit **Antwort anlegen** (1) wird aus einer Frage eine neue Antwort.

## Einstellungen

![Einstellungen](assets/help/settings-de.webp)

1. Chatbot ein- oder ausschalten.
2. Farben passend zur Website.
3. **Abstand von unten**: größer wählen, wenn dort schon eine andere Schaltfläche sitzt.
4. **Kontaktseite** und **WhatsApp-Nummer** für Fragen ohne Antwort.

Tipp: Ein Link mit dem Ziel `#chat` öffnet das Chat-Fenster, zum Beispiel aus einem Button.

## KI-Antworten (freiwillig)

Sie wählen, welche KI antwortet:

| Auswahl | Firma | Schlüssel anlegen |
|---|---|---|
| Claude | Anthropic, USA | [platform.claude.com](https://platform.claude.com/) |
| ChatGPT | OpenAI, USA | [platform.openai.com](https://platform.openai.com/api-keys) |
| Gemini | Google, USA | [aistudio.google.com](https://aistudio.google.com/apikey) |
| Mistral | Mistral AI, Frankreich | [console.mistral.ai](https://console.mistral.ai/) |
| Anderer Anbieter | jede „OpenAI-kompatible“ Schnittstelle, auch ein eigener Server | beim Anbieter |

![KI einschalten](assets/help/ai-de.webp)

1. **KI-Antworten einschalten** ankreuzen.
2. **Anbieter** wählen.
3. **Schlüssel (API-Key)** einfügen. Sie erstellen ihn in Ihrem Konto beim Anbieter. Setzen Sie dort auch ein Ausgabenlimit, wenn es angeboten wird.
4. **Modell** wählen und speichern. Der Chatbot prüft den Schlüssel und lädt die Liste der Modelle.

Gut zu wissen:

- Ein Abo wie ChatGPT Plus reicht in der Regel nicht. Die Schnittstelle wird extra abgerechnet, die Preise sind auf der Seite verlinkt.
- Sie können jederzeit wechseln. Jeder Anbieter behält seinen eigenen Schlüssel, und Besucher werden neu gefragt.
- Die KI wird nur gefragt, wenn keine fertige Antwort passt **und** der Besucher zustimmt. Er sieht vorher den Namen der Firma.
- Sie bekommt die Frage, die letzten Nachrichten des Chats und passende Texte öffentlicher Seiten und soll nichts anderes verwenden. Trotzdem sind Fehler möglich. KI-Antworten sind gekennzeichnet und stehen unter **Fragen der Besucher**.
- Gemini: Beim kostenlosen Zugang verwendet Google die Fragen für eigene Produkte. Nehmen Sie für eine öffentliche Website den bezahlten Zugang.
- Claude: Lehnt das Modell eine harmlose Frage irrtümlich ab, antwortet bei Opus und Sonnet automatisch ein zweites Modell. Bei Opus 5.6 speichert Anthropic Anfragen 30 Tage.
- Kommt nach 25 Sekunden keine Antwort, sieht der Besucher die Kontaktmöglichkeiten. Ist ein Modell oft langsam oder überlastet, wählen Sie ein kleineres. Den Grund zeigt die Seite **KI**.
- Das Tageslimit schützt vor hohen Kosten.

## Datenschutz

- Keine Cookies. Der Verlauf liegt nur im geöffneten Browser-Tab (sessionStorage) und erst, wenn jemand den Chat benutzt.
- Gespeichert werden Frage, Sprache, Zeit und Ergebnis, bei KI auch die Antwort. Gelöscht wird nach der Zahl der Tage in den Einstellungen.
- IP-Adressen werden nicht gespeichert, nur ein verschlüsselter Code gegen Missbrauch. Er wird nach einem Tag bei der nächsten Aufräumung entfernt.
- Ergänzen Sie den Chatbot in Ihrer Datenschutzerklärung, mit KI auch die gewählte Firma und ihr Land als Empfänger. Lassen Sie den Text im Zweifel rechtlich prüfen.

## Der Chatbot erscheint nicht?

- Ist er in den **Einstellungen** eingeschaltet?
- Das Template muss mit `</body>` enden.
- Browser-Cache leeren, bei Aufruf nach einem Update die Seite neu laden.

## Installieren

Ordner `chatbot` nach `redaxo/src/addons/` hochladen, dann im Backend unter **AddOns** auf **installieren** klicken.

Beim Deinstallieren werden Einstellungen und Schlüssel gelöscht. Antworten und Fragen bleiben in den Tabellen `rex_chatbot_answer` und `rex_chatbot_question`, damit nichts aus Versehen verloren geht.
