<?php
declare(strict_types=1);

/* Bootstrap 5 form field helpers with server-side error display. */

function field_attrs(array $attrs): string
{
    $h = '';
    foreach ($attrs as $k => $v) {
        if ($v === false || $v === null) {
            continue;
        }
        $h .= ' ' . e($k) . ($v === true ? '' : '="' . e($v) . '"');
    }
    return $h;
}

function field_error(array $errors, string $name): string
{
    return isset($errors[$name]) ? '<div class="invalid-feedback d-block">' . e($errors[$name]) . '</div>' : '';
}

function field_label(string $name, string $label, bool $required): string
{
    return '<label class="form-label" for="f_' . e($name) . '">' . e($label)
        . ($required ? ' <span class="text-danger">*</span>' : '') . '</label>';
}

function field_input(string $name, string $label, mixed $value, array $errors, array $opt = []): string
{
    $type = $opt['type'] ?? 'text';
    $required = !empty($opt['required']);
    $attrs = ($opt['attrs'] ?? []) + ['required' => $required];
    $cls = 'form-control' . (isset($errors[$name]) ? ' is-invalid' : '');
    return '<div class="' . e($opt['col'] ?? 'col-md-6') . '">' . field_label($name, $label, $required)
        . '<input type="' . e($type) . '" class="' . $cls . '" id="f_' . e($name) . '" name="' . e($name) . '" value="' . e($value) . '"' . field_attrs($attrs) . '>'
        . (isset($opt['help']) ? '<div class="form-text">' . e($opt['help']) . '</div>' : '')
        . field_error($errors, $name) . '</div>';
}

function field_textarea(string $name, string $label, mixed $value, array $errors, array $opt = []): string
{
    $required = !empty($opt['required']);
    $cls = 'form-control' . (isset($errors[$name]) ? ' is-invalid' : '');
    return '<div class="' . e($opt['col'] ?? 'col-12') . '">' . field_label($name, $label, $required)
        . '<textarea class="' . $cls . '" id="f_' . e($name) . '" name="' . e($name) . '" rows="' . (int)($opt['rows'] ?? 4) . '"'
        . field_attrs(($opt['attrs'] ?? []) + ['required' => $required]) . '>' . e($value) . '</textarea>'
        . field_error($errors, $name) . '</div>';
}

/**
 * $options: value => label, or value => ['label'=>..., 'data'=>[k=>v]] for data-* attributes.
 */
function field_select(string $name, string $label, array $options, mixed $value, array $errors, array $opt = []): string
{
    $required = !empty($opt['required']);
    $cls = 'form-select' . (isset($errors[$name]) ? ' is-invalid' : '');
    $h = '<div class="' . e($opt['col'] ?? 'col-md-6') . '">' . field_label($name, $label, $required);
    if (!empty($opt['filter'])) {
        $h .= '<input type="search" class="form-control form-control-sm mb-1" placeholder="Type to filter the list…" data-filter-select="#f_' . e($name) . '" aria-label="Filter ' . e($label) . '">';
    }
    $h .= '<select class="' . $cls . '" id="f_' . e($name) . '" name="' . e($name) . '"' . field_attrs(($opt['attrs'] ?? []) + ['required' => $required]) . '>';
    if (array_key_exists('placeholder', $opt)) {
        $h .= '<option value="">' . e($opt['placeholder'] ?? '— Select —') . '</option>';
    }
    foreach ($options as $val => $o) {
        $lbl = is_array($o) ? $o['label'] : $o;
        $data = '';
        foreach ((is_array($o) ? ($o['data'] ?? []) : []) as $dk => $dv) {
            $data .= ' data-' . e($dk) . '="' . e($dv) . '"';
        }
        $sel = $value !== null && $value !== '' && (string)$val === (string)$value ? ' selected' : '';
        $h .= '<option value="' . e($val) . '"' . $data . $sel . '>' . e($lbl) . '</option>';
    }
    $h .= '</select>' . (isset($opt['help']) ? '<div class="form-text">' . e($opt['help']) . '</div>' : '')
        . field_error($errors, $name) . '</div>';
    return $h;
}

function field_check(string $name, string $label, mixed $checked, array $opt = []): string
{
    return '<div class="' . e($opt['col'] ?? 'col-md-6') . '"><div class="form-check form-switch mt-md-4 pt-md-2">'
        . '<input class="form-check-input" type="checkbox" role="switch" id="f_' . e($name) . '" name="' . e($name) . '" value="1"'
        . ($checked ? ' checked' : '') . field_attrs($opt['attrs'] ?? []) . '>'
        . '<label class="form-check-label" for="f_' . e($name) . '">' . e($label) . '</label></div></div>';
}

/** Convert a DB datetime to an HTML datetime-local value. */
function dt_local(?string $v): string
{
    return $v ? substr(str_replace(' ', 'T', $v), 0, 16) : '';
}

function form_errors_alert(array $errors): string
{
    if (!$errors) {
        return '';
    }
    return '<div class="alert alert-danger"><i class="fa-solid fa-circle-exclamation me-2"></i>Please correct the '
        . count($errors) . ' highlighted field' . (count($errors) === 1 ? '' : 's') . ' below.</div>';
}

function form_buttons(string $cancelUrl, string $saveLabel = 'Save'): string
{
    return '<div class="col-12 d-flex gap-2 pt-2 border-top mt-4">'
        . '<button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-1"></i>' . e($saveLabel) . '</button>'
        . '<a href="' . e($cancelUrl) . '" class="btn btn-outline-secondary">Cancel</a></div>';
}
