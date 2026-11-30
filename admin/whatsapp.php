<?php
declare(strict_types=1);
require __DIR__.'/_init.php';
require_login();
require_once ROOT.'/inc/whatsapp.php';
if($_SERVER['REQUEST_METHOD']==='POST'){
 csrf_check();
 $nums=[];
 foreach((array)($_POST['recipients']??[]) as $n){
  if(!is_string($n))continue;
  $n=trim($n);if($n==='')continue;
  $n=preg_replace('/[ +()\\-]/','',$n);
  if(preg_match('/^[0-9]{10}$/D',$n))$n='91'.$n;
  if(!preg_match('/^[1-9][0-9]{7,14}$/D',$n)){flash('Enter valid WhatsApp numbers with country code.','error');redirect('whatsapp.php');}
  $nums[]=$n;
 }
 $nums=array_values(array_unique($nums));
 $phone=trim((string)($_POST['phone_id']??''));$template=trim((string)($_POST['template']??''));$lang=trim((string)($_POST['language']??''));$version=trim((string)($_POST['version']??''));
 $enable=isset($_POST['enabled']);
 if(count($nums)>4 || ($phone!==''&&!preg_match('/^[0-9]+$/D',$phone)) || !preg_match('/^[a-z0-9_]+$/D',$template) || !preg_match('/^[a-z]{2,3}(_[A-Z]{2})?$/D',$lang) || !preg_match('/^v[0-9]+\\.[0-9]+$/D',$version)){flash('Check API settings and recipient numbers.','error');redirect('whatsapp.php');}
 if($enable&&(!$nums||!$phone||empty(config()['whatsapp_token'])||!function_exists('curl_init')||!isset($_POST['consent']))){flash('Configure API credentials and confirm recipient consent before enabling.','error');redirect('whatsapp.php');}
 $values=['wa_notify_recipients'=>json_encode($nums),'wa_phone_id'=>$phone,'wa_template'=>$template,'wa_language'=>$lang,'wa_api_version'=>$version,'wa_notify_enabled'=>$enable?'1':'0'];
 foreach($values as $k=>$v)save_setting($k,$v);
 flash('WhatsApp settings saved.');redirect('whatsapp.php');
}
$nums=wa_notify_recipients();
$logs=q('SELECT * FROM whatsapp_notifications ORDER BY id DESC LIMIT 100')->fetchAll();
admin_header('WhatsApp Notifications','whatsapp.php');
?>
<div class="panel" style="padding:24px;margin-bottom:20px">
 <h2>Notification Settings</h2>
 <p>API token: <strong><?= empty(config()['whatsapp_token'])?'Not configured':'Configured' ?></strong> (GitHub Actions secret WHATSAPP_TOKEN)</p>
 <form method="post"><?= csrf_field() ?>
 <label><input type="checkbox" name="enabled" <?= setting('wa_notify_enabled')==='1'?'checked':'' ?>> Enable Order Notifications</label>
 <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px;margin:16px 0">
 <?php for($i=0;$i<4;$i++): ?><label>Recipient <?= $i+1 ?><input name="recipients[]" type="tel" placeholder="+91" value="<?= h($nums[$i]??'') ?>"></label><?php endfor; ?>
 <label>Phone Number ID<input name="phone_id" value="<?= h(setting('wa_phone_id')) ?>"></label>
 <label>Approved Template Name<input name="template" required value="<?= h(setting('wa_template','bliss_bites_new_order')) ?>"></label>
 <label>Template Language<input name="language" required value="<?= h(setting('wa_language','en')) ?>"></label>
 <label>Graph API Version<input name="version" required value="<?= h(setting('wa_api_version','v26.0')) ?>"></label>
 </div>
 <label><input type="checkbox" name="consent" required> I confirm all configured recipients consent to order notifications and are authorised to access order data.</label>
 <div style="margin-top:16px"><button class="btn primary" type="submit">Save Settings</button></div>
 </form>
 <p style="margin-top:16px">Template requires five positional body variables: order ID, customer name, WhatsApp number, delivery date and item summary with total. Use an approved template with matching language.</p>
</div>
<div class="panel" style="padding:20px;overflow:auto"><h2>Notification Log</h2>
<table style="width:100%;border-collapse:collapse"><thead><tr><th>Order ID</th><th>Recipient</th><th>API Status</th><th>Reference / Error</th><th>Date &amp; Time</th></tr></thead><tbody>
<?php foreach($logs as $row): ?><tr><td><?= h($row['order_id']) ?></td><td><?= h($row['recipient']) ?></td><td><?= h($row['status']) ?></td><td style="overflow-wrap:anywhere"><?= h($row['detail']) ?></td><td><?= h($row['created_at']) ?></td></tr><?php endforeach; ?>
<?php if(!$logs): ?><tr><td colspan="5">No notifications yet.</td></tr><?php endif; ?>
</tbody></table><p>Accepted means Meta accepted the request; it does not confirm handset delivery.</p></div>
<?php admin_footer(); ?>
