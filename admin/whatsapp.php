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
$tokenConfigured=!empty(config()['whatsapp_token']);
?>
<style>
.content:has(.wa-page){max-width:none;min-width:0}
.wa-page{display:grid;gap:16px;font-size:14px}
.wa-page .panel{margin:0;padding:20px 24px;min-width:0;box-shadow:0 3px 12px rgba(155,15,69,.035)}
.wa-page svg{width:22px;height:22px;flex:none;stroke:currentColor;fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.wa-token{display:flex;align-items:center;gap:12px;border:1px solid #bbdfc5;background:#edf7ef;color:#205d35;border-radius:12px;padding:12px 18px;flex-wrap:wrap}
.wa-token.missing{border-color:#efcdb2;background:#fff5e8;color:#80501b}
.wa-token strong{font-weight:600}
.wa-token small{font-size:13px;border-left:1px solid currentColor;padding-left:16px}
.wa-head{display:flex;align-items:center;gap:12px;margin-bottom:14px}
.wa-icon{display:grid;place-items:center;background:#fbe4ed;color:var(--pink);width:44px;height:44px;border-radius:11px;flex:none}
.wa-head h2{margin:0;font-size:18px;line-height:1.4}
.wa-head p,.wa-toggle-row p{font-size:13px;color:#75636b;margin:0}
.wa-toggle-row{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:12px 0;border-top:1px solid var(--line);border-bottom:1px solid var(--line)}
.wa-toggle-row label{margin:0;cursor:pointer}
.wa-page .wa-switch{appearance:none;-webkit-appearance:none;width:48px;height:27px;border:0;border-radius:20px;background:#d5c6cc;position:relative;margin:0;flex:none;cursor:pointer;padding:0}
.wa-switch:before{content:"";position:absolute;top:3px;left:3px;width:21px;height:21px;border-radius:50%;background:white;box-shadow:0 1px 4px #0002;transition:transform .15s}
.wa-page .wa-switch:checked{background:var(--pink)}
.wa-switch:checked:before{transform:translateX(21px)}
.wa-recipients,.wa-api{display:grid;gap:12px 24px;padding:14px 0}
.wa-recipients{grid-template-columns:repeat(2,minmax(0,1fr));border-bottom:1px solid var(--line)}
.wa-api{grid-template-columns:repeat(4,minmax(0,1fr))}
.wa-page label{margin:0;font-size:13px;font-weight:500}
.wa-page input:not([type=checkbox]),.wa-page select{min-width:0;height:40px;border-radius:8px;padding:8px 12px;font-size:14px}
.wa-page .wa-consent{display:flex;flex-direction:row;align-items:flex-start;gap:10px;font-weight:400;line-height:1.6;margin:4px 0 16px}
.wa-page .wa-consent input{width:19px;height:19px;flex:none;margin:1px 0 0;accent-color:var(--pink);cursor:pointer}
.wa-save{min-width:180px}
.wa-note{display:flex;align-items:flex-start;gap:10px;background:#fcecf2;border-radius:10px;padding:10px 14px;margin-top:14px;font-size:12px;line-height:1.6}
.wa-note svg{color:var(--pink);width:19px;height:19px}
.wa-note strong{color:var(--berry)}
.wa-log-wrap{border:1px solid var(--line);border-radius:10px;overflow:auto}
.wa-log{width:100%;border-collapse:collapse;font-size:13px}
.wa-log th{background:#fbe4ed;color:var(--berry);text-align:left;font-weight:600;padding:10px 12px;white-space:nowrap}
.wa-log td{padding:10px 12px;border-top:1px solid var(--line);vertical-align:middle}
.wa-log th+th,.wa-log td+td{border-left:1px solid var(--line)}
.wa-log td:nth-child(4){overflow-wrap:anywhere;min-width:150px}
.wa-log td:last-child{white-space:nowrap}
.wa-log .wa-empty{text-align:center;padding:20px;color:#75636b}
.wa-empty svg{display:block;margin:0 auto 6px;width:28px;height:28px;color:var(--pink)}
.wa-empty strong{display:block;color:var(--ink)}
.wa-log-note{font-size:12px;color:#75636b;margin-top:8px;text-align:center}
.wa-status{font-weight:600;white-space:nowrap;color:var(--err)}
.wa-status.accepted{color:#247444}
@media(max-width:1100px){.wa-api{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:600px){.wa-page .panel{padding:16px}.wa-token small{border-left:0;padding-left:0;width:100%}.wa-recipients,.wa-api{grid-template-columns:1fr;gap:12px}.wa-log{min-width:620px}.wa-save{width:100%}.wa-head h2{font-size:16px}}
</style>
<div class="wa-page">
 <div class="wa-token <?= $tokenConfigured?'':'missing' ?>">
  <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><?php if($tokenConfigured): ?><path d="m7 12 3 3 7-7"/><?php else: ?><path d="M12 7v6m0 3h.01"/><?php endif; ?></svg>
  <strong>API Token: <?= $tokenConfigured?'Configured':'Not configured' ?></strong>
  <small>GitHub Actions secret WHATSAPP_TOKEN <?= $tokenConfigured?'is available on the server.':'must be configured.' ?></small>
 </div>
 <section class="panel">
  <div class="wa-head"><span class="wa-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="m10 3-.5 3-2 .9-2.7-1.3-2 3.4 2.4 1.9v2.2l-2.4 1.9 2 3.4 2.7-1.3 2 .9.5 3h4l.5-3 2-.9 2.7 1.3 2-3.4-2.4-1.9v-2.2l2.4-1.9-2-3.4-2.7 1.3-2-.9-.5-3z"/></svg></span><div><h2>Notification Settings</h2><p>Configure WhatsApp order notifications and template details.</p></div></div>
  <form method="post"><?= csrf_field() ?>
   <div class="wa-toggle-row"><div><label for="wa-enabled">Enable Order Notifications</label><p>Send automated WhatsApp notifications for new orders.</p></div><input id="wa-enabled" class="wa-switch" type="checkbox" role="switch" name="enabled" <?= setting('wa_notify_enabled')==='1'?'checked':'' ?>></div>
   <div class="wa-recipients">
    <?php for($i=0;$i<4;$i++): ?><label>Recipient <?= $i+1 ?><input name="recipients[]" type="tel" placeholder="+91" value="<?= h($nums[$i]??'') ?>"></label><?php endfor; ?>
   </div>
   <div class="wa-api">
    <label>Phone Number ID<input name="phone_id" inputmode="numeric" value="<?= h(setting('wa_phone_id')) ?>"></label>
    <label>Approved Template Name<input name="template" required value="<?= h(setting('wa_template','bliss_bites_new_order')) ?>"></label>
    <label>Template Language<input name="language" required value="<?= h(setting('wa_language','en')) ?>"></label>
    <label>Graph API Version<input name="version" required value="<?= h(setting('wa_api_version','v26.0')) ?>"></label>
   </div>
   <label class="wa-consent"><input type="checkbox" name="consent" required><span>I confirm all configured recipients consent to receive order notifications and are authorised to access order data.</span></label>
   <button class="btn wa-save" type="submit"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h12l4 4v14H3V3zM7 3v7h10V3M7 21v-7h10v7"/></svg> Save Settings</button>
  </form>
  <div class="wa-note"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 11v6m0-10h.01"/></svg><span><strong>Note:</strong> Template requires five positional body variables: order ID, customer name, WhatsApp number, delivery date and item summary with total. Use an approved template with matching language.</span></div>
 </section>
 <section class="panel">
  <div class="wa-head"><span class="wa-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="3" width="16" height="18" rx="3"/><path d="M8 8h8M8 12h8M8 16h5"/></svg></span><div><h2>Notification Log</h2><p>View the history and API response status of WhatsApp order notifications.</p></div></div>
  <div class="wa-log-wrap"><table class="wa-log"><thead><tr><th>Order ID</th><th>Recipient</th><th>API Status</th><th>Reference / Error</th><th>Date &amp; Time</th></tr></thead><tbody>
  <?php foreach($logs as $row): ?><tr><td><?= h($row['order_id']) ?></td><td><?= h($row['recipient']) ?></td><td><span class="wa-status <?= $row['status']==='Accepted'?'accepted':'' ?>"><?= h($row['status']) ?></span></td><td><?= h($row['detail']) ?></td><td><?= h($row['created_at']) ?></td></tr><?php endforeach; ?>
  <?php if(!$logs): ?><tr><td colspan="5" class="wa-empty"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11a9 8 0 0 1-9 8H8l-5 3 1-6a8 8 0 0 1-1-5 9 8 0 0 1 18 0zM8 11h.01m4 0h.01m4 0h.01"/></svg><strong>No notifications yet</strong></td></tr><?php endif; ?>
  </tbody></table></div>
  <p class="wa-log-note">Accepted means Meta accepted the request; it does not confirm handset delivery.</p>
 </section>
</div>
<?php admin_footer(); ?>
