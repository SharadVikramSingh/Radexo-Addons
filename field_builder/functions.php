<?php

// Output functions with the names known from ACF. They only work inside sections of the Field Builder.

if (!function_exists('get_field')) {
    /** Value of a field: text, true/false, URL, or an array for images and files. */
    function get_field(string $name): mixed
    {
        return field_builder_output::get($name);
    }
}
if (!function_exists('the_field')) {
    /** Prints a field, ready for HTML. Images are printed as <img>. $before and $after are left out if the field is empty. */
    function the_field(string $name, string $before = '', string $after = ''): void
    {
        $html = field_builder_output::html($name);
        echo '' === $html ? '' : $before . $html . $after;
    }
}
if (!function_exists('have_rows')) {
    /** For "if" and "while": are there (more) rows in this repeater? */
    function have_rows(string $name): bool
    {
        return field_builder_output::haveRows($name);
    }
}
if (!function_exists('the_row')) {
    /** Moves on to the next row. */
    function the_row(): void
    {
        field_builder_output::nextRow();
    }
}
if (!function_exists('get_sub_field')) {
    /** Like get_field(), for the current row of a repeater. */
    function get_sub_field(string $name): mixed
    {
        return field_builder_output::get($name, true);
    }
}
if (!function_exists('the_sub_field')) {
    /** Like the_field(), for the current row of a repeater. */
    function the_sub_field(string $name, string $before = '', string $after = ''): void
    {
        $html = field_builder_output::html($name, true);
        echo '' === $html ? '' : $before . $html . $after;
    }
}
