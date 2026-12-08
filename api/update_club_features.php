<?php
declare(strict_types=1);

require_once __DIR__ . '/_security.php';
requireApiPost();
$hostId = requireApiUser(['Host', 'Trainer']);
require_once __DIR__ . '/../dbConnection.php';

$store = filter_var($_POST['store'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
$tournament = filter_var($_POST['tournament'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
$status = trim((string) ($_POST['status'] ?? 'Active'));
if (!in_array($status, ['Active', 'Inactive'], true)) {
    $status = 'Active';
}

$stmt = $conn->prepare('SELECT join_type FROM ca_clubs WHERE host_id = ? LIMIT 1');
$stmt->bind_param('i', $hostId);
$stmt->execute();
$club = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$club) apiSecurityDeny(404, 'Club not found.');

if (strtoupper((string) $club['join_type']) !== 'H') {
    $store = 0;
}

$update = $conn->prepare('UPDATE ca_clubs SET STORE = ?, TOURNAMENT = ?, status = ?, updated_at = CURRENT_TIMESTAMP WHERE host_id = ?');
$update->bind_param('iisi', $store, $tournament, $status, $hostId);
$ok = $update->execute();
$update->close();
$conn->close();

if (!$ok) apiSecurityDeny(500, 'Unable to save club features.');
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['success' => true, 'store' => $store, 'tournament' => $tournament, 'status' => $status]);
