<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';
require dirname(__DIR__) . '/inc/instagram.php';
require_login();

if (setting('cron_key') === '') { save_setting('cron_key', bin2hex(random_bytes(16))); settings(true); }

function report_sync(array $r): void {
    if (isset($r['error']))       flash($r['error'], 'err');
    elseif (isset($r['skipped'])) flash('Sync skipped: ' . $r['skipped'] . '.', 'warn');
    else flash("Synced with Instagram: {$r['photos']} photo(s) and {$r['reels']} reel(s) on your website"
             . ($r['added'] ? ", {$r['added']} new" : '') . ($r['removed'] ? ", {$r['removed']} removed" : '') . '.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    switch ($_POST['action'] ?? '') {
        case 'save':
            $tok = preg_replace('/\s+/', '', (string)($_POST['token'] ?? ''));
            if ($tok !== '') {
                save_setting('instagram_token', $tok);
                save_setting('instagram_token_refreshed_at', (string)time());
                save_setting('instagram_token_expires_at', '');
            }
            save_setting('instagram_sync', isset($_POST['enabled']) ? '1' : '0');
            settings(true);
            if (isset($_POST['enabled']) && ig_token() !== '') { report_sync(ig_sync(0)); }
            else flash(isset($_POST['enabled']) ? 'Saved. Paste your access token to start syncing.' : 'Instagram sync switched off.');
            break;
        case 'sync':
            report_sync(ig_sync(0));
            break;
        case 'remove_token':
            foreach (['instagram_token', 'instagram_token_refreshed_at', 'instagram_token_expires_at'] as $k) save_setting($k, '');
            save_setting('instagram_sync', '0');
            flash('Access token removed and sync switched off.');
            break;
    }
    redirect('instagram.php');
}

$s       = settings(true);
$token   = ig_token();
$enabled = ($s['instagram_sync'] ?? '') === '1';
$counts  = ig_counts();
$items   = q('SELECT * FROM instagram_media ORDER BY sort_order')->fetchAll();
$when    = fn($ts) => $ts ? date('d M Y, g:i a', (int)$ts) : '—';
$cronCmd = '/usr/bin/php ' . ROOT . '/cron/instagram-sync.php';
$https   = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
$cronUrl = ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'yourdomain.com') . '/cron/instagram-sync.php?key=' . $s['cron_key'];

admin_header('Instagram Sync', 'instagram.php');
?>
<style>
.content:has(.ig-page){max-width:none;min-width:0}
.ig-page{display:grid;gap:16px;font-size:14px}
.ig-page .panel{margin:0;padding:20px 24px;min-width:0;box-shadow:0 3px 12px rgba(155,15,69,.035)}
.ig-page .stats{margin:0}
.ig-page .stat{display:flex;align-items:center;gap:14px;min-width:0;padding:18px}
.ig-page .stat b{font-size:1.7rem;line-height:1.3}
.ig-page .stat span{font-size:12px}
.ig-page .stat .ig-date{font-size:14px;line-height:1.5}
.ig-icon{display:grid;place-items:center;width:44px;height:44px;flex:none;border-radius:11px;background:#fbe4ed;color:var(--pink)}
.ig-page svg{width:22px;height:22px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.ig-heading{display:flex;align-items:center;gap:12px}
.ig-heading h2{font-size:18px;margin:0;color:var(--berry)}
.ig-panel-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:16px;flex-wrap:wrap}
.ig-toggle-row{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:15px 0;border-top:1px solid var(--line);border-bottom:1px solid var(--line);margin-bottom:16px}
.ig-toggle-row label{margin:0;font-weight:600}
.ig-page .ig-switch{appearance:none;-webkit-appearance:none;width:48px;height:27px;border:0;border-radius:20px;background:#d5c6cc;position:relative;margin:0;flex:none;cursor:pointer;padding:0}
.ig-switch:before{content:"";position:absolute;top:3px;left:3px;width:21px;height:21px;border-radius:50%;background:white;box-shadow:0 1px 4px #0002;transition:transform .15s}
.ig-page .ig-switch:checked{background:var(--pink)}
.ig-switch:checked:before{transform:translateX(21px)}
.ig-token-head{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap}
.ig-token-status{font-size:12px;color:#75636b;font-weight:400}
.ig-token-status.ready{color:#247444}
.ig-page textarea{min-height:58px;border-radius:9px;font-size:14px}
.ig-token-meta{font-size:12px;color:#75636b;margin:0 0 14px}
.ig-actions{display:flex;gap:10px;align-items:center;flex-wrap:wrap}
.ig-page .photo-card img{aspect-ratio:1/1}
.ig-page details summary{cursor:pointer;font-weight:500;color:var(--berry)}
.ig-page details[open] summary{margin-bottom:12px}
.ig-page details .muted{font-size:13px}
.ig-page .alert{margin:0}
@media(max-width:1100px){.ig-page .stats{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:600px){.ig-page .panel{padding:16px}.ig-page .stat{padding:12px;gap:8px}.ig-icon{width:36px;height:36px}.ig-page .stat b{font-size:1.35rem}.ig-page .stat .ig-date{font-size:12px}.ig-page .stat span{font-size:11px}}
</style>
<div class="ig-page">
<div class="stats">
  <div class="stat"><div class="ig-icon"><svg viewBox="0 0 24 24"><path d="M20 7v5h-5M4 17v-5h5M5 9a8 8 0 0 1 13-4l2 3M19 15a8 8 0 0 1-13 4l-2-3"/></svg></div><div><b><?= $enabled && $token ? 'ON' : 'OFF' ?></b><span>Instagram Sync</span></div></div>
  <div class="stat"><div class="ig-icon"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="3"/><path d="m3 17 6-6 4 4 3-3 5 5M8 7h.01"/></svg></div><div><b><?= $counts['photos'] ?></b><span>Photos Synced</span></div></div>
  <div class="stat"><div class="ig-icon"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="3"/><path d="m10 8 6 4-6 4z"/></svg></div><div><b><?= $counts['reels'] ?></b><span>Reels Synced</span></div></div>
  <div class="stat"><div class="ig-icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></div><div><b class="ig-date"><?= h($when($s['instagram_last_ok'] ?? '')) ?></b><span>Last Successful Sync</span></div></div>
</div>
<?php if (!empty($s['instagram_last_error'])): ?>
  <?php $partial = ($s['instagram_last_ok'] ?? '') !== '' && ($s['instagram_last_ok'] ?? '') === ($s['instagram_last_sync'] ?? ''); ?>
  <div class="alert <?= $partial ? 'warn' : 'err' ?>"><b><?= $partial ? 'Note:' : 'Last sync problem:' ?></b> <?= h($s['instagram_last_error']) ?></div>
<?php endif; ?>
<section class="panel">
 <div class="ig-panel-head"><div class="ig-heading"><div class="ig-icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="m10 3-.5 3-2 .9-2.7-1.3-2 3.4 2.4 1.9v2.2l-2.4 1.9 2 3.4 2.7-1.3 2 .9.5 3h4l.5-3 2-.9 2.7 1.3 2-3.4-2.4-1.9v-2.2l2.4-1.9-2-3.4-2.7 1.3-2-.9-.5-3z"/></svg></div><h2>Sync Settings</h2></div>
 <?php if ($token): ?><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="sync"><button class="btn" type="submit">Sync Now</button></form><?php endif; ?></div>
 <form method="post" autocomplete="off">
 <?= csrf_field() ?><input type="hidden" name="action" value="save">
 <div class="ig-toggle-row"><label for="ig-enabled">Enable Instagram Sync</label><input id="ig-enabled" class="ig-switch" type="checkbox" role="switch" name="enabled" <?= $enabled ? 'checked' : '' ?>></div>
 <label for="ig-token"><span class="ig-token-head"><span>Instagram Access Token</span><span class="ig-token-status <?= $token?'ready':'' ?>"><?= $token?'Configured':'Not configured' ?></span></span>
 <textarea id="ig-token" name="token" rows="2" placeholder="<?= $token ? 'Leave empty to keep saved token' : 'Paste access token' ?>"></textarea></label>
 <?php if($token): ?><p class="ig-token-meta">Last renewed: <?= h($when($s['instagram_token_refreshed_at'] ?? '')) ?><?php if(!empty($s['instagram_token_expires_at'])): ?> · Valid until <?= h(date('d/m/Y',(int)$s['instagram_token_expires_at'])) ?><?php endif; ?></p><?php endif; ?>
 <div class="ig-actions"><button class="btn" type="submit"><svg viewBox="0 0 24 24"><path d="M5 3h12l4 4v14H3V3zM7 3v7h10V3M7 21v-7h10v7"/></svg>Save Settings</button>
 <?php if($token): ?><button class="btn ghost danger" type="submit" name="action" value="remove_token" onclick="return confirm('Remove the saved Instagram token and disable sync?')">Remove Token</button><?php endif; ?></div>
 </form>
</section>
<?php if ($items): ?>
<section class="panel"><div class="ig-panel-head"><div class="ig-heading"><div class="ig-icon"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="12" cy="12" r="4"/><path d="M17 7h.01"/></svg></div><h2>Synced Media</h2></div></div>
 <div class="photo-grid"><?php foreach ($items as $it): ?><a class="photo-card" href="<?= h($it['permalink'] ?: '#') ?>" target="_blank" rel="noopener" style="text-decoration:none;color:inherit"><img src="<?= img($it['image']) ?>" alt=""><small><?= h(mb_strimwidth((string)$it['caption'],0,80,'…')) ?></small></a><?php endforeach; ?></div>
</section>
<?php endif; ?>
<section class="panel"><details><summary>Advanced Setup</summary>
 <p class="muted">Optional Hostinger cron job: every 5 minutes (*/5 * * * *).</p><pre class="code"><?= h($cronCmd) ?></pre>
 <p class="muted">Alternative private cron URL. Do not share.</p><pre class="code"><?= h($cronUrl) ?></pre>
 <p class="muted">Create or manage your Instagram access token in <a href="https://developers.facebook.com/apps" target="_blank" rel="noopener">Meta for Developers</a>.</p>
</details></section>
</div>
<?php admin_footer();
