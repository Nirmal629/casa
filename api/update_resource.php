<?php
declare(strict_types=1);

require_once __DIR__ . '/_security.php';
requireApiPost();
requireApiUser(['Host', 'Trainer']);
require_once __DIR__ . '/../app/Config/Database.php';

$conn = \App\Config\Database::getMysqli();
$hostId = (int)($_SESSION['user_id'] ?? 0);
$action = (string)($_POST['action'] ?? '');

if ($action === 'description') {
    $value = trim((string)($_POST['description'] ?? ''));
    $find = $conn->prepare('SELECT ID FROM ca_description WHERE HOST_ID=? LIMIT 1');
    $find->bind_param('i', $hostId);
    $find->execute();
    $existing = $find->get_result()->fetch_assoc();
    if ($existing) {
        $stmt = $conn->prepare('UPDATE ca_description SET DESCRIPTION=? WHERE ID=? AND HOST_ID=?');
        $stmt->bind_param('sii', $value, $existing['ID'], $hostId);
    } else {
        $stmt = $conn->prepare('INSERT INTO ca_description (DESCRIPTION,HOST_ID) VALUES (?,?)');
        $stmt->bind_param('si', $value, $hostId);
    }
    $stmt->execute();
    header('Location: ../host/host-account.php?resource=description&saved=1');
    exit;
}

$resource = ($_POST['resource'] ?? '') === 'venue' ? 'venue' : 'category';
$table = $resource === 'venue' ? 'ca_venue' : 'ca_event_category';
$id = (int)($_POST['id'] ?? 0);

if ($action === 'create') {
    $name = trim((string)($_POST['name'] ?? ''));
    if ($name === '') { http_response_code(422); exit('Name is required'); }
    $stmt = $conn->prepare("INSERT INTO {$table} (NAME, HOST_ID, STATUS) VALUES (?, ?, 1)");
    $stmt->bind_param('si', $name, $hostId);
} elseif ($id < 1) {
    http_response_code(422); exit('Invalid resource ID');
} elseif ($action === 'delete') {
    $stmt = $conn->prepare("UPDATE {$table} SET STATUS=3 WHERE ID=? AND HOST_ID=? AND STATUS<>3");
    $stmt->bind_param('ii', $id, $hostId);
} elseif ($action === 'status') {
    $status = (int)($_POST['status'] ?? 0) === 1 ? 1 : 0;
    $stmt = $conn->prepare("UPDATE {$table} SET STATUS=? WHERE ID=? AND HOST_ID=? AND STATUS<>3");
    $stmt->bind_param('iii', $status, $id, $hostId);
} elseif ($action === 'update') {
    $name = trim((string)($_POST['name'] ?? ''));
    if ($name === '') { http_response_code(422); exit('Name is required'); }
    $stmt = $conn->prepare("UPDATE {$table} SET NAME=? WHERE ID=? AND HOST_ID=? AND STATUS<>3");
    $stmt->bind_param('sii', $name, $id, $hostId);
} else { http_response_code(422); exit('Invalid action'); }

$stmt->execute();
header('Location: ../host/host-account.php?resource=' . $resource . '&saved=1');
exit;
