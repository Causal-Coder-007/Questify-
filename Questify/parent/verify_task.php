<?php
require_once __DIR__.'/../includes/parent_check.php';
if($_SERVER['REQUEST_METHOD']==='POST'){
 check_csrf();$id=(int)($_POST['id']??0);$action=$_POST['action']??'';$feedback=trim($_POST['feedback']??'');$mysqli->begin_transaction();
 try{
  $t=one('SELECT t.*,c.id completion_id FROM tasks t JOIN child_profiles cp ON cp.id=t.child_id JOIN task_completions c ON c.task_id=t.id WHERE t.id=? AND t.parent_id=? AND cp.parent_id=? AND t.status="Awaiting Verification" AND c.status="Awaiting Verification" FOR UPDATE','iii',[$id,user_id(),user_id()]);
  if(!$t)throw new RuntimeException('This submission has already been reviewed.');
  if($action==='approve'){
   $points=(int)$t['points'];$xp=max(5,$points);$childId=(int)$t['child_id'];
   stmt('UPDATE task_completions SET status="Verified",verified_at=NOW(),verified_by=?,points_awarded=?,xp_awarded=? WHERE id=? AND status="Awaiting Verification"','iiii',[user_id(),$points,$xp,(int)$t['completion_id']]);
   stmt('UPDATE tasks SET status="Verified" WHERE id=?','i',[$id]);
   stmt('UPDATE child_profiles SET xp=xp+? WHERE id=?','ii',[$xp,$childId]);
   stmt('INSERT INTO points_transactions(child_id,amount,kind,reference_id,note) VALUES(?, ?, "task", ?, ?)','iiis',[$childId,$points,$id,'Verified quest: '.$t['title']]);
   sync_points_balance($childId);
   $day=one('SELECT DATE(submitted_at) d FROM task_completions WHERE id=?','i',[(int)$t['completion_id']])['d'];
   $profile=one('SELECT current_streak,longest_streak,last_active_date FROM child_profiles WHERE id=? FOR UPDATE','i',[$childId]);
   $last=$profile['last_active_date']?new DateTimeImmutable($profile['last_active_date']):null;
   $streak=$last&&$last->format('Y-m-d')===$day?(int)$profile['current_streak']:($last&&$last->modify('+1 day')->format('Y-m-d')===$day?(int)$profile['current_streak']+1:($last&&$last->format('Y-m-d')>$day?(int)$profile['current_streak']:1));
   stmt('UPDATE child_profiles SET current_streak=?,longest_streak=GREATEST(longest_streak,?),last_active_date=GREATEST(COALESCE(last_active_date,"1000-01-01"),?) WHERE id=?','iisi',[$streak,$streak,$day,$childId]);
   require_once __DIR__.'/../includes/gamification.php';refresh_achievements($childId);
  }elseif($action==='reject'){
   stmt('UPDATE task_completions SET status="Rejected",verified_at=NOW(),verified_by=?,feedback=? WHERE id=?','isi',[user_id(),$feedback,(int)$t['completion_id']]);stmt('UPDATE tasks SET status="Rejected" WHERE id=?','i',[$id]);
  }else throw new RuntimeException('Unknown action.');
  $mysqli->commit();flash($action==='approve'?'Quest approved! Points and XP have been added.':'Quest returned with feedback.');
 }catch(Throwable $e){$mysqli->rollback();flash($e instanceof RuntimeException?$e->getMessage():'Review could not be saved.');}
 go('parent/verify_task.php');
}
$rows=all('SELECT t.*,u.name child,c.submitted_at,c.feedback,c.id completion_id FROM tasks t JOIN child_profiles cp ON cp.id=t.child_id JOIN users u ON u.id=cp.user_id JOIN task_completions c ON c.task_id=t.id WHERE t.parent_id=? AND t.status="Awaiting Verification" ORDER BY c.submitted_at','i',[user_id()]);page_start('Quest approvals');
?><p class="eyebrow">PARENT REVIEW</p><h1 class="h2 mb-4">Ready for your approval</h1>
<?php foreach($rows as $r):?><article class="card quest-card p-4 mb-3"><div class="d-flex justify-content-between"><div><span class="category-chip"><?=e($r['category'])?></span><h2 class="h4 mt-2"><?=e($r['title'])?></h2><p class="text-secondary mb-1">Submitted by <?=e($r['child'])?> · <?=e($r['submitted_at'])?></p><p><?=e($r['description'])?></p></div><div class="points-bubble">+<?=e($r['points'])?><small>points</small></div></div><form method="post" class="d-flex flex-wrap gap-2"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="id" value="<?=$r['id']?>"><input name="feedback" class="form-control flex-grow-1" placeholder="Feedback (for a return)"><button name="action" value="approve" class="btn btn-primary">Approve quest</button><button name="action" value="reject" class="btn btn-outline-secondary">Return to child</button></form></article><?php endforeach?>
<?php if(!$rows):?><div class="empty-state"><div>🌟</div><h3>All caught up</h3><p>No quests waiting for review.</p></div><?php endif?><?php page_end();
