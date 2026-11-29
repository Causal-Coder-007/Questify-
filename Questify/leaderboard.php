<?php
require_once __DIR__.'/../includes/child_check.php';
$child=child_for_user();
if(!$child){http_response_code(403);exit('Your account has not been linked to a child profile yet. Ask your parent to share their join code.');}
$period=($_GET['period']??'weekly')==='all'?'all':'weekly';
$periodFilter='';
if($period==='weekly'){
    $periodFilter=' AND pt.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)';
}
$rows=all("SELECT cp.id,cp.avatar,u.name,COALESCE(SUM(pt.amount),0) score
    FROM child_profiles cp JOIN users u ON u.id=cp.user_id
    LEFT JOIN points_transactions pt ON pt.child_id=cp.id AND pt.kind='task' AND pt.amount>0 $periodFilter
    GROUP BY cp.id,cp.avatar,u.name ORDER BY score DESC,u.name ASC");
$myRank=1;
foreach($rows as $i=>$row)if((int)$row['id']===(int)$child['id']){$myRank=$i+1;break;}
page_start('Leaderboard','child');
?>
<section class="leaderboard-hero p-4 p-md-5 mb-4"><p class="eyebrow">QUESTIFY CHALLENGE</p><h1>Leaderboard 🏆</h1><p>See how adventurers across Questify are doing. Every verified quest adds points!</p></section>
<div class="leaderboard-tabs mb-4"><a class="<?= $period==='weekly'?'active':'' ?>" href="?period=weekly"><i class="bi bi-calendar-week"></i> Last 7 days</a><a class="<?= $period==='all'?'active':'' ?>" href="?period=all"><i class="bi bi-trophy"></i> All time</a></div>
<div class="leaderboard-card">
<?php if(!$rows): ?><div class="empty-state"><div>🌟</div><h2>Be the first to shine!</h2><p>Complete a quest to get on the leaderboard.</p></div><?php else: ?>
<div class="leaderboard-heading"><span>RANK &amp; ADVENTURER</span><span>POINTS</span></div>
<?php foreach($rows as $i=>$row): ?><div class="leaderboard-row <?= (int)$row['id']===(int)$child['id']?'is-me':'' ?>"><div class="leaderboard-person"><span class="leaderboard-rank rank-<?=min($i+1,3)?>"><?=$i===0?'🥇':($i===1?'🥈':($i===2?'🥉':'#'.($i+1)))?></span><span class="leaderboard-avatar"><?=e($row['avatar'])?></span><span class="leaderboard-name"><?=e($row['name'])?><?= (int)$row['id']===(int)$child['id']?' <small>(You)</small>':'' ?></span></div><strong><?=number_format((int)$row['score'])?> <small>pts</small></strong></div><?php endforeach ?>
<div class="leaderboard-you"><i class="bi bi-stars"></i> You’re ranked <b>#<?=$myRank?></b> of <?=count($rows)?> adventurer<?=count($rows)===1?'':'s'?> this <?= $period==='weekly'?'7 days':'all time' ?>. Keep completing quests to climb!</div>
<?php endif ?></div>
<?php page_end(); ?>
