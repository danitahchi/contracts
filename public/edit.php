<?php
require __DIR__ . '/../src/bootstrap.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$existing = $id ? contract_find($id) : null;
if ($id && !$existing) {
    http_response_code(404);
    exit('Contract not found.');
}

$errors = [];
$data = $existing ?? ['currency' => 'USD', 'notice_days' => 30, 'status' => 'draft', 'auto_renew' => 0];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    [$data, $errors] = contract_validate($_POST);
    if (!$errors) {
        $savedId = contract_save($data, $id);
        flash($id ? 'Contract updated.' : 'Contract created.');
        redirect("contract.php?id=$savedId");
    }
}

$v = fn($k) => e(isset($data[$k]) ? (string)$data[$k] : '');
$err = fn($k) => isset($errors[$k]) ? '<span class="error">' . e($errors[$k]) . '</span>' : '';

header_html($id ? 'Edit contract' : 'New contract');
?>
<h1><?= $id ? 'Edit contract' : 'New contract' ?></h1>
<?php if ($errors): ?><div class="flash error-box">Please fix the highlighted fields.</div><?php endif; ?>
<form method="post" class="card form">
  <?= csrf_field() ?>
  <label class="wide">Title *<input name="title" value="<?= $v('title') ?>" required maxlength="255"><?= $err('title') ?></label>
  <label>Counterparty *<input name="counterparty" value="<?= $v('counterparty') ?>" required maxlength="255"><?= $err('counterparty') ?></label>
  <label>Type<input name="contract_type" value="<?= $v('contract_type') ?>" list="types" maxlength="100" placeholder="e.g. NDA, Services, Lease"></label>
  <datalist id="types"><option>NDA</option><option>Services</option><option>Supply</option><option>Lease</option><option>Employment</option><option>License</option><option>Partnership</option></datalist>
  <label>Owner<input name="owner" value="<?= $v('owner') ?>" maxlength="255" placeholder="Who is responsible internally"></label>
  <label>Status *<select name="status">
    <?php foreach (STATUSES as $k => $label): ?><option value="<?= $k ?>" <?= ($data['status'] ?? '') === $k ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?>
  </select><?= $err('status') ?></label>
  <label>Value<input name="value" value="<?= $v('value') ?>" inputmode="decimal" placeholder="0.00"><?= $err('value') ?></label>
  <label>Currency<input name="currency" value="<?= $v('currency') ?>" maxlength="3" placeholder="USD"><?= $err('currency') ?></label>
  <label>Start date<input type="date" name="start_date" value="<?= $v('start_date') ?>"><?= $err('start_date') ?></label>
  <label>End date<input type="date" name="end_date" value="<?= $v('end_date') ?>"><?= $err('end_date') ?></label>
  <label>Notice period (days)<input type="number" min="0" max="3650" name="notice_days" value="<?= $v('notice_days') ?>"><?= $err('notice_days') ?></label>
  <label class="check"><input type="checkbox" name="auto_renew" value="1" <?= !empty($data['auto_renew']) ? 'checked' : '' ?>> Renews automatically</label>
  <label class="wide">Notes<textarea name="notes" rows="5"><?= $v('notes') ?></textarea></label>
  <div class="wide actions">
    <button type="submit"><?= $id ? 'Save changes' : 'Create contract' ?></button>
    <a href="<?= $id ? 'contract.php?id=' . $id : 'index.php' ?>">Cancel</a>
  </div>
</form>
<?php footer_html();
