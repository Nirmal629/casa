<?php
require_once __DIR__ . '/_security.php';
requireApiPost();
requireApiUser(['Host','Trainer']);
require_once __DIR__ . '/../app/Config/Database.php';
$conn = \App\Config\Database::getMysqli();
$hostId=(int)($_SESSION['user_id']??0); $id=(int)($_POST['id']??0); $action=$_POST['action']??'save';
if($action==='delete' && $id>0){$s=$conn->prepare("UPDATE ca_birdie SET STATUS=3 WHERE ID=? AND HOST_ID=? AND STATUS<>3");$s->bind_param('ii',$id,$hostId);$s->execute();header('Location: ../host/host-account.php?resource=birdie&saved=1');exit;}
if($action==='toggle' && $id>0){$status=in_array((string)($_POST['status']??''), ['1','Active'], true) ? 1 : 0;$s=$conn->prepare('UPDATE ca_birdie SET STATUS=? WHERE ID=? AND HOST_ID=? AND STATUS<>3');$s->bind_param('sii',$status,$id,$hostId);$s->execute();header('Location: ../host/host-account.php?resource=birdie&saved=1');exit;}
$name=trim($_POST['birdie_name']??''); $cost=max(0,(float)($_POST['birdie_cost']??0)); $price=max(0,(float)($_POST['birdie_price']??0)); $status=in_array((string)($_POST['status']??'1'), ['1','Active'], true) ? 1 : 0;
$s=$conn->prepare('SELECT ID FROM ca_birdie WHERE HOST_ID=? LIMIT 1'); $s->bind_param('i',$hostId); $s->execute(); $row=$s->get_result()->fetch_assoc();
if($id>0){$s=$conn->prepare('UPDATE ca_birdie SET BIRDIE_NAME=?, BIRDIE_COST=?, BIRDIE_PRICE=?, STATUS=? WHERE ID=? AND HOST_ID=? AND STATUS<>3');$s->bind_param('sddsii',$name,$cost,$price,$status,$id,$hostId);}else{$s=$conn->prepare('INSERT INTO ca_birdie (HOST_ID,BIRDIE_NAME,BIRDIE_COST,BIRDIE_PRICE,STATUS) VALUES (?,?,?,?,?)');$s->bind_param('isdds',$hostId,$name,$cost,$price,$status);} $s->execute(); header('Location: ../host/host-account.php?resource=birdie&saved=1'); exit;
