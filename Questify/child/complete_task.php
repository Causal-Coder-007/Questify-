<?php
require_once __DIR__.'/../includes/child_check.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit;}
check_csrf();$cp=child_for_user();$id=(int)($_POST['id']??0);if(!$cp){http_response_code(403);exit;}
try{$mysqli->begin_transaction();$t=one('SELECT * FROM tasks WHERE id=? AND child_id=? FOR UPDATE','ii',[$id,(int)$cp['id']]);if(!$t||!in_array($t['status'],['Pending','Rejected','In Progress'],true))throw new RuntimeException('This quest cannot be submitted right now.');stmt('INSERT INTO task_completions(task_id,child_id,status) VALUES(?, ?, "Awaiting Verification") ON DUPLICATE KEY UPDATE status="Awaiting Verification",submitted_at=NOW(),feedback=NULL,verified_at=NULL,verified_by=NULL','ii',[$id,(int)$cp['id']]);stmt('UPDATE tasks SET status="Awaiting Verification" WHERE id=?','i',[$id]);$mysqli->commit();flash('Nice work! Your parent will review this quest.');}
catch(Throwable $e){$mysqli->rollback();flash($e instanceof RuntimeException?$e->getMessage():'Submission could not be saved.');}
go('child/task_details.php?id='.$id);
