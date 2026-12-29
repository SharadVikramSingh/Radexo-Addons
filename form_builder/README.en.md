# Forms (Form Builder)

Build forms by clicking, like Contact Form 7 in WordPress: with file upload, saved messages and a mail test.

## 1. Create a form

Open **Forms → Forms**.

![List of forms](assets/help/list-en.webp)

1. Start with a template, for example **New contact form**.
2. Write this code into any text to show the form there.
3. **Edit** opens an existing form.

## 2. Set up the fields

![Fields of a form, the file upload is open](assets/help/fields-en.webp)

1. A click on the name opens and closes the field.
2. **Allowed file types** of the file upload, separated by commas.
3. **MB per file**: the biggest size of one file.
4. **Number of files** a visitor may send.
5. **Add field** shows all field types.

## 3. Email and confirmation

![Settings for email and confirmation](assets/help/email-en.webp)

6. **Placeholders**: one click inserts them. `[all]` stands for all filled-in fields.
7. **Send to**: the messages go to this address.
8. **Email template**: the design of the email.
9. **Thank-you page**: opens after sending. Without a page the text below appears.
10. **Confirmation**: the visitor gets an email too. The form needs a field of the type "Email" for this.

Click **Save** at the end.

## 4. Show the form on a page

Open a page, click **Add slice** and choose **Formular / Form**.

![Add a form as a slice](assets/help/slice-en.webp)

1. Choose the form and click **Add slice**.

This is what visitors see:

![Form on the website](assets/help/website-en.webp)

Send the form once yourself and look under **Messages**.

## Read messages

![List of messages](assets/help/messages-en.webp)

1. **Status of the email**: sent, failed or spam.
2. **Open** shows the whole message and its files.
3. **CSV** saves the messages for Excel.

## The email does not arrive?

Every message is saved before the email is sent. Nothing gets lost.

![Failed message with the reason](assets/help/failed-en.webp)

1. Open the message. The reason is shown there. Fix the settings and click **Send email again**.

**Check & test** shows whether everything is set up correctly:

![Check and test page](assets/help/check-en.webp)

1. Enter your address.
2. Click **Send test email**. If something is wrong, the exact reason is shown there.

- "Could not authenticate" means: the user name or password in PHPMailer is wrong.
- If the status is "sent" but nothing arrives, look in the spam folder. The sender address in PHPMailer should belong to your domain.

## Email templates

![List of email templates](assets/help/templates-en.webp)

1. **New template** creates a design of your own.
2. **Edit** changes an existing one.

![Edit a template with preview](assets/help/template-en.webp)

1. Choose a **Design**.
2. **Logo** and its width. Use PNG, JPG or GIF, many mail programs do not show SVG and WebP.
3. Choose the **colours**.
4. The **preview** changes while you type.

**Own HTML**: `[content]` is the place for the text of the email and is required. Also possible: `[logo]`, `[header]`, `[footer]`, `[accent]`, `[background]`, `[site]` and all fields of the form.

## File upload

- Set the file types, the size and the number of files for each field.
- The limits of your hosting always apply as well. **Check & test** shows them.
- Files are saved in `redaxo/data/addons/form_builder/files`, not reachable from outside. The type is also checked by content.
- If all files together are bigger than 15 MB, they stay in the backend and the email says so, because many mail servers refuse bigger emails.

## Spam protection

Hidden field, time check and a limit of 30 messages per hour and visitor. No cookies and no external service. Suspicious messages are kept with the status "spam", but not sent.

## Good to know

- The texts for visitors appear in German or English, depending on the page. For a second language, duplicate the form and translate the labels.
- Users without admin rights can read messages if their role has the right "Forms: read messages".
- For developers: `echo form_builder::html('short_name');` The browser event `form_builder:sent` can be used for statistics.
- Colours: set `--form-accent`, `--form-border`, `--form-error` or `--form-text` for `.form-builder` in your stylesheet.
- Removing the AddOn keeps the tables `rex_form_builder` and `rex_form_builder_message` and the files, so no message is lost by accident.

## Install

The AddOn **PHPMailer** is required, enter the details of your mail server there. Upload the folder `form_builder` to `redaxo/src/addons/`, then click **install** under **AddOns** in the backend.
