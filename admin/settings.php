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
?>
<form class="form" method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <section class="panel">
    <h2>Order Form</h2>
    <label>Order Form Status<select name="order_form_enabled"><option value="1" <?= ($s['order_form_enabled']??'1')==='1'?'selected':'' ?>>Active</option><option value="0" <?= ($s['order_form_enabled']??'1')==='0'?'selected':'' ?>>Deactivated</option></select></label>
    <p class="muted">When deactivated, online orders and cart controls are disabled. Customers can still browse the menu and contact you on WhatsApp.</p>
  </section>
  <?php foreach ($textFields as $groupName => $group): ?>
  <section class="panel">
    <h2><?= h($groupName) ?></h2>
    <?php foreach ($group as $key => [$label, $hint, $type]): ?>
      <label><?= h($label) ?> <small class="muted"><?= h($hint) ?></small>
        <?php if ($type === 'textarea'): ?>
          <textarea name="<?= $key ?>" rows="9"><?= h($s[$key] ?? '') ?></textarea>
        <?php else: ?>
          <input name="<?= $key ?>" value="<?= h($s[$key] ?? '') ?>">
        <?php endif; ?>
      </label>
    <?php endforeach; ?>
  </section>
  <?php endforeach; ?>

  <section class="panel">
    <h2>Logo</h2>
    <div class="photo-grid">
    <?php foreach ($imageFields as $key => [$label, $hint]): ?>
      <div class="photo-card">
        <b><?= h($label) ?></b>
        <img id="p-<?= $key ?>" src="<?= img($s[$key] ?? '') ?>" alt="">
        <label class="btn ghost sm">Replace photo<input type="file" name="<?= $key ?>" accept="image/*" data-preview="p-<?= $key ?>" hidden></label>
        <small class="muted"><?= h($hint) ?></small>
      </div>
    <?php endforeach; ?>
    </div>
  </section>

  <div class="form-actions sticky"><button class="btn" type="submit">Save all changes</button></div>
</form>
<?php admin_footer();
