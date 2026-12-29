# Field Builder

Build your own sections from fields by clicking, like ACF in WordPress.

## 1. Create a field group

Open **Field Builder → Field groups**.

![List of field groups](assets/help/list-en.webp)

1. **New field group** creates a new section.
2. **Edit** opens an existing one, **Duplicate** copies it.

![New field group with all field types](assets/help/add-en.webp)

1. Enter a **Title**. This is the name of the section under "Add slice". The short name is filled in automatically.
2. Click **Add field** and choose a field type.

## 2. Set up the fields

![Open field with its settings](assets/help/field-en.webp)

1. A click on the name opens and closes the field.
2. **Label**: is shown above the field in the form.
3. **Short name**: is used in the code. Avoid changing it later, otherwise the saved content is no longer shown.
4. **Required**: the field must be filled in.
5. Use the icons to move, duplicate or remove the field. You can also drag it by the handle on the left.

**Repeater** is a special field: it contains fields of its own that editors can add as often as they like, for example for people or cards.

## 3. Output and saving

![Output code and saving](assets/help/output-en.webp)

6. **Create the output code automatically**: leave this ticked if you do not want to write your own code.
7. Without the tick you write your own HTML here.
8. **Save** creates or updates the section (module).

## 4. Use it on a page

Open a page, click **Add slice** and choose the section. Fill in the fields and store them with **Add slice**.

![Input form of the section](assets/help/slice-en.webp)

This is the example "Team" on the website:

![Example Team on the website](assets/help/website-en.webp)

## Write your own output

You can also change the HTML directly in the module (**Modules**). Both places always show the same code. Only the first and the last line of the module must stay.

![Code in the module](assets/help/module-en.webp)

Use these functions:

| Function | Result |
|---|---|
| `the_field('name')` | Prints a field. Text is escaped, images become `<img>`. |
| `the_field('name', '<h2>', '</h2>')` | Prints the field with HTML around it, or nothing at all if the field is empty |
| `get_field('name')` | Returns the value, for example for `if (...)` |
| `have_rows('name')` and `the_row()` | Go through a repeater |
| `the_sub_field('name')`, `get_sub_field('name')` | Field inside a repeater |

```php
<h2><?php the_field('title') ?></h2>

<?php while (have_rows('cards')): the_row(); ?>
    <h3><?php the_sub_field('title') ?></h3>
    <?php the_sub_field('image') ?>
<?php endwhile; ?>
```

Images and files return an array with `get_field()`: `url`, `alt`, `title`, `filename`, `width`, `height`, `size`. A gallery is a list of these. Links return the finished address.

The functions only work in sections made with the Field Builder. If the AddOn is switched off, these sections stay empty and the rest of the page keeps working.

## From local to live

![Export and import](assets/help/transfer-en.webp)

1. Locally, tick the groups under **Export / Import** and click **Export**.
2. Open the same page on the live website, choose the file and click **Import**.

Page content is not included. Only import files you trust.

## Install

The AddOn **MForm 9** is required. Upload the folder `field_builder` to `redaxo/src/addons/`, then click **install** under **AddOns** in the backend.
