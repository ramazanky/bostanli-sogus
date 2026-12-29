<?php
require_once 'db.php';

$pdo = getDbConnection();

$masalar = $pdo->query("
    SELECT
        m.id,
        m.masaNo,
        m.durum,
        COALESCE(SUM(a.urunMiktar * u.fiyat), 0) AS masaToplam
    FROM masalar m
    LEFT JOIN adisyonlar a ON a.masaNo = m.masaNo
    LEFT JOIN urunler u ON u.id = a.urunId
    GROUP BY m.id, m.masaNo, m.durum
    ORDER BY COALESCE(m.masaNo, m.id) ASC, m.id ASC
")->fetchAll();

$urunler = $pdo->query("
    SELECT id, urunAdi, urunKategori, urunStok, kritikStok, birim
    FROM urunler
    ORDER BY urunAdi ASC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>BOSTANLI SÖĞÜŞÇÜSÜ - Masalar</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="style.css">
</head>

<body>

  <?php require_once 'header.php'; ?>

  <div class="container-fluid px-3 px-md-4 py-4">

    <h5 class="fw-semibold mb-3">Masalar</h5>

    <div class="row g-3">
      <?php foreach ($masalar as $masa): ?>
        <?php
        $id = (int)$masa['id'];
        $masaNo = $masa['masaNo'] !== null ? (int)$masa['masaNo'] : $id;
        $doluMu = (int)($masa['durum'] ?? 0) === 1;
        $masaToplam = (float)($masa['masaToplam'] ?? 0);

        $badgeClass = $doluMu ? 'badge-dolu' : 'badge-bos';
        $durumMetni = $doluMu ? 'Dolu' : 'Boş';
        ?>
        <div class="col-12 col-sm-6 col-lg-3">
          <div class="table-card p-3 h-100 d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-center mb-4">
              <span class="fw-bold fs-6">Masa <?= $masaNo ?></span>
              <span class="badge <?= $badgeClass ?> rounded-pill px-2 py-1"><?= $durumMetni ?></span>
            </div>
            <div class="fw-bold fs-5 text-white mb-4"><?= number_format($masaToplam, 2, ',', '.') ?> ₺</div>
            <div><a href="adisyon.php?masa=<?= $masaNo ?>" class="btn btn-masaya-git">Masaya Git</a></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="stock-panel p-3 mt-4">
      <h5 class="fw-semibold mb-3">Stok Durumu ve Takip</h5>

      <div class="table-responsive">
        <table class="table table-stok align-middle mb-0">
          <thead>
            <tr class="small">
              <th>Ürün Adı</th>
              <th>Kategori</th>
              <th>Kalan Stok</th>
              <th>Birim</th>
              <th>Durum</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($urunler as $u): ?>
              <?php
              $stok = (int)($u['urunStok'] ?? 0);
              $kritik = (int)($u['kritikStok'] ?? 5);

              if ($stok <= $kritik) {
                  $stokBadge = 'bg-danger';
                  $stokDurum = 'Kritik';
              } elseif ($stok <= $kritik * 2) {
                  $stokBadge = 'bg-warning text-dark';
                  $stokDurum = 'Azalıyor';
              } else {
                  $stokBadge = 'bg-success';
                  $stokDurum = 'Yeterli';
              }
              ?>
              <tr>
                <td><?= htmlspecialchars((string)$u['urunAdi']) ?></td>
                <td><?= htmlspecialchars((string)$u['urunKategori']) ?></td>
                <td><?= $stok ?></td>
                <td><?= htmlspecialchars((string)$u['birim']) ?></td>
                <td><span class="badge <?= $stokBadge ?> rounded-2 px-2 py-1"><?= $stokDurum ?></span></td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$urunler): ?>
              <tr><td colspan="5" class="text-center text-secondary">Ürün kaydı bulunamadı.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>