# Section Picker

A click on **Add slice** opens a popup with preview image, title and short text instead of the plain list.

## Insert a section

Open a page under **Structure**.

![Page in edit mode with the Add slice button](assets/help/button-en.webp)

1. Click **Add slice** exactly where the new section should appear.

The popup opens:

![Popup with preview images of all sections](assets/help/popup-en.webp)

1. **Search**: type a part of the name.
2. **Groups**: show only banners, texts, services and so on.
3. **Card**: one click inserts the section. Then fill in the fields as usual.

Press Esc to close the popup without inserting anything.

## Change image, title and text

Open **Section Picker → Sections**.

![List of all sections](assets/help/sections-en.webp)

1. Click **edit** next to the section you want to change.

![Form for editing a section](assets/help/edit-en.webp)

- **Title** and **Short text**: empty fields show the grey default text.
- **Image**: an image from the media pool, ideally 1280 × 800 pixels.
- **Group**: decides in which group of the popup the section appears.
- **Own colour**: for the number and frame of this card.
- **Visibility**: hides the section in the popup.
- **Reset**: brings back the default values.

## Change colours and layout

Open **Section Picker → Design**. The preview at the top changes at once, but nothing is stored until you click **Save**.

![Design page with preview and colours](assets/help/design-en.webp)

Here you set colours, cards per row, image format, rounded corners, visible parts, texts and the names of the groups.

## Good to know

- Rights and position work as usual in REDAXO. If the popup cannot open, the normal list appears.
- Hiding a section only removes it from the popup. Use the user roles to really forbid it.
- The popup works for all users. The settings are visible to administrators and users with the right "Section Picker: change settings".
- For developers: default texts are in `defaults.php`, default images in `assets/previews/<module key>.webp`.

## Install

Upload the folder `section_picker` to `redaxo/src/addons/`, then click **install** under **AddOns** in the backend.
