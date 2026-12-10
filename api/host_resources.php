<?php
declare(strict_types=1);
require_once __DIR__ . '/_security.php';
requireApiUser(['Host', 'Trainer']);
require_once __DIR__ . '/../app/Config/Database.php';
$pdo=\App\Config\Database::getPdo(); $hostId=(int)$_SESSION['user_id'];
$out=[];
foreach(['venue'=>'ca_venue','category'=>'ca_event_category'] as $key=>$table){$s=$pdo->prepare("SELECT NAME FROM {$table} WHERE (HOST_ID IS NULL OR HOST_ID=:host_id) AND STATUS=1 ORDER BY NAME");$s->execute([':host_id'=>$hostId]);$out[$key]=$s->fetchAll(PDO::FETCH_COLUMN);}
header('Content-Type: application/json; charset=utf-8'); echo json_encode(['success'=>true,'data'=>$out]);
