<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';
require_login();

$textFields = [
    'Contact & links' => [
        'whatsapp_number'  => ['WhatsApp number', 'With country code, e.g. 91 98765 43210', 'input'],
        'whatsapp_message' => ['Pre-filled WhatsApp message', 'The text customers see when they tap “Order on WhatsApp”', 'input'],
        'instagram_handle' => ['Instagram username', 'Without @, e.g. blissbites', 'input'],
        'delivery_area'    => ['Delivery city', 'Shown as “… Delivery” on the website', 'input'],
    ],
    'Top banner' => [
        'hero_tagline' => ['Tagline (computer)', 'Under the big logo, e.g. Homemade Brownies, Cakes and more, baked with Love', 'input'],
        'hero_title'   => ['Headline (phone)', 'Big heading on phones, e.g. Homemade Brownies, Cakes & More', 'input'],
    ],
    'About section' => [
        'about_subtitle' => ['Highlighted line', 'e.g. Made with Love, Baked with Happiness', 'input'],
        'about_text'     => ['About text', 'Leave an empty line between paragraphs', 'textarea'],
        'about_quote'    => ['Closing line', 'e.g. Because at Bliss Bites, every bite brings a smile!', 'input'],
    ],
];
$imageFields = [
    'brand_logo' => ['Original brand logo', 'Upload a transparent PNG logo to preserve its transparent background'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (isset($_POST['order_form_enabled'])) save_setting('order_form_enabled', $_POST['order_form_enabled'] === '0' ? '0' : '1');
    foreach ($textFields as $group) {
        foreach ($group as $key => $_) {
            $v = trim(str_replace("\r\n", "\n", (string)($_POST[$key] ?? '')));
            if ($key === 'instagram_handle') $v = ltrim(preg_replace('~^https?://(www\.)?instagram\.com/~i', '', rtrim($v, '/')), '@');
            save_setting($key, mb_substr($v, 0, 5000));
        }
    }
    $ok = true;
    foreach ($imageFields as $key => $_) {
        if (!has_upload($key)) continue;
        try {
            if ($key === 'brand_logo' && (new finfo(FILEINFO_MIME_TYPE))->file($_FILES[$key]['tmp_name']) === 'image/png') {
                $file = $_FILES[$key];
                if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name']) || $file['size'] > MAX_UPLOAD_BYTES) throw new RuntimeException('Invalid logo upload.');
                $info = @getimagesize($file['tmp_name']);
                if (!$info || $info[2] !== IMAGETYPE_PNG || $info[0]*$info[1] > 30000000) throw new RuntimeException('Invalid PNG logo.');
                if (!is_dir(ROOT.'/uploads') && !mkdir(ROOT.'/uploads',0755,true)) throw new RuntimeException('Could not create uploads folder.');
                $new = 'uploads/logo-'.bin2hex(random_bytes(8)).'.png';
                if (!move_uploaded_file($file['tmp_name'],ROOT.'/'.$new)) throw new RuntimeException('Could not save logo.');
            } else {
                $new = save_image($_FILES[$key]);
            }
            delete_image(setting($key));
            save_setting($key, $new);
        } catch (RuntimeException $e) { flash($imageFields[$key][0] . ': ' . $e->getMessage(), 'err'); $ok = false; }
    }
    if ($ok) flash('Website content saved. Open the website to see your changes.');
    redirect('settings.php');
}

$s = settings(true);
admin_header('Website Content', 'settings.php');
$activeOrders=($s['order_form_enabled']??'1')==='1';
$icons=[
 'whatsapp_number'=>'M21 11a9 9 0 0 1-13 8l-5 2 1-5A9 9 0 1 1 21 11zM8 7c-3 4 4 11 8 8l1-2-3-2-1 2-3-3 1-1-2-3z',
 'whatsapp_message'=>'M3 4h18v13H9l-6 4zM7 8h10M7 12h7',
 'instagram_handle'=>'M3 3h18v18H3zM16 12a4 4 0 1 1-8 0 4 4 0 0 1 8 0zM17 7h.01',
 'delivery_area'=>'M20 10c0 6-8 11-8 11S4 16 4 10a8 8 0 0 1 16 0zM15 10a3 3 0 1 1-6 0 3 3 0 0 1 6 0z',
 'hero_tagline'=>'M3 4h18v16H3zM6 15l4-4 3 3 3-5 3 6',
 'hero_title'=>'M5 4h14M12 4v16M8 20h8',
 'about_subtitle'=>'M4 5h16M4 10h16M4 15h10',
 'about_text'=>'M4 4h16v16H4zM7 8h10M7 12h10M7 16h7',
 'about_quote'=>'M4 6h6v7H5l-1 5M14 6h6v7h-5l-1 5'
];
$groupIcons=['Contact & links'=>'M10 8l3-3a4 4 0 0 1 6 6l-3 3M14 16l-3 3a4 4 0 0 1-6-6l3-3M9 15l6-6','Top banner'=>'M3 4h18v13H3zM8 21h8M12 17v4','About section'=>'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM12 10v6M12 7h.01'];
$descriptions=['Contact & links'=>'Manage how customers can contact and find you on different platforms.','Top banner'=>'Manage the headline and tagline displayed on your website.','About section'=>'Manage your brand story and introduction.'];
?>
<style>
.content:has(.website-settings){max-width:none;min-width:0}
.content:has(.website-settings) .page-head{position:relative;align-items:center;padding:20px 22px;background:linear-gradient(115deg,#fff 0%,#fce8f0 100%);border:1px solid var(--line);border-radius:18px;margin-bottom:8px}
.content:has(.website-settings) .page-head h1{font-size:1.85rem}
.website-settings{display:grid;gap:16px}
.ws-intro{font-size:13px;color:#75636b;margin:0 4px 2px}
.website-settings .panel{margin:0;padding:20px 24px;border-radius:18px;box-shadow:0 4px 18px rgba(155,15,69,.04)}
.ws-head{display:flex;align-items:center;gap:13px;margin-bottom:16px}
.ws-head h2{margin:0;font-size:19px;color:var(--berry)}
.ws-head p{font-size:13px;color:#75636b;margin-top:2px}
.ws-icon{display:grid;place-items:center;flex:none;width:44px;height:44px;background:#fce4ed;color:var(--pink);border-radius:12px}
.ws-icon svg,.ws-save svg{width:23px;height:23px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.website-settings .ws-field{display:grid;grid-template-columns:minmax(230px, .9fr) minmax(0,1.5fr);align-items:center;gap:20px;background:#fdf8fa;border:1px solid #f6e2e9;border-radius:12px;padding:12px 16px;margin:0 0 9px}
.website-settings .ws-field:last-child{margin-bottom:0}
.ws-label{display:flex;align-items:center;gap:12px;min-width:0}
.ws-label b{display:block;font-weight:600;font-size:14px}
.ws-label small{display:block;color:#75636b;font-size:12px;font-weight:400;margin-top:2px}
.website-settings .ws-field input,.website-settings .ws-field select,.website-settings .ws-field textarea{min-width:0;border-radius:9px;font-size:14px;background:white;padding:10px 12px}
.ws-field textarea{min-height:120px}
.ws-logo{display:flex;align-items:center;gap:22px;flex-wrap:wrap}
.ws-logo img{width:145px;height:115px;object-fit:contain;background:white;border:1px solid var(--line);border-radius:12px}
.ws-logo label{margin:8px 0;display:inline-flex;flex-direction:row}
.ws-logo small{display:block;font-size:12px;color:#75636b}
.ws-actions{position:sticky;bottom:0;z-index:5;padding:14px 0 8px;background:linear-gradient(transparent,var(--bg) 25%);display:flex}
.ws-save{box-shadow:0 4px 12px #c4185c25;font-weight:600;min-width:190px}
@media(max-width:760px){.website-settings .panel{padding:16px}.website-settings .ws-field{grid-template-columns:1fr;gap:8px;padding:12px}.ws-head h2{font-size:17px}.content:has(.website-settings) .page-head{padding:14px}.content:has(.website-settings) .page-head h1{font-size:1.25rem}.ws-icon{width:38px;height:38px}.ws-save{width:100%}}
</style>
<form class="form website-settings" method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <p class="ws-intro">Manage the key content and contact details shown on your website.</p>
  <section class="panel">
    <div class="ws-head"><span class="ws-icon"><svg viewBox="0 0 24 24"><path d="M3 3h18v18H3zM7 9l3 3 7-6M7 17h10"/></svg></span><div><h2>Order Form</h2><p>Control whether customers can submit online orders.</p></div></div>
    <label class="ws-field"><span class="ws-label"><span class="ws-icon"><svg viewBox="0 0 24 24"><path d="M3 4h3l3 12h10l3-9H7M10 21h.01M18 21h.01"/></svg></span><span><b>Order Form Status</b><small>Deactivate online ordering without hiding your menu or WhatsApp contact.</small></span></span><select name="order_form_enabled"><option value="1" <?= $activeOrders?'selected':'' ?>>Active</option><option value="0" <?= !$activeOrders?'selected':'' ?>>Deactivated</option></select></label>
  </section>
  <?php foreach ($textFields as $groupName => $group): ?>
  <section class="panel">
    <div class="ws-head"><span class="ws-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= h($groupIcons[$groupName]) ?>"/></svg></span><div><h2><?= h(ucwords($groupName)) ?></h2><p><?= h($descriptions[$groupName]) ?></p></div></div>
    <?php foreach ($group as $key => [$label, $hint, $type]): ?>
      <label class="ws-field"><span class="ws-label"><span class="ws-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= h($icons[$key]) ?>"/></svg></span><span><b><?= h($label) ?></b><small><?= h($hint) ?></small></span></span>
        <?php if ($type === 'textarea'): ?>
          <textarea name="<?= $key ?>" rows="6"><?= h($s[$key] ?? '') ?></textarea>
        <?php else: ?>
          <input name="<?= $key ?>" value="<?= h($s[$key] ?? '') ?>">
        <?php endif; ?>
      </label>
    <?php endforeach; ?>
  </section>
  <?php endforeach; ?>
  <section class="panel">
    <div class="ws-head"><span class="ws-icon"><svg viewBox="0 0 24 24"><path d="M3 3h18v18H3zM3 18l6-6 4 4 4-6 4 6M8 7h.01"/></svg></span><div><h2>Brand Logo</h2><p>Manage your original Bliss Bites logo.</p></div></div>
    <?php foreach ($imageFields as $key => [$label, $hint]): ?>
    <div class="ws-logo"><img id="p-<?= $key ?>" src="<?= img($s[$key] ?? '') ?>" alt="Original brand logo"><div><b><?= h($label) ?></b><br><label class="btn ghost sm">Replace photo<input type="file" name="<?= $key ?>" accept="image/*" data-preview="p-<?= $key ?>" hidden></label><small><?= h($hint) ?></small></div></div>
    <?php endforeach; ?>
  </section>
  <div class="ws-actions"><button class="btn ws-save" type="submit"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m7 12 3 3 7-7"/></svg>Save all changes</button></div>
</form>
<?php admin_footer();
