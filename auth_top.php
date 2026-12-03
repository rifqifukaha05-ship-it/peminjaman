<?php $f = flash(); ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> - Peminjaman</title>
  <link rel="icon" type="image/png" href="<?= BASE ?>assets/favicon.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700&family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE ?>assets/style.css?v=<?= filemtime(__DIR__ . "/assets/style.css") ?>">
</head>
<body class="auth">
<div class="auth-split">
  <section class="auth-art">
    <div class="brand"><?= logo_img("logo-img big") ?><?= brand_text() ?></div>
    <div>
      <h1>Alat lab siap dipakai, tercatat rapi.</h1>
      <p>Lihat stok, ajukan peminjaman, lalu kembalikan dengan foto bukti. Batas waktu selalu jelas sampai jam dan menit.</p>
      <svg class="scope" viewBox="0 0 720 240" fill="none" aria-hidden="true">
        <defs>
          <pattern id="g" width="40" height="40" patternUnits="userSpaceOnUse"><path d="M40 0H0V40" stroke="rgba(255,255,255,.08)" stroke-width="1"/></pattern>
        </defs>
        <rect width="720" height="240" rx="18" fill="rgba(255,255,255,.04)"/>
        <rect width="720" height="240" rx="18" fill="url(#g)"/>
        <path d="M0 120H720" stroke="rgba(255,255,255,.14)"/>
        <path class="w1" d="M0 120C60 10 120 10 180 120S300 230 360 120 480 10 540 120 660 230 720 120"/>
        <path class="w2" d="M0 120C45 60 90 60 135 120S225 180 270 120 360 60 405 120 495 180 540 120 630 60 675 120 720 130 720 120"/>
      </svg>
    </div>
  </section>
  <section class="auth-form"><div class="auth-box">
    <?php if ($f) echo alert($f[1], e($f[0])); ?>
