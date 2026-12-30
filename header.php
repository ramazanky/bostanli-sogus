<?php
$aktifSayfa = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$menuler = [
    'index.php'   => 'Ana Sayfa',
    'adisyon.php' => 'Adisyon',
    'stok.php'    => 'Stok Yönetimi',
    'fis.php'     => 'Fişler',
];
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark border-bottom border-secondary sticky-top" role="navigation" aria-label="Ana menü">
  <div class="container-fluid px-3 px-md-4">
    <a class="navbar-brand fw-bold text-warning" href="index.php">BOSTANLI SÖĞÜŞÇÜSÜ</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#anaMenu" aria-controls="anaMenu" aria-expanded="false" aria-label="Menüyü aç">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="anaMenu">
      <ul class="navbar-nav ms-auto gap-1">
        <?php foreach ($menuler as $dosya => $etiket): ?>
          <?php $aktif = ($aktifSayfa === $dosya); ?>
          <li class="nav-item">
            <a class="nav-link<?= $aktif ? ' active fw-semibold text-warning' : '' ?>"
               href="<?= htmlspecialchars($dosya, ENT_QUOTES) ?>"
               <?= $aktif ? 'aria-current="page"' : '' ?>>
              <?= htmlspecialchars($etiket, ENT_QUOTES) ?>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</nav>
