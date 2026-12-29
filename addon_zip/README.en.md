# AddOn Download

Downloads installed AddOns as a ZIP file, for example to use them on another website. Administrators only.

## Download AddOns

Open **AddOn Download**.

![List of all AddOns with download buttons](assets/help/list-en.webp)

1. **One AddOn**: click **Download ZIP** in its row.
2. **Several AddOns**: tick the boxes.
3. Then click **Download selected as one ZIP**.

## Install on another website

1. Unpack the ZIP file on your computer. You get a folder, for example `form_builder`.
2. Upload the whole folder to `redaxo/src/addons/` by FTP or with the file manager of your hosting. Correct is `redaxo/src/addons/form_builder/package.yml`, not `form_builder/form_builder/package.yml`.
3. Open **AddOns** in the backend of the other website:

![AddOns page in the backend](assets/help/install-en.webp)

1. **New AddOn**: click **install**. In the picture, `cronjob` is not installed yet.
2. **New version** of an existing AddOn: replace the old folder and click **reinstall**.

Nothing changes on the first website.

## What is in the ZIP?

- Included: the folder of the AddOn with its plugins.
- Not included: settings, database content and files from `redaxo/data`.

## The AddOn is not in the list?

- Check the folder: `package.yml` must be directly inside the folder of the AddOn.
- The folder must have the same name as the AddOn, for example `field_builder`.
- If a message appears during installation, another AddOn or a newer REDAXO or PHP version is usually missing. The message gives the reason.

## Install

Upload the folder `addon_zip` to `redaxo/src/addons/`, then click **install** under **AddOns** in the backend.
