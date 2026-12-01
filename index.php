<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/instagram.php';

$menu    = q("SELECT * FROM menu_items WHERE active=1 AND category<>? ORDER BY sort_order, id", ['Other'])->fetchAll();
$groups=[]; foreach ($menu as $m) $groups[$m['category']][]=$m;
$brandLogo=setting('brand_logo');
$gallery = q('SELECT * FROM gallery ORDER BY sort_order, id')->fetchAll();
$stories = q('SELECT * FROM stories ORDER BY sort_order, id')->fetchAll();

// Instagram sync affects Baking Stories only; the homepage uses the managed Gallery.
if (ig_enabled()) {
    $igReels  = q("SELECT image, caption, permalink AS link FROM instagram_media WHERE kind = 'reel' ORDER BY sort_order LIMIT 10")->fetchAll();
    if ($igReels)  $stories = $igReels;
}
$shortCap = fn(?string $c, string $fallback) => ($c = trim(preg_replace('/\s+/', ' ', (string)$c))) !== '' ? mb_strimwidth($c, 0, 110, '…') : $fallback;

$wa = whatsapp_link();
$ig = instagram_link();
$aboutParas = array_filter(array_map('trim', preg_split("/\R\s*\R/", setting('about_text'))));

// "Because at Bliss Bites, every bite brings a smile!" → pink "Bliss", line break after the comma on phones
$quote = h(setting('about_quote'));
$quote = preg_replace('/\bBliss\b/', '<em>Bliss</em>', $quote, 1);
$quote = preg_replace('/,\s*/', ',<br class="mobile-only"> ', $quote, 1);

$ordersEnabled = setting('order_form_enabled','1') === '1';
$enqSent  = isset($_GET['sent']);
$enqError = $_SESSION['enq_error'] ?? '';
$old      = $_SESSION['enq_old'] ?? [];
unset($_SESSION['enq_error'], $_SESSION['enq_old']);
$o = fn(string $k) => h($old[$k] ?? '');

$heroPhotos = [];
foreach ($gallery as $g) {
    $src = trim((string)($g['image'] ?? ''));
    if ($src !== '') $heroPhotos[$src] = (string)($g['caption'] ?? '');
}
if (count($heroPhotos) < 4) {
    foreach ($menu as $m) {
        $src = trim((string)($m['image'] ?? ''));
        if ($src !== '' && !str_starts_with($src,'images/menu-')) $heroPhotos[$src] = (string)$m['name'];
    }
}
if (!$heroPhotos && ($heroImg = setting('authentic_hero'))) $heroPhotos[$heroImg] = 'Bliss Bites';
$deliveryArea = setting('delivery_area', 'Guwahati');
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Bliss Bites by Nutan Jain</title>
  <meta name="description" content="Bliss Bites by Nutan Jain – a home-based bakery in <?= h($deliveryArea) ?>. Homemade brownies, brownie cakes, dry cakes and more, baked with love.">
  <meta name="theme-color" content="#c2185b">
  <link rel="icon" href="<?= h($brandLogo ?: 'images/favicon.svg') ?>">
  <link rel="stylesheet" href="css/style.css?v=4">
  <style>
/* Homepage photo showcase */
.hero.hero-showcase{display:block;min-height:0;padding:24px 0 62px;background:radial-gradient(ellipse at 50% 65%,#fff5f7 0,#fbdce6 64%,#f8d0de 100%);overflow:hidden}
.hero.hero-showcase .hero-inner{width:100%;position:relative;z-index:2}
.hero.hero-showcase .hero-copy{width:100%;padding:12px 0 15px;align-items:center;text-align:center}
.hero-showcase .showcase-tag{display:block;font-family:var(--serif);font-size:clamp(1.35rem,2.5vw,2rem);line-height:1.35;font-weight:500;color:var(--ink);margin:12px 0 24px}
.hero-showcase .heart-rule{margin:8px 0 2px}
.hero-showcase .heart-rule::before,.hero-showcase .heart-rule::after{width:clamp(45px,8vw,100px)}
.showcase{position:relative;width:100%;z-index:2}
.showcase-window{overflow:hidden;position:relative;padding:16px 0 22px;touch-action:pan-y;mask-image:linear-gradient(90deg,transparent,#000 6%,#000 94%,transparent)}
.showcase-track{display:flex;align-items:center;gap:clamp(10px,1.6vw,23px);width:max-content;will-change:transform}
.showcase-card{flex:none;width:clamp(170px,24vw,345px);height:clamp(176px,24vw,340px);border:3px solid rgba(255,255,255,.85);border-radius:28px;overflow:hidden;background:#f8d0de;box-shadow:0 12px 22px rgba(145,31,80,.12);transform:rotate(-3deg)}
.showcase-card:nth-child(even){transform:rotate(3deg)}
.showcase-card img{display:block;width:100%;height:100%;object-fit:cover}
.showcase-arrow{position:absolute;top:46%;transform:translateY(-50%);z-index:3;width:48px;height:48px;border:0;border-radius:50%;background:rgba(255,255,255,.93);color:#c2185b;box-shadow:0 3px 14px #b72d6420;cursor:pointer;display:grid;place-items:center}
.showcase-arrow svg{width:24px;height:24px}
.showcase-prev{left:clamp(8px,2vw,30px)}.showcase-next{right:clamp(8px,2vw,30px)}
.showcase-controls{display:flex;justify-content:center;align-items:center;gap:10px;margin:0 0 12px}
.showcase-dot{width:10px;height:10px;background:#eaa3ba;border:0;border-radius:50%;padding:0;cursor:pointer}
.showcase-dot[aria-current=true]{background:#c2185b}
@media(max-width:820px){.hero.hero-showcase{padding:10px 0 22px}.hero.hero-showcase::after{height:24px}.section.menu#menu{padding-top:24px}.showcase-window{padding:12px 0 15px}.showcase-card{width:clamp(150px,45vw,260px);height:clamp(165px,47vw,270px);border-radius:20px}.showcase-arrow{width:36px;height:36px}.showcase-arrow svg{width:20px;height:20px}.hero.hero-showcase .hero-copy{padding:5px 0 4px}.hero-showcase .showcase-tag{font-size:1.25rem;margin:10px 0 8px}}
.brand-original{mix-blend-mode:multiply;background:transparent;width:auto;max-width:150px;max-height:90px;object-fit:contain}.hero .brand-original{max-width:290px;max-height:230px}
.catalogue-tabs{display:flex;gap:8px;flex-wrap:wrap;justify-content:center;margin:20px 0}.catalogue-tabs button{font:inherit;border:1px solid #ebc6d3;border-radius:30px;background:white;color:var(--berry);padding:8px 15px;cursor:pointer}.catalogue-tabs button[aria-pressed=true]{background:var(--pink);color:white}
.catalogue-group{margin:24px 0}.catalogue-group h3{color:var(--berry);margin-bottom:12px}.catalogue-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.catalogue-item{display:flex;align-items:center;gap:14px;padding:14px;background:white;border:1px solid #f1d2dd;border-radius:14px}.catalogue-item img{width:90px;height:90px;object-fit:cover;border-radius:10px}.catalogue-item .detail{flex:1;min-width:0}.catalogue-item h4{margin:0 0 4px}.catalogue-item p{font-size:.85rem}.catalogue-price{color:var(--berry);font-weight:600}.catalogue-item button{font-size:.8rem;white-space:nowrap}.qty-control{background:#c2185b;color:#fff;display:inline-flex;align-items:center;justify-content:center;gap:0;border:1.5px solid #c2185b;border-radius:24px;color:#fff;flex:none;min-height:40px}.qty-control[hidden],.catalogue-item button[hidden]{display:none!important}.qty-control button{border:0;background:transparent;color:inherit;font-size:20px;line-height:1;min-width:32px;height:38px;cursor:pointer;padding:0}.qty-control output{font-weight:600;min-width:24px;text-align:center;font-variant-numeric:tabular-nums}.qty-control button:focus-visible{outline:2px solid #fff;outline-offset:-3px}.qty-control button:disabled{opacity:.4;cursor:default}@media(max-width:420px){.qty-control button{min-width:28px}.qty-control output{min-width:20px}}.order-products{display:grid;gap:9px}.order-products label{display:grid;grid-template-columns:1fr 90px;align-items:center;gap:10px}.order-products input{width:90px}.order-products #product-search{width:100%;min-width:0;box-sizing:border-box}.product-picker-row{display:flex;gap:10px;align-items:center;min-width:0}.product-picker-row select{flex:1;min-width:0;width:100%}.product-picker-row button{flex:none}.product-combo{position:relative;flex:1;min-width:0}.product-combo #product-picker{display:none!important}.product-combo #product-search{padding-right:32px}.product-combo:after{content:"⌄";position:absolute;right:12px;top:12px;pointer-events:none;color:#a90e4c}#product-results{position:absolute;top:calc(100% + 4px);left:0;right:0;max-height:280px;overflow:auto;background:#fff;border:1px solid #edc4d3;border-radius:12px;box-shadow:0 8px 24px #76234422;z-index:20}#product-results[hidden]{display:none!important}.combo-group{padding:8px 12px 3px;font-size:12px;font-weight:700;color:#a90e4c}.combo-option{display:block;width:100%;text-align:left;padding:9px 12px;border:0;background:#fff;color:inherit;font:inherit;cursor:pointer}.combo-option:hover,.combo-option.active{background:#fbe4ed}.combo-empty{padding:12px;color:#927480}.order-products .selected-order-row{display:grid;grid-template-columns:minmax(0,1fr) 80px 40px;gap:12px;align-items:center}.order-products .selected-order-row input{width:100%;min-width:0;box-sizing:border-box;margin:0}.selected-order-row>span{overflow-wrap:anywhere}.selected-order-row .remove-product{width:36px;min-width:0;height:36px;display:grid;place-items:center;padding:0!important;margin:0;justify-self:end;box-sizing:border-box;line-height:1;font-size:20px}@media(max-width:480px){.order-products .selected-order-row{grid-template-columns:minmax(0,1fr) 60px 34px;gap:8px}.selected-order-row .remove-product{width:32px;height:32px}}.order-group{padding:10px 0;border-bottom:1px solid #f1d2dd}.order-group h4{margin-bottom:8px;color:var(--berry)}.order-total{font-size:1.15rem;font-weight:600;color:var(--berry);text-align:right}
@media(max-width:650px){.catalogue-list{grid-template-columns:1fr}.catalogue-item img{width:72px;height:72px}.brand-original{max-width:100px;max-height:65px}}

.catalogue-item .product-photo-trigger{border:0;padding:0;background:transparent;cursor:zoom-in;flex:none;display:block;line-height:0;border-radius:10px}
.catalogue-item .product-photo-trigger:focus-visible{outline:3px solid #c2185b;outline-offset:3px}
.product-dialog{box-sizing:border-box;width:min(520px,calc(100% - 32px));max-height:90vh;max-height:90dvh;overflow:auto;border:1px solid #edcbd7;border-radius:22px;padding:20px;background:#fff5f8;color:var(--ink);box-shadow:0 16px 70px #38132455;margin:auto}
.product-dialog::backdrop{background:rgba(30,12,22,.62)}
.product-dialog-header,.product-dialog-footer{display:flex;align-items:center;justify-content:space-between;gap:12px}
.product-dialog-header{margin-bottom:14px}.product-dialog-header h2{color:#a90e4c;font-size:1.2rem;margin:0}
.product-dialog-close{width:36px;height:36px;flex:none;border:0;border-radius:50%;background:#f9e0ea;color:#a90e4c;font-size:25px;cursor:pointer}
.product-dialog-photo{width:100%;height:auto;max-height:56vh;object-fit:contain;display:block;border-radius:12px;background:transparent}
.product-dialog-footer{margin-top:16px;flex-wrap:wrap}.product-dialog-price{color:#a90e4c;font-weight:600;font-size:1.15rem}
.product-dialog [hidden]{display:none!important}
@media(max-width:480px){.product-dialog{padding:14px}.product-dialog-photo{max-height:50vh}.product-dialog-footer .btn{font-size:.9rem}}
@media(max-width:820px){.site-header .header-inner{position:relative;justify-content:flex-end;gap:12px;min-height:80px}.site-header .header-inner>.menu-toggle{display:none!important}.site-header .drawer{display:none!important}.site-header .header-inner>.header-actions{order:2;flex:none;margin:0;gap:14px}.site-header .header-inner>.logo{position:absolute;left:50%;top:50%;transform:translate(-50%,-50%);margin:0;flex:none}.site-header .header-inner>.logo .brand-original{max-width:70px;max-height:60px;display:block}.site-header .header-inner>.logo .logo-by{max-width:90px;font-size:.72rem;line-height:1.2}}@media(max-width:420px){.site-header .header-inner>.header-actions{gap:3px!important}.site-header .header-actions>a.icon-btn{width:30px;min-width:30px}.site-header .header-inner>.logo .brand-original{max-width:58px}}@media(max-width:350px){.site-header .header-actions>a.icon-btn{width:27px;min-width:27px}.site-header .header-inner>.header-actions{gap:1px!important}.site-header .header-inner>.logo .brand-original{max-width:48px}}
.cart-symbol{position:relative;display:inline-flex;align-items:center;justify-content:center;flex:none}.cart-count{position:absolute;top:-10px;right:-11px;min-width:18px;height:18px;padding:0 4px;border-radius:999px;display:flex;align-items:center;justify-content:center;background:#fff;color:#c2185b;font-size:11px;font-weight:700;line-height:1;box-sizing:border-box}.cart-count[hidden]{display:none!important}.site-header .btn-order{width:46px;height:46px;padding:0;min-width:46px;justify-content:center;border-radius:50%}.site-header .header-actions>a.icon-btn,.site-header .header-actions>a.btn-order{width:46px;height:46px;min-width:46px;padding:0;align-items:center;justify-content:center;border-radius:50%}.site-header .header-actions>a.icon-btn>svg,.site-header .header-actions .cart-symbol svg{width:30px;height:30px;flex:none;display:block}@media(max-width:820px){.site-header .header-actions>a.icon-btn{width:34px;height:40px;min-width:34px}.site-header .header-actions>a.icon-btn>svg,.site-header .header-actions .cart-symbol svg{width:26px;height:26px}.site-header .header-inner>.header-actions{gap:6px!important}}.btn-order .cart-symbol:has(.cart-count:not([hidden])){margin-right:0}.mobile-cart .cart-count{background:#c2185b;color:#fff}.site-header [data-cart-link]{background:transparent;color:var(--pink,#c2185b);box-shadow:none;border:1px solid transparent}.site-header [data-cart-link].cart-active{background:#c2185b;color:#fff;border-color:#c2185b;box-shadow:0 4px 12px #c2185b40}.site-header [data-cart-link].cart-active .cart-count{background:#fff;color:#c2185b}.site-header [data-cart-link]:focus-visible{outline:2px solid #c2185b;outline-offset:3px}.mobile-cart{display:none!important}@media(max-width:820px){.site-header .header-actions .mobile-cart{display:inline-flex!important}.site-header .header-inner>.header-actions{gap:12px}}

/* Floating actions on all screen sizes, outside the sticky header. */
 .site-header .header-inner>.header-actions{display:none!important}
 .mobile-floating-actions{position:fixed;right:15px;bottom:calc(15px + env(safe-area-inset-bottom,0px));z-index:60;display:flex;align-items:center;gap:3px;padding:4px 8px;background:#fff;border:1px solid #f0d0dc;border-radius:999px;box-shadow:0 5px 22px #84244e30}
 .mobile-floating-actions>a{display:inline-flex;align-items:center;justify-content:center;width:44px;height:44px;flex:none;border-radius:50%;color:#c2185b;text-decoration:none}
 .mobile-floating-actions>a>svg,.mobile-floating-actions .cart-symbol svg{width:27px;height:27px;display:block;flex:none}
 .mobile-floating-actions .floating-whatsapp{color:#159b51}
 .mobile-floating-actions .floating-divider{width:1px;height:28px;background:#c2185b;margin:0 2px}
 .mobile-floating-actions .cart-active{background:#c2185b;color:#fff}
 .mobile-floating-actions .cart-count{top:-6px;right:-7px;background:#c2185b;color:#fff;border:1px solid #fff}
 .mobile-floating-actions .cart-active .cart-count{background:#fff;color:#c2185b;border-color:#c2185b}
 .mobile-floating-actions a:focus-visible{outline:2px solid #c2185b;outline-offset:2px}
@media(max-width:820px){
 .site-header .header-inner{min-height:90px}
 .site-header .header-inner>.logo .brand-original{max-width:100px;max-height:76px;width:auto;height:auto}
 .hero.hero-showcase .hero-copy{padding-inline:12px}
 .hero-showcase .showcase-tag{max-width:100%;overflow-wrap:break-word}
}
 body{height:100vh;height:100dvh;display:flex;flex-direction:column;overflow:hidden}
 .site-header{flex:none}
 main{flex:1;min-height:0;overflow-y:auto;overflow-x:hidden;overscroll-behavior-y:contain;scroll-behavior:smooth;padding-bottom:12px}
 .mobile-floating-dock{display:block;flex:none;height:calc(83px + env(safe-area-inset-bottom,0px));background:var(--bg,#fcf3f6)}
 main>section{flex-shrink:0}
 main section[id]{scroll-margin-top:8px}
@media(min-width:821px){.mobile-floating-actions{right:24px;bottom:20px;gap:6px;padding:5px 10px}.mobile-floating-actions>a{width:46px;height:46px}.mobile-floating-actions>a>svg,.mobile-floating-actions .cart-symbol svg{width:30px;height:30px}.mobile-floating-dock{height:90px}}
@media(max-width:820px){.section.menu#menu{padding-bottom:10px}.section.menu#menu .catalogue-group:last-child{margin-bottom:0}.section.about#about{padding-top:18px}}
.order-products .order-summary-heading,.order-products .selected-order-row{display:grid;grid-template-columns:minmax(0,1fr) 76px 64px 96px 36px;gap:10px;align-items:center}
.order-summary-heading{background:#fbe4ed;border-radius:8px;padding:10px 0;color:var(--berry);font-weight:600;font-size:.85rem}
.order-summary-heading[hidden]{display:none!important}
.order-summary-heading span:first-child{padding-left:8px}
.order-summary-heading span:nth-child(2),.order-summary-heading span:nth-child(4),.order-rate,.order-line-amount{text-align:right}
.order-summary-heading span:nth-child(3){text-align:center}
.order-products .selected-order-row input{text-align:center;padding-inline:4px}
.order-line-amount{font-weight:600;color:var(--berry)}
.order-products .order-total:not([hidden]){background:#fbe4ed;padding:10px 12px;border-radius:8px}
@media(max-width:820px){
.order-products .order-summary-heading,.order-products .selected-order-row{grid-template-columns:minmax(0,1fr) minmax(42px,auto) 46px minmax(52px,auto) 30px;gap:0;font-size:13px;align-items:stretch}
.order-products .order-summary-heading{padding:0;border:1px solid #edc4d3;border-radius:8px 8px 0 0;font-size:12px}
.order-products #selected-products:not(:empty){border:1px solid #edc4d3;border-top:0;border-radius:0 0 8px 8px;overflow:hidden;margin-top:-9px}
.order-products .selected-order-row{padding:0;border-bottom:1px solid #edc4d3}
.order-products .selected-order-row:last-child{border-bottom:0}
.order-products .order-summary-heading>span,.order-products .selected-order-row>span{display:flex;align-items:center;min-width:0;padding:8px 4px;border-right:1px solid #edc4d3;overflow-wrap:anywhere;line-height:1.35}
.order-products .order-summary-heading>span:last-child{border-right:0}
.order-products .order-summary-heading>span:nth-child(2),.order-products .order-summary-heading>span:nth-child(4),.order-products .order-rate,.order-products .order-line-amount{justify-content:flex-end;font-variant-numeric:tabular-nums}
.order-products .order-summary-heading>span:nth-child(3){justify-content:center}
.order-products .selected-order-row input{align-self:center;width:calc(100% - 6px);min-width:0;height:38px;font-size:13px;padding:4px 1px;margin:4px 3px;text-align:center}
.order-products .selected-order-row .remove-product{align-self:center;justify-self:center;width:26px;height:26px;font-size:17px}
.order-products .order-product-name{font-weight:500}
.order-products #product-search{font-size:16px}
}
@media(max-width:350px){.order-products .order-summary-heading,.order-products .selected-order-row{grid-template-columns:minmax(0,1fr) 39px 40px 48px 27px;font-size:12px}.order-products .order-summary-heading{font-size:11px}.order-products .selected-order-row .remove-product{width:24px;height:24px}}
@media(min-width:821px){
.order-products .order-summary-heading,.order-products .selected-order-row{grid-template-columns:minmax(0,1fr) 90px 84px 110px 48px;gap:0;align-items:stretch;font-size:16px}
.order-products .order-summary-heading{padding:0;border:1px solid #edc4d3;border-radius:8px 8px 0 0;font-size:14px}
.order-products #selected-products:not(:empty){border:1px solid #edc4d3;border-top:0;border-radius:0 0 8px 8px;overflow:hidden;margin-top:-9px}
.order-products .selected-order-row{padding:0;border-bottom:1px solid #edc4d3}
.order-products .selected-order-row:last-child{border-bottom:0}
.order-products .order-summary-heading>span,.order-products .selected-order-row>span{display:flex;align-items:center;min-width:0;padding:12px 10px;border-right:1px solid #edc4d3;overflow-wrap:anywhere;line-height:1.4}
.order-products .order-summary-heading>span:last-child{border-right:0}
.order-products .order-summary-heading>span:nth-child(2),.order-products .order-summary-heading>span:nth-child(4),.order-products .order-rate,.order-products .order-line-amount{justify-content:flex-end;font-variant-numeric:tabular-nums}
.order-products .order-summary-heading>span:nth-child(3){justify-content:center}
.order-products .selected-order-row input{align-self:center;width:calc(100% - 12px);min-width:0;height:40px;font-size:16px;padding:4px;margin:6px;text-align:center}
.order-products .selected-order-row .remove-product{align-self:center;justify-self:center;width:32px;height:32px;font-size:18px}
.order-products .order-product-name{font-weight:500}
}
/* Shared fixed column tracks and continuous cell borders. */
.order-products .order-summary-heading,.order-products .selected-order-row{grid-template-columns:minmax(0,1fr) 90px 84px 110px 48px;gap:0;align-items:stretch;box-sizing:border-box;width:100%}
.order-products .order-qty-cell,.order-products .order-action-cell{display:flex;align-items:center;justify-content:center;min-width:0;box-sizing:border-box}
.order-products .order-qty-cell{border-right:1px solid #edc4d3}
.order-products .order-qty-cell input{display:block;box-sizing:border-box;text-align:center!important;appearance:textfield;-moz-appearance:textfield}
.order-products .order-qty-cell input::-webkit-inner-spin-button,.order-products .order-qty-cell input::-webkit-outer-spin-button{-webkit-appearance:none;margin:0}
.order-products .order-summary-heading>span,.order-products .selected-order-row>span{box-sizing:border-box}
.order-products .selected-order-row{min-height:52px}
@media(max-width:820px){
.order-products .order-summary-heading,.order-products .selected-order-row{grid-template-columns:minmax(0,1fr) 46px 46px 60px 30px}
.order-products .selected-order-row{min-height:48px}
}
@media(max-width:350px){
.order-products .order-summary-heading,.order-products .selected-order-row{grid-template-columns:minmax(0,1fr) 39px 40px 48px 27px}
}
<?php if(!$ordersEnabled): ?>[data-cart-link],.mobile-floating-actions .floating-divider{display:none!important}<?php endif; ?>
</style>
</head>
<body id="top">

<?php readfile(__DIR__ . '/inc/icons.svg'); ?>

<!-- ============ HEADER ============ -->
<header class="site-header">
  <div class="container header-inner">
    <button class="icon-btn menu-toggle" aria-label="Open menu" aria-expanded="false">
      <svg><use href="#i-menu"/></svg>
    </button>

    <a href="#top" class="logo" aria-label="Bliss Bites by Nutan Jain – home">
      <?php if ($brandLogo): ?><img class="brand-original" src="<?= h($brandLogo) ?>" alt="Bliss Bites by Nutan Jain"><?php else: ?><span class="logo-by">Bliss Bites by Nutan Jain</span><?php endif; ?>
    </a>

    <nav class="main-nav" aria-label="Main">
      <a href="#top" class="active">Home</a>
      <a href="#menu">Menu</a>
      <a href="#about">About Us</a>

      <a href="#contact">Contact</a>
    </nav>

    <div class="header-actions">
      <a class="icon-btn" href="<?= h($ig) ?>" target="_blank" rel="noopener" aria-label="Instagram"><svg><use href="#i-instagram"/></svg></a>
      <span class="divider desktop-only"></span>
      <a class="icon-btn" href="<?= h($wa) ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><svg><use href="#i-whatsapp"/></svg></a>
      <a class="btn btn-primary btn-order desktop-only" href="#contact" data-cart-link aria-label="Cart" title="Cart"><span class="cart-symbol"><svg><use href="#i-cart"/></svg><span class="cart-count" data-cart-count hidden>0</span></span></a><a class="icon-btn mobile-only mobile-cart" href="#contact" data-cart-link aria-label="Cart"><span class="cart-symbol"><svg><use href="#i-cart"/></svg><span class="cart-count" data-cart-count hidden>0</span></span></a>
    </div>
  </div>

  <div class="drawer" hidden>
    <a href="#top">Home</a>
    <a href="#menu">Menu</a>
    <a href="#about">About Us</a>

    <a href="#contact">Contact</a>
    <a href="<?= h($wa) ?>" class="btn btn-primary" target="_blank" rel="noopener"><svg><use href="#i-whatsapp"/></svg>Order on WhatsApp</a>
  </div>
</header>

<main>
  <!-- ============ HERO ============ -->
  <section class="hero hero-showcase" aria-label="Welcome to Bliss Bites">
    <?php if ($heroPhotos): ?>
    <div class="showcase" id="home-showcase" aria-label="Freshly baked treats">
      <div class="showcase-window"><div class="showcase-track">
        <?php foreach ($heroPhotos as $src=>$caption): ?>
          <div class="showcase-card"><img src="<?= h($src) ?>" alt="<?= h($shortCap($caption,'Bliss Bites treat')) ?>" decoding="async"></div>
        <?php endforeach; ?>
      </div></div>
      <?php if (count($heroPhotos)>1): ?>
      <button type="button" class="showcase-arrow showcase-prev" aria-label="Previous photo"><svg><use href="#i-chev-l"/></svg></button>
      <button type="button" class="showcase-arrow showcase-next" aria-label="Next photo"><svg><use href="#i-chev-r"/></svg></button>
      <div class="showcase-controls">
        <?php foreach (array_keys($heroPhotos) as $i=>$src): ?><button type="button" class="showcase-dot" aria-label="Show photo <?= $i+1 ?>" aria-current="<?= $i===0?'true':'false' ?>"></button><?php endforeach; ?>

      </div>
      <?php endif; ?>
    </div>
    <?php endif; ?>
    <div class="container hero-inner"><div class="hero-copy">
      <span class="heart-rule" aria-hidden="true"><svg><use href="#i-heart"/></svg></span>
      <h1 class="showcase-tag"><?= h(setting('hero_tagline')) ?> <svg class="ic-heart" aria-hidden="true"><use href="#i-heart"/></svg></h1>
    </div></div>
  </section>


  <!-- ============ MENU ============ -->
  <section class="section menu" id="menu">
    <div class="container">
      <h2 class="section-title"><svg class="desktop-only"><use href="#i-cake"/></svg>Our Menu</h2>
      <?php foreach($groups as $category=>$items): ?>
      <div class="catalogue-group" data-category="<?= h($category) ?>"><h3><?= h($category) ?></h3><div class="catalogue-list">
      <?php foreach($items as $m): ?><article class="catalogue-item">
      <?php if ($m['image'] && !str_starts_with($m['image'],'images/menu-')): ?><button type="button" class="product-photo-trigger" data-photo="<?= h($m['image']) ?>" data-name="<?= h($m['name']) ?>" data-price-label="<?= h(catalogue_price($m)) ?>" data-product-id="<?= (int)$m['id'] ?>" data-can-order="<?= $m['available'] && $m['amount']!==null?'1':'0' ?>" aria-label="View photo of <?= h($m['name']) ?>"><img src="<?= h($m['image']) ?>" alt="<?= h($m['name']) ?>" loading="lazy"></button><?php endif; ?>
      <div class="detail"><h4><?= h($m['name']) ?></h4><?php if($m['description']): ?><p><?= h($m['description']) ?></p><?php endif; ?><span class="catalogue-price"><?= h(catalogue_price($m)) ?></span></div>
      <?php if($ordersEnabled && $m['available'] && $m['amount']!==null): ?><div class="catalogue-quantity"><button type="button" class="btn btn-outline" data-order="<?= (int)$m['id'] ?>">+ Add</button><div class="qty-control" data-qty-id="<?= (int)$m['id'] ?>" hidden><button type="button" data-qty-change="-1" aria-label="Decrease quantity of <?= h($m['name']) ?>">−</button><output aria-live="polite">1</output><button type="button" data-qty-change="1" aria-label="Increase quantity of <?= h($m['name']) ?>">+</button></div></div><?php elseif(!$m['available']): ?><small>Sold out</small><?php elseif($ordersEnabled): ?><small>Enquire</small><?php endif; ?>
      </article><?php endforeach; ?></div></div><?php endforeach; ?>
    </div>
  </section>

  <!-- ============ ABOUT ============ -->
  <section class="section about" id="about">
    <div class="container about-inner">
      <div class="about-photo desktop-only">
        <svg class="doodle"><use href="#i-heart"/></svg>
        <div class="blob"><img src="<?= h(setting('about_image', 'images/about-nutan.jpg')) ?>" alt="Nutan Jain baking at home" loading="lazy"></div>
      </div>
      <div class="about-copy">
        <h2 class="about-title">About Bliss Bites <svg><use href="#i-heart"/></svg></h2>
        <p class="brush"><?= preg_replace('/,\s*/', ',<br class="mobile-only"> ', h(setting('about_subtitle')), 1) ?> <svg class="desktop-only"><use href="#i-heart"/></svg></p>
        <?php foreach ($aboutParas as $p): ?><p><?= nl2br(h($p)) ?></p><?php endforeach; ?>
        <img class="about-brownie mobile-only" src="<?= h(setting('about_image_mobile', 'images/about-brownie.jpg')) ?>" alt="Fudgy chocolate brownies" loading="lazy">
        <?php if (setting('about_quote') !== ''): ?>
        <p class="quote"><span class="q-text"><?= $quote ?> <svg><use href="#i-heart"/></svg></span></p>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <!-- ============ BAKING STORIES ============ -->
  <?php if ($stories): ?>
  <section class="section stories" id="stories">
    <div class="container">
      <h2 class="section-title"><svg><use href="#i-clapper"/></svg>Watch Our Baking Stories <svg class="t-heart"><use href="#i-heart"/></svg></h2>
      <p class="section-sub"><span class="desktop-only">Short videos, big happiness!</span><span class="mobile-only">Short videos, behind the scenes and new creations</span></p>
      <div class="carousel">
        <button class="car-btn prev" aria-label="Previous"><svg><use href="#i-chev-l"/></svg></button>
        <div class="car-track">
          <?php foreach ($stories as $s): ?>
          <a class="story<?= isset($igReels) && $igReels ? ' is-ig' : '' ?>" href="<?= h($s['link'] ?: $ig) ?>" target="_blank" rel="noopener"><img src="<?= h($s['image']) ?>" alt="<?= h($shortCap($s['caption'], 'Baking story') . ' – video') ?>" loading="lazy"></a>
          <?php endforeach; ?>
        </div>
        <button class="car-btn next" aria-label="Next"><svg><use href="#i-chev-r"/></svg></button>
      </div>
      <div class="center mobile-only">
        <a class="btn btn-primary btn-sm" href="<?= h($ig) ?>" target="_blank" rel="noopener"><svg><use href="#i-instagram"/></svg>Watch More on Instagram <svg><use href="#i-arrow"/></svg></a>
      </div>
    </div>
  </section>
  <?php endif; ?>


  <!-- ============ ORDER ENQUIRY ============ -->
  <section class="section contact" id="contact">
    <div class="container">
      <h2 class="section-title"><svg><use href="#i-cart"/></svg>Place an Order</h2>
      <?php if($ordersEnabled): ?><p class="section-sub">Tell us what you'd like and we'll get back to you shortly</p><?php endif; ?>

      <div class="enquiry-card">
        <?php if (!$ordersEnabled): ?>
          <div class="enq-done"><h3>Online Orders Temporarily Unavailable</h3><p>Please contact us on WhatsApp for enquiries.</p><a class="btn btn-primary" href="<?= h($wa) ?>" target="_blank" rel="noopener noreferrer"><svg><use href="#i-whatsapp"/></svg>Contact on WhatsApp</a></div>
        <?php else: ?>
        <?php if ($enqSent): ?>
          <div class="enq-done">
            <svg><use href="#i-check"/></svg>
            <h3>Thank you! Your enquiry has been sent.</h3>
            <p>We'll call or WhatsApp you soon to confirm your order.</p>
            <a class="btn btn-outline" href="./#contact" id="new-order-link">Send another order</a>
          </div>
        <?php endif; ?>
          <?php if ($enqError): ?><p class="enq-error"><?= h($enqError) ?></p><?php endif; ?>
          <form class="enquiry-form" method="post" action="enquiry.php" <?= $enqSent?'hidden':'' ?>>
            <div class="full order-products"><h3>What Would You Like?</h3>
            <label for="product-search" style="display:block">Select Product</label>
            <div class="product-picker-row"><div class="product-combo"><input type="text" id="product-search" placeholder="Search Product" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="product-results" autocomplete="off"><div id="product-results" role="listbox" hidden></div><select id="product-picker" hidden aria-hidden="true" tabindex="-1"><option value="">Choose a product</option>
            <?php foreach($groups as $category=>$items): ?><optgroup label="<?= h($category) ?>"><?php foreach($items as $m): if(!$m['available'] || $m['amount']===null) continue; ?><option value="<?= (int)$m['id'] ?>" data-price="<?= h($m['amount']) ?>" data-name="<?= h($m['name']) ?>"><?= h($m['name']) ?> — <?= h(catalogue_price($m)) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?></select></div><button type="button" class="btn btn-primary" id="add-product">Add</button></div>
            <div class="order-summary-heading" id="order-summary-heading" hidden><span>Product</span><span>Rate</span><span>Qty</span><span>Amount</span><span aria-hidden="true"></span></div><div id="selected-products"></div>
            <div class="order-total" hidden>Total <span id="order-total-count"></span>: ₹<span id="order-total">0</span></div>
            <script type="application/json" id="previous-products"><?= json_encode($old['products']??[],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?></script></div>
            <label>Your Name*<input name="name" required maxlength="120" value="<?= $o('name') ?>" autocomplete="name"></label>
            <label>WhatsApp No*<input name="phone" required maxlength="20" inputmode="tel" value="<?= $o('phone') ?>" autocomplete="tel"></label>
            <label>Delivery Date*<input type="date" name="needed_by" required min="<?= date('Y-m-d') ?>" value="<?= $o('needed_by') ?>"></label>
            <label class="hp" aria-hidden="true">Leave this empty<input name="website" tabindex="-1" autocomplete="off"></label>
            <div class="full center"><button class="btn btn-primary" type="submit"><svg><use href="#i-send"/></svg>Send Order</button></div>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </section>
</main>

<div class="mobile-floating-dock" aria-hidden="true"></div>
<div class="mobile-floating-actions" role="navigation" aria-label="Quick actions">
  <a href="<?= h($ig) ?>" target="_blank" rel="noopener noreferrer" aria-label="Instagram"><svg aria-hidden="true"><use href="#i-instagram"/></svg></a>
  <a class="floating-whatsapp" href="<?= h($wa) ?>" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp"><svg aria-hidden="true"><use href="#i-whatsapp"/></svg></a>
  <span class="floating-divider" aria-hidden="true"></span>
  <a href="#contact" data-cart-link aria-label="Cart"><span class="cart-symbol"><svg aria-hidden="true"><use href="#i-cart"/></svg><span class="cart-count" data-cart-count hidden>0</span></span></a>
</div>

<dialog class="product-dialog" id="product-photo-dialog" aria-labelledby="product-dialog-name">
  <div class="product-dialog-header"><h2 id="product-dialog-name"></h2><button type="button" class="product-dialog-close" aria-label="Close product photo" autofocus>×</button></div>
  <img class="product-dialog-photo" id="product-dialog-image" alt="">
  <div class="product-dialog-footer"><span class="product-dialog-price" id="product-dialog-price"></span><button type="button" class="btn btn-primary" id="product-dialog-add">+ Add to Order</button></div>
</dialog>

<!-- ============ FOOTER ============ -->


<script src="js/main.js?v=3"></script>
<script>(()=>{const field=document.getElementById("product-search");if(!field)return;const mq=matchMedia("(max-width:820px)");const update=()=>{field.placeholder="Search Product"};update();mq.addEventListener?.("change",update)})();</script>
<script>
(()=>{const main=document.querySelector("main");if(!main)return;document.querySelectorAll('a[href="#top"]').forEach(a=>a.addEventListener("click",()=>main.scrollTo({top:0,behavior:"smooth"})));main.addEventListener("scroll",()=>{if(main.scrollTop<40){document.querySelectorAll(".main-nav a").forEach(a=>a.classList.toggle("active",a.getAttribute("href")==="#top"));}},{passive:true});})();
</script>
<script>
(()=>{const picker=document.getElementById('product-picker'),box=document.getElementById('selected-products'),total=document.getElementById('order-total');const selected=new Map();const cartKey='blissbites.cart.v1';const orderSent=<?= $enqSent?'true':'false' ?>;if(orderSent){try{localStorage.removeItem(cartKey)}catch(e){}const url=new URL(location.href);url.searchParams.delete('sent');history.replaceState(history.state,'',url.pathname+url.search+url.hash)}function startNewOrder(){const form=document.querySelector('.enquiry-form'),done=document.querySelector('.enq-done');if(form)form.hidden=false;if(done)done.hidden=true;}document.getElementById('new-order-link')?.addEventListener('click',e=>{e.preventDefault();startNewOrder();document.getElementById('contact')?.scrollIntoView({behavior:'smooth'})});const products=new Map(picker?[...picker.options].filter(o=>o.value).map(o=>[o.value,{label:o.textContent,name:o.dataset.name||o.textContent,price:Number(o.dataset.price)}]):[]);function syncCards(){document.querySelectorAll('[data-qty-id]').forEach(c=>{const q=selected.get(c.dataset.qtyId)||0;c.hidden=q===0;c.previousElementSibling.hidden=q>0;c.querySelector('output').textContent=q;c.querySelector('[data-qty-change="1"]').disabled=q>=999})}function money(n){return '₹'+n.toLocaleString('en-IN',{maximumFractionDigits:2})}
function calc(){if(picker){try{localStorage.setItem(cartKey,JSON.stringify(Object.fromEntries(selected)))}catch(e){}}syncCards();const count=[...selected.values()].reduce((sum,q)=>sum+q,0);document.querySelectorAll('[data-cart-count]').forEach(b=>{b.textContent=count;b.hidden=count===0});document.querySelectorAll('[data-cart-link]').forEach(a=>{a.classList.toggle('cart-active',count>0);a.setAttribute('aria-label',count?'Cart, '+count+' items':'Cart')});const heading=document.getElementById('order-summary-heading');if(heading)heading.hidden=!selected.size;const countLabel=document.getElementById('order-total-count');if(countLabel)countLabel.textContent='('+count+' '+(count===1?'Item':'Items')+')';if(box)box.querySelectorAll('[data-line-id]').forEach(el=>{const id=el.dataset.lineId;el.textContent=money(products.get(id).price*(selected.get(id)||0))});if(total){total.closest('.order-total').hidden=!selected.size;total.textContent=[...selected].reduce((sum,[id,q])=>sum+products.get(id).price*q,0).toLocaleString('en-IN',{maximumFractionDigits:2})}}
function render(){if(!box)return;box.replaceChildren();for(const [id,q] of selected){const product=products.get(id);const row=document.createElement('div');row.className='order-group selected-order-row';const label=document.createElement('span');label.className='order-product-name';label.textContent=product.name;const rate=document.createElement('span');rate.className='order-rate';rate.textContent=money(product.price);const input=document.createElement('input');input.type='number';input.min='1';input.max='999';input.step='1';input.required=true;input.name='products['+id+']';input.value=q;input.setAttribute('aria-label','Quantity for '+product.name);input.addEventListener('input',()=>{selected.set(id,Math.min(999,Math.max(1,Math.trunc(Number(input.value)||1))));calc()});input.addEventListener('change',()=>{input.value=selected.get(id)});const amount=document.createElement('span');amount.className='order-line-amount';amount.dataset.lineId=id;const remove=document.createElement('button');remove.type='button';remove.className='btn btn-outline remove-product';remove.textContent='×';remove.setAttribute('aria-label','Remove '+product.name);remove.onclick=()=>{selected.delete(id);render()};const qtyCell=document.createElement('div');qtyCell.className='order-qty-cell';qtyCell.append(input);const actionCell=document.createElement('div');actionCell.className='order-action-cell';actionCell.append(remove);row.append(label,rate,qtyCell,amount,actionCell);box.append(row)}calc()}
function change(id,delta){if(!products.has(id))return;startNewOrder();const q=Math.min(999,Math.max(0,(selected.get(id)||0)+delta));if(q)selected.set(id,q);else selected.delete(id);render()}function add(id){change(id,1)}
if(picker){const search=document.getElementById('product-search'),results=document.getElementById('product-results'),addButton=document.getElementById('add-product'),combo=search.closest('.product-combo');let highlighted=-1,choices=[],chosenId='';
function closeResults(){results.hidden=true;search.setAttribute('aria-expanded','false');search.removeAttribute('aria-activedescendant')}
function choose(option){chosenId=String(option.value);picker.value=chosenId;search.value=option.textContent;addButton.disabled=false;closeResults()}
function showResults(){const term=search.value.trim().toLowerCase();results.replaceChildren();choices=[];highlighted=-1;search.removeAttribute('aria-activedescendant');for(const group of picker.querySelectorAll('optgroup')){const matching=[...group.children].filter(o=>!term||(group.label+' '+o.textContent).toLowerCase().includes(term));if(!matching.length)continue;const heading=document.createElement('div');heading.className='combo-group';heading.textContent=group.label;results.append(heading);for(const option of matching){const btn=document.createElement('button');btn.type='button';btn.className='combo-option';btn.id='combo-option-'+option.value;btn.setAttribute('role','option');btn.setAttribute('aria-selected','false');btn.tabIndex=-1;btn.textContent=option.textContent;btn.addEventListener('mousedown',e=>e.preventDefault());btn.onclick=()=>choose(option);choices.push({btn,option});results.append(btn)}}if(!choices.length){const empty=document.createElement('div');empty.className='combo-empty';empty.textContent='No matching products';results.append(empty)}results.hidden=false;search.setAttribute('aria-expanded','true')}
function highlight(i){if(!choices.length)return;highlighted=(i+choices.length)%choices.length;choices.forEach((c,j)=>{c.btn.classList.toggle('active',j===highlighted);c.btn.setAttribute('aria-selected',String(j===highlighted))});search.setAttribute('aria-activedescendant',choices[highlighted].btn.id);choices[highlighted].btn.scrollIntoView({block:'nearest'})}
search.addEventListener('focus',showResults);search.addEventListener('click',showResults);search.addEventListener('input',()=>{chosenId='';picker.value='';addButton.disabled=false;showResults()});search.addEventListener('keydown',e=>{if(e.key==='Escape'){closeResults();return}if(e.key==='Tab'){closeResults();return}if(e.key==='ArrowDown'||e.key==='ArrowUp'){e.preventDefault();if(results.hidden)showResults();highlight(highlighted<0?(e.key==='ArrowDown'?0:choices.length-1):highlighted+(e.key==='ArrowDown'?1:-1));return}if(e.key==='Enter'){e.preventDefault();if(!results.hidden&&choices.length)choose(choices[highlighted<0?0:highlighted].option);else if(chosenId||picker.value)addButton.click()}});document.addEventListener('pointerdown',e=>{if(!combo.contains(e.target))closeResults()});
let restored={};try{restored=JSON.parse(localStorage.getItem(cartKey)||'{}')||{}}catch(e){}try{const previous=JSON.parse(document.getElementById('previous-products').textContent);if(previous&&Object.keys(previous).length)restored=previous}catch(e){}for(const [id,q] of Object.entries(restored)){if(products.has(id)&&Number.isInteger(Number(q))&&Number(q)>0)selected.set(id,Math.min(999,Number(q)))}render();addButton.disabled=false;addButton.addEventListener('click',e=>{e.preventDefault();const typed=search.value.trim().toLowerCase();const exact=[...products].find(([id,p])=>p.label.trim().toLowerCase()===typed);const id=chosenId||picker.value||(exact?exact[0]:'');if(!products.has(id)){search.focus();showResults();return}add(id);chosenId='';picker.value='';search.value='';closeResults()});}
document.querySelectorAll('[data-order]').forEach(b=>b.addEventListener('click',()=>{if(!picker){location.hash='contact';return}add(b.dataset.order)}));document.querySelectorAll('[data-qty-change]').forEach(b=>b.addEventListener('click',()=>change(b.closest('[data-qty-id]').dataset.qtyId,Number(b.dataset.qtyChange))));})();
</script><script>
(()=>{const root=document.getElementById('home-showcase');if(!root)return;
const track=root.querySelector('.showcase-track'),win=root.querySelector('.showcase-window'),original=[...track.children],n=original.length;
if(n<2){track.style.margin='auto';return}
const dots=[...root.querySelectorAll('.showcase-dot')],motion=matchMedia('(prefers-reduced-motion: reduce)');
let index=0,step=0,base=0,paused=motion.matches,hover=false,focused=false,startX=null,last=0,frame=0,tween=null;
const clone=(card)=>{const c=card.cloneNode(true);c.setAttribute('aria-hidden','true');c.querySelector('img').alt='';return c};
for(let repeat=0;repeat<3;repeat++)for(const c of original)track.append(clone(c));
for(let repeat=0;repeat<2;repeat++)for(let j=n-1;j>=0;j--)track.prepend(clone(original[j]));
const wrap=x=>((x%n)+n)%n;
function position(){index=wrap(index);track.style.transform='translate3d('+(base-index*step)+'px,0,0)';const active=wrap(Math.round(index));dots.forEach((d,i)=>d.setAttribute('aria-current',String(i===active)))}
function layout(){const c=original[0];step=c.offsetWidth+parseFloat(getComputedStyle(track).columnGap||0);base=(win.clientWidth-c.offsetWidth)/2-2*n*step;position()}
function move(to){let delta=to-index;if(motion.matches){index=to;position();return}tween={from:index,delta,start:performance.now()};}
function tick(now){const dt=last?Math.min(now-last,50):0;last=now;if(tween){const p=Math.min(1,(now-tween.start)/420);index=tween.from+tween.delta*(1-Math.pow(1-p,3));position();if(p===1)tween=null;}else if(!paused&&!hover&&!focused&&!document.hidden){index+=dt/1500;position()}frame=requestAnimationFrame(tick)}
root.querySelector('.showcase-prev').onclick=()=>move(Math.ceil(index)-1);root.querySelector('.showcase-next').onclick=()=>move(Math.floor(index)+1);dots.forEach((d,i)=>d.onclick=()=>{let delta=wrap(i-index);if(delta>n/2)delta-=n;move(index+delta)});
root.addEventListener('mouseenter',()=>{hover=true});root.addEventListener('mouseleave',()=>{hover=false});root.addEventListener('focusin',()=>{focused=true});root.addEventListener('focusout',e=>{if(!root.contains(e.relatedTarget))focused=false});
win.addEventListener('touchstart',e=>{startX=e.touches[0].clientX},{passive:true});win.addEventListener('touchend',e=>{if(startX===null)return;const delta=e.changedTouches[0].clientX-startX;startX=null;if(Math.abs(delta)>35)move(index+(delta<0?1:-1))},{passive:true});
motion.addEventListener?.('change',e=>{paused=e.matches;tween=null});window.addEventListener('resize',layout);layout();frame=requestAnimationFrame(tick);

})();
</script>
<script>
(()=>{const dialog=document.getElementById('product-photo-dialog'),photo=document.getElementById('product-dialog-image'),name=document.getElementById('product-dialog-name'),price=document.getElementById('product-dialog-price'),add=document.getElementById('product-dialog-add');let trigger=null,previousOverflow='';
document.querySelectorAll('.product-photo-trigger').forEach(b=>b.addEventListener('click',()=>{trigger=b;photo.src=b.dataset.photo;photo.alt=b.dataset.name;name.textContent=b.dataset.name;price.textContent=b.dataset.priceLabel;add.hidden=<?= $ordersEnabled?'false':'true' ?>||b.dataset.canOrder!=='1';add.textContent='+ Add to Order';previousOverflow=document.body.style.overflow;dialog.showModal();document.body.style.overflow='hidden';}));
dialog.querySelector('.product-dialog-close').onclick=()=>dialog.close();
dialog.addEventListener('click',e=>{if(e.target!==dialog)return;const r=dialog.getBoundingClientRect();if(e.clientX<r.left||e.clientX>r.right||e.clientY<r.top||e.clientY>r.bottom)dialog.close()});
dialog.addEventListener('close',()=>{document.body.style.overflow=previousOverflow;photo.removeAttribute('src');if(trigger)trigger.focus({preventScroll:true})});
add.onclick=()=>{if(!trigger)return;const button=trigger.closest('.catalogue-item').querySelector('[data-order]');if(button){button.click();add.textContent='Added ✓';}dialog.close()};
})();
</script>
</body>
</html>
<?php ig_sync_after_response();
