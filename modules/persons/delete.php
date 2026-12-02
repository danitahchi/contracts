<?php
require_post();
$id = p_int('id') ?? 0;
$person = person_find($id) ?? not_found('Person');
$error = person_delete($id);
if ($error) {
    flash('danger', $error);
    redirect(url('persons', 'view', ['id' => $id]));
}
flash('success', 'Person “' . person_name($person) . '” deleted.');
redirect(url('persons'));
