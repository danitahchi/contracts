<?php
require __DIR__ . '/../src/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
csrf_check();
contract_delete((int)($_POST['id'] ?? 0));
flash('Contract deleted.');
redirect('index.php');
