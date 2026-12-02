<?php
require_post();
$id = p_int('id') ?? 0;
$b = batch_find($id) ?? not_found('Batch');
batch_delete($id);
flash('success', 'Batch “' . $b['bat_name'] . '” deleted.');
redirect(url('batches'));
