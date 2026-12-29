# REDAXO AddOns

[Deutsch](README.md) · **English**

Six AddOns for [REDAXO](https://redaxo.org/): five make working in the backend easier, one answers visitor questions. Each AddOn works on its own.

> **Use only with permission**, see [License](#license).

| AddOn | What for? | Version | Guide | Download |
|---|---|---|---|---|
| **Chatbot** (`chatbot`) | Answers visitor questions with prepared answers and, if you like, also with AI (Claude, ChatGPT, Gemini, Mistral or others) | 1.0.0 | [Read](chatbot/README.en.md) | [ZIP](downloads/chatbot.zip) |
| **Forms** (`form_builder`) | Build forms by clicking, with file upload, saved messages, email templates and a mail test | 1.2.0 | [Read](form_builder/README.en.md) | [ZIP](downloads/form_builder.zip) |
| **Field Builder** (`field_builder`) | Build your own sections from fields, similar to ACF in WordPress | 1.2.0 | [Read](field_builder/README.en.md) | [ZIP](downloads/field_builder.zip) |
| **Section Picker** (`section_picker`) | A popup with preview images instead of the plain "Add slice" list | 1.1.0 | [Read](section_picker/README.en.md) | [ZIP](downloads/section_picker.zip) |
| **Image View** (`image_view`) | Show images in the backend in normal size, small or not at all | 1.1.0 | [Read](image_view/README.en.md) | [ZIP](downloads/image_view.zip) |
| **AddOn Download** (`addon_zip`) | Download installed AddOns as a ZIP file | 1.1.0 | [Read](addon_zip/README.en.md) | [ZIP](downloads/addon_zip.zip) |

## What it looks like

**Chatbot**: answers with the texts of your own website

![Chatbot on the website](chatbot/assets/help/chat-en.webp)

**Forms**: set up fields, file upload and emails without programming

![Edit a form](form_builder/assets/help/fields-en.webp)

**Field Builder**: build your own sections from 14 field types

![New field group with all field types](field_builder/assets/help/add-en.webp)

**Section Picker**: choose sections by picture

![Popup with preview images](section_picker/assets/help/popup-en.webp)

## Requirements

- REDAXO 5.18 or newer
- PHP 8.1 or newer
- Forms: AddOn **PHPMailer** 2.10 or newer
- Field Builder: AddOn **MForm** 9
- Chatbot: for AI answers your own key (API key) from the chosen provider, otherwise nothing
- AddOn Download: PHP extension **zip**

## Install

1. Download the ZIP file from the table above and unpack it.
2. Upload the folder, for example `form_builder`, to `redaxo/src/addons/`. The name of the folder must not change.
3. Open **AddOns** in the backend and click **install**.

Afterwards the guide with pictures is also in the backend, in the AddOn under **Help**.

## Update

1. Back up the website and the database.
2. Replace the old folder of the AddOn with the new one.
3. Click **reinstall** under **AddOns**. Settings and content are kept.

See the [changelog](CHANGELOG.md) for what is new.

## Questions and bugs

Please open an [issue](https://github.com/SharadVikramSingh/Radexo-Addons/issues) with the versions of REDAXO, PHP and the AddOn. Please do not post passwords or customer data.

## License

**Use only with permission.** You may view the code. To install, use, change or share it you need written permission first. Ask via [redaxoagentur.com](https://redaxoagentur.com/) or open an [issue](https://github.com/SharadVikramSingh/Radexo-Addons/issues). Details: [LICENSE](LICENSE).
