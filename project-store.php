<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/utils.php';
require_once __DIR__ . '/includes/guard.php';
require_login();

$stmt = db()->prepare("
INSERT INTO projects
(owner_id,title,description,category,postal_code,image_url,status,submitted_at)
VALUES (:o,:t,:d,:c,:p,:i,'pending',:s)
");

$stmt->execute([
':o'=>current_user_id(),
':t'=>$_POST['title'],
':d'=>$_POST['description'],
':c'=>$_POST['category'],
':p'=>$_POST['postal_code'],
':i'=>$_POST['image_url']?:null,
':s'=>date('Y-m-d H:i:s')
]);

header('Location: projects-own.php');
exit;