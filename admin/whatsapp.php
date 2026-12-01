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
 if($enable&&(!$nums||!$phone||empty(config()['whatsapp_token'])||!function_exists('curl_init'))){flash('Configure API credentials and recipient numbers before enabling.','error');redirect('whatsapp.php');}
 $values=['wa_notify_recipients'=>json_encode($nums),'wa_phone_id'=>$phone,'wa_template'=>$template,'wa_language'=>$lang,'wa_api_version'=>$version,'wa_notify_enabled'=>$enable?'1':'0'];
 foreach($values as $k=>$v)save_setting($k,$v);
 flash('WhatsApp settings saved.');redirect('whatsapp.php');
}
$nums=wa_notify_recipients();
$stats=q("SELECT COUNT(*) AS total, COALESCE(SUM(CASE WHEN status='Accepted' THEN 1 ELSE 0 END),0) AS accepted, COALESCE(SUM(CASE WHEN status='Failed' THEN 1 ELSE 0 END),0) AS failed FROM whatsapp_notifications")->fetch();
$search=trim(substr((string)($_GET['search']??''),0,100));
$status=(string)($_GET['status']??'');
if(!in_array($status,['Accepted','Failed'],true))$status='';
$where=[];$params=[];
if($search!==''){
 $term=ltrim($search,'#');
 if(ctype_digit($term) && (str_starts_with($search,'#') || strlen($term)<4)){ $where[]='order_id=?';$params[]=$term; }
 elseif(ctype_digit($term)){ $where[]='(order_id=? OR recipient LIKE ?)';$params[]=$term;$params[]='%'.$term.'%'; }
 else {$where[]='recipient LIKE ?';$params[]='%'.$term.'%';}
}
if($status!==''){$where[]='status=?';$params[]=$status;}
$clause=$where?' WHERE '.implode(' AND ',$where):'';
$filtered=(int)q('SELECT COUNT(*) FROM whatsapp_notifications'.$clause,$params)->fetchColumn();
$perPage=25;$pages=max(1,(int)ceil($filtered/$perPage));
$page=max(1,min($pages,(int)($_GET['page']??1)));
$offset=($page-1)*$perPage;
$logs=q('SELECT * FROM whatsapp_notifications'.$clause.' ORDER BY order_id DESC,id DESC LIMIT '.$perPage.' OFFSET '.$offset,$params)->fetchAll();
$groups=[];
foreach($logs as $row)$groups[(string)$row['order_id']][]=$row;
$logUrl=fn(int $n)=>'whatsapp.php?'.http_build_query(['search'=>$search,'status'=>$status,'page'=>$n]).'#notification-log';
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
.wa-head h2{margin:0;font-size:18px;line-height:1.4;color:var(--berry)}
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
.wa-save{min-width:180px}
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
/* Compact settings and grouped notification report */
.wa-page .panel{padding:16px 20px}
.wa-head{margin-bottom:10px}
.wa-toggle-row{padding:9px 0}
.wa-recipients,.wa-api{gap:10px 18px;padding:10px 0}
.wa-recipients{grid-template-columns:repeat(4,minmax(0,1fr));border-bottom:0}
.wa-page input:not([type=checkbox]),.wa-page select{height:36px;font-size:13px}
.wa-log-top{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:14px}
.wa-log-top .wa-head{margin:0}
.wa-metrics{display:grid;grid-template-columns:repeat(3,minmax(120px,1fr));gap:10px;flex:1;max-width:720px}
.wa-metric{display:flex;align-items:center;gap:10px;border:1px solid #f4d8e3;border-radius:11px;padding:9px 12px;background:#fff4f8;color:var(--berry)}
.wa-metric .wa-icon{width:36px;height:36px;border-radius:50%;background:#f9dce9;color:inherit}
.wa-metric span.wa-metric-label{display:block;font-size:12px;font-weight:500}
.wa-metric b{display:block;font-size:24px;line-height:1.15;font-weight:600}
.wa-metric.good{background:#edf8f0;border-color:#cde8d5;color:#206a38}
.wa-metric.good .wa-icon{background:#d7efde}
.wa-metric.bad{background:#fff0f2;border-color:#f5d3d9;color:#b61d3d}
.wa-metric.bad .wa-icon{background:#fbd9e1}
.wa-filters{display:flex;align-items:center;gap:10px;margin-bottom:12px}
.wa-search{position:relative;flex:1;min-width:0}
.wa-search svg{position:absolute;left:11px;top:8px;width:19px;height:19px;color:var(--muted)}
.wa-page .wa-search input{padding-left:36px}
.wa-filters select{width:160px;flex:none}
.wa-log-wrap{max-height:560px;scroll-margin-top:16px}
.wa-log{border-collapse:separate;border-spacing:0;table-layout:fixed;min-width:620px}
.wa-log th{position:sticky;top:0;z-index:2;padding:10px 12px}
.wa-log th:nth-child(1){width:12%}
.wa-log th:nth-child(2){width:24%}
.wa-log th:nth-child(3){width:20%}
.wa-log th:nth-child(4){width:28%}
.wa-log th:nth-child(5){width:16%}
.wa-log td{padding:8px 12px;font-variant-numeric:tabular-nums}
.wa-log tbody tr:nth-child(even) td{background:#fdf8fa}
.wa-log tbody tr.wa-group-start td{border-top:1.5px solid #e4b7c9}
.wa-log td.wa-order{background:#fceaf1!important;color:var(--berry);font-weight:600;font-size:16px;text-align:center;border-right:1px solid var(--line)}
.wa-log tbody td{border-right:1px solid var(--line)}
.wa-log tbody td:last-child{border-right:0}
.wa-log tbody td+td{border-left:0}
.wa-log td:nth-child(4){min-width:0;overflow-wrap:normal}
.wa-log th:last-child,.wa-log .wa-ref{text-align:center}
.wa-log .wa-date{white-space:nowrap}
.wa-status{display:inline-flex;align-items:center;gap:5px;border:1px solid #f4cbd4;border-radius:20px;padding:2px 9px;background:#fff0f2;font-size:12px}
.wa-status.accepted{background:#e7f6eb;border-color:#c7e6cf}
.wa-status svg{width:13px;height:13px}
.wa-view{display:inline-flex;align-items:center;justify-content:center;gap:5px;background:white;color:var(--berry);border:1px solid var(--line);border-radius:18px;padding:3px 12px;font:inherit;font-size:12px;cursor:pointer}
.wa-view:hover{background:var(--blush)}
.wa-view svg{width:16px;height:16px}
.wa-pagination{display:flex;align-items:center;justify-content:flex-end;gap:12px;margin-top:12px;flex-wrap:wrap;font-size:12px;color:var(--muted)}
.wa-pagination nav{display:flex;align-items:center;gap:8px}
.wa-dialog{border:1px solid var(--line);border-radius:16px;padding:24px;width:min(560px,calc(100% - 32px));color:var(--ink);background:white;box-shadow:0 14px 60px #0003}
.wa-dialog::backdrop{background:#25101970}
.wa-dialog h2{margin:0;font-size:18px}
.wa-dialog-top{display:flex;justify-content:space-between;align-items:center;margin-bottom:14px}
.wa-close{border:0;background:transparent;color:var(--berry);font-size:25px;cursor:pointer}
.wa-ref-body{background:#fdf5f8;border:1px solid var(--line);border-radius:9px;padding:14px;white-space:pre-wrap;overflow-wrap:anywhere;font-size:13px;margin:12px 0}
@media(max-width:1100px){.wa-recipients{grid-template-columns:repeat(2,minmax(0,1fr))}.wa-metrics{max-width:none}}
@media(max-width:600px){.wa-page .panel{padding:14px}.wa-recipients,.wa-api{grid-template-columns:1fr}.wa-metrics{grid-template-columns:repeat(3,minmax(0,1fr));width:100%;gap:6px}.wa-metric{padding:8px;gap:4px;flex-direction:column;align-items:flex-start}.wa-metric span.wa-metric-label{font-size:10px}.wa-metric b{font-size:20px}.wa-metric .wa-icon{width:28px;height:28px}.wa-filters{flex-wrap:wrap}.wa-filters .wa-search{flex-basis:100%}.wa-filters select{flex:1}.wa-log-top{gap:10px}}
</style>
<div class="wa-page">
 <section class="panel" id="notification-log">
  <div class="wa-log-top">
   <div class="wa-head"><h2>Notification Log</h2></div>
   <div class="wa-metrics">
    <div class="wa-metric"><span class="wa-icon"><svg viewBox="0 0 24 24"><path d="m22 2-7 20-4-9-9-4 20-7zM11 13 22 2"/></svg></span><div><span class="wa-metric-label">Total Notifications</span><b><?= (int)$stats['total'] ?></b></div></div>
    <div class="wa-metric good"><span class="wa-icon"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span><div><span class="wa-metric-label">Accepted</span><b><?= (int)$stats['accepted'] ?></b></div></div>
    <div class="wa-metric bad"><span class="wa-icon"><svg viewBox="0 0 24 24"><path d="m6 6 12 12M18 6 6 18"/></svg></span><div><span class="wa-metric-label">Failed</span><b><?= (int)$stats['failed'] ?></b></div></div>
   </div>
  </div>
  <form method="get" action="whatsapp.php#notification-log" class="wa-filters">
   <div class="wa-search"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10" cy="10" r="6"/><path d="m15 15 6 6"/></svg><input type="search" name="search" aria-label="Search notifications" placeholder="Search by Order ID or Recipient..." value="<?= h($search) ?>"></div>
   <select name="status" aria-label="Filter API status"><option value="">All Statuses</option><?php foreach(['Accepted','Failed'] as $choice): ?><option value="<?= h($choice) ?>" <?= $status===$choice?'selected':'' ?>><?= h($choice) ?></option><?php endforeach; ?></select>
   <noscript><button class="btn sm" type="submit">Search</button></noscript>
   <?php if($search!==''||$status!==''): ?><a class="btn ghost sm" href="whatsapp.php#notification-log">Clear</a><?php endif; ?>
  </form>
  <div class="wa-log-wrap"><table class="wa-log"><thead><tr><th>Order ID</th><th>Recipient</th><th>API Status</th><th>Date &amp; Time</th><th>Reference</th></tr></thead>
  <?php foreach($groups as $order=>$rows): ?><tbody>
  <?php foreach($rows as $i=>$row): $accepted=$row['status']==='Accepted';$ts=strtotime($row['created_at']); ?>
   <tr class="<?= $i===0?'wa-group-start':'' ?>">
    <?php if($i===0): ?><td class="wa-order" rowspan="<?= count($rows) ?>">#<?= h($order) ?></td><?php endif; ?>
    <td><?= h($row['recipient']) ?></td>
    <td><span class="wa-status <?= $accepted?'accepted':'' ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><?php if($accepted): ?><path d="m8 12 3 3 5-6"/><?php else: ?><path d="m9 9 6 6m0-6-6 6"/><?php endif; ?></svg><?= h($row['status']) ?></span></td>
    <td class="wa-date"><?= h($ts!==false?date('d/m/Y H:i:s',$ts):$row['created_at']) ?></td>
    <td class="wa-ref"><button type="button" class="wa-view" data-reference="<?= h($row['detail']) ?>" data-order="<?= h($order) ?>" data-recipient="<?= h($row['recipient']) ?>" data-status="<?= h($row['status']) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>View</button></td>
   </tr>
  <?php endforeach; ?></tbody><?php endforeach; ?>
  <?php if(!$logs): ?><tbody><tr><td colspan="5" class="wa-empty"><strong><?= $filtered?'No records on this page':'No matching notifications' ?></strong></td></tr></tbody><?php endif; ?>
  </table></div>
  <div class="wa-pagination"><nav aria-label="Notification pages"><?php if($page>1): ?><a class="btn ghost sm" href="<?= h($logUrl($page-1)) ?>">Previous</a><?php endif; ?><span>Page <?= $page ?> of <?= $pages ?></span><?php if($page<$pages): ?><a class="btn ghost sm" href="<?= h($logUrl($page+1)) ?>">Next</a><?php endif; ?></nav></div>
 </section>
 <div class="wa-token <?= $tokenConfigured?'':'missing' ?>">
  <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><?php if($tokenConfigured): ?><path d="m7 12 3 3 7-7"/><?php else: ?><path d="M12 7v6m0 3h.01"/><?php endif; ?></svg>
  <strong>API Token: <?= $tokenConfigured?'Configured':'Not configured' ?></strong>
 </div>
 <section class="panel">
  <div class="wa-head"><div><h2>Notification Settings</h2></div></div>
  <form method="post"><?= csrf_field() ?>
   <div class="wa-toggle-row"><div><label for="wa-enabled">Enable Order Notifications</label></div><input id="wa-enabled" class="wa-switch" type="checkbox" role="switch" name="enabled" <?= setting('wa_notify_enabled')==='1'?'checked':'' ?>></div>
   <div class="wa-recipients">
    <?php for($i=0;$i<4;$i++): ?><label>Recipient <?= $i+1 ?><input name="recipients[]" type="tel" placeholder="+91" value="<?= h($nums[$i]??'') ?>"></label><?php endfor; ?>
   </div>
   <div class="wa-api">
    <label>Phone Number ID<input name="phone_id" inputmode="numeric" value="<?= h(setting('wa_phone_id')) ?>"></label>
    <label>Approved Template Name<input name="template" required value="<?= h(setting('wa_template','bliss_bites_new_order')) ?>"></label>
    <label>Template Language<input name="language" required value="<?= h(setting('wa_language','en')) ?>"></label>
    <label>Graph API Version<input name="version" required value="<?= h(setting('wa_api_version','v26.0')) ?>"></label>
   </div>
   <button class="btn wa-save" type="submit"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h12l4 4v14H3V3zM7 3v7h10V3M7 21v-7h10v7"/></svg> Save Settings</button>
  </form>
 </section>
 <dialog class="wa-dialog" id="wa-reference-dialog"><div class="wa-dialog-top"><h2>Reference</h2><button class="wa-close" type="button" aria-label="Close">×</button></div><p id="wa-reference-meta"></p><div class="wa-ref-body" id="wa-reference-text"></div><button class="btn ghost sm" type="button" id="wa-copy-reference">Copy Reference</button></dialog>
</div>
<script>
(()=>{const d=document.getElementById('wa-reference-dialog'),body=document.getElementById('wa-reference-text'),meta=document.getElementById('wa-reference-meta'),copy=document.getElementById('wa-copy-reference');document.getElementById('notification-log').addEventListener('click',e=>{const b=e.target.closest('.wa-view');if(!b)return;body.textContent=b.dataset.reference||'—';meta.textContent='Order #'+b.dataset.order+' · '+b.dataset.recipient+' · '+b.dataset.status;copy.textContent='Copy Reference';d.showModal()});d.querySelector('.wa-close').onclick=()=>d.close();d.addEventListener('click',e=>{if(e.target===d)d.close()});copy.onclick=async()=>{try{await navigator.clipboard.writeText(body.textContent);copy.textContent='Copied'}catch(e){copy.textContent='Select text to copy'}}})();
</script>

<script>
(()=>{
 const section=document.getElementById('notification-log'),form=section.querySelector('.wa-filters'),input=form.elements.search,status=form.elements.status;
 let timer,controller,serial=0;
 async function refresh(page=1){
  clearTimeout(timer);
  if(controller)controller.abort();
  controller=new AbortController();
  const seq=++serial;
  const url=new URL(form.action,location.href);
  url.search=new URLSearchParams({search:input.value.trim(),status:status.value,page:String(page)}).toString();
  section.setAttribute('aria-busy','true');
  try{
   const response=await fetch(url,{signal:controller.signal,credentials:'same-origin',cache:'no-store'});
   if(!response.ok)throw Error('Search failed');
   const doc=new DOMParser().parseFromString(await response.text(),'text/html');
   const table=doc.querySelector('#notification-log .wa-log-wrap'),pagination=doc.querySelector('#notification-log .wa-pagination');
   if(!table||!pagination)throw Error('Search unavailable');
   if(seq!==serial)return;
   section.querySelector('.wa-log-wrap').replaceWith(table);
   section.querySelector('.wa-pagination').replaceWith(pagination);
   const oldClear=form.querySelector('a'),newClear=doc.querySelector('.wa-filters a');
   if(oldClear)oldClear.remove();
   if(newClear)form.append(newClear);
   history.replaceState(history.state,'',url.pathname+url.search+location.hash);
  }catch(e){if(e.name!=='AbortError'&&seq===serial){location.href=url.href;}}
  finally{if(seq===serial)section.removeAttribute('aria-busy');}
 }
 input.addEventListener('input',()=>{clearTimeout(timer);if(controller)controller.abort();serial++;timer=setTimeout(()=>refresh(),250)});
 status.addEventListener('change',()=>refresh());
 form.addEventListener('submit',e=>{e.preventDefault();refresh()});
 section.addEventListener('click',e=>{const a=e.target.closest('.wa-pagination a,.wa-filters a');if(!a)return;e.preventDefault();if(a.closest('.wa-filters')){input.value='';status.value='';refresh();input.focus()}else refresh(Number(new URL(a.href).searchParams.get('page'))||1)});
})();
</script>
<?php admin_footer(); ?>
