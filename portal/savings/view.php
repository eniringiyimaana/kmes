<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('savings.view');

$id=(int)($_GET['id']??0);
if(!$id){header('Location: index.php');exit;}
$row=$db->query("SELECT * FROM savings_accounts WHERE id=$id")->fetch_assoc();
if(!$row){header('Location: index.php');exit;}
ob_start(); ?>
<div class="mb-6">
<h1 class="text-2xl font-bold text-gray-800">Record #<?=htmlspecialchars($row['id'])?></h1>
<p class="text-gray-500">View record details</p>
<div class="mt-2"><a href="index.php" class="text-blue-600 hover:text-blue-800">&larr; Back to List</a></div>
</div>
<div class="stat-card">
<table>
  <?php foreach($row as $k=>$v): ?>
  <tr><th class="w-1/3 p-2 border-b text-left"><?=ucfirst(str_replace('_',' ',$k))?></th><td class="p-2 border-b"><?=htmlspecialchars($v??'-')?></td></tr>
  <?php endforeach; ?>
</table>
</div>
<?php
$c=ob_get_clean();
renderPage(ucfirst('savings_accounts').' #'.$row['id'],'View record details',$c);

?>
