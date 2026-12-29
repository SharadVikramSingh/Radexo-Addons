# Image View

Shows images in the REDAXO backend in normal size, small or not at all, so long pages stay easy to edit. The website itself does not change.

## Switch the view

There is a switch with three options at the bottom right of the backend.

**Normal**: images in full size

![Page with big images](assets/help/normal-en.webp)

**Small**: images as a small preview

![The same page with small images](assets/help/small-en.webp)

**Hide**: no images, text only

![The same page without images](assets/help/hide-en.webp)

Your browser remembers the choice. Other users are not affected.

## Settings

Open **Image View → Settings** (administrators only).

![Settings of Image View](assets/help/settings-en.webp)

1. **Start view**: applies to everyone who has not used the switch yet.
2. **Size of small images**: between 40 and 400 pixels.
3. **Where should it apply?**: while editing content, in the media pool or on all other backend pages.

Then click **Save**.

## Is an image missing?

- Switch to **Normal** at the bottom right.
- If the switch is missing, the page is not ticked under **Where should it apply?**.

## Install

Upload the folder `image_view` to `redaxo/src/addons/`, then click **install** under **AddOns** in the backend.
