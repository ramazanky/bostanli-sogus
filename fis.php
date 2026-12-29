<?php
require_once 'db.php';

$pdo = getDbConnection();

$masaNo = (int)($_GET['masa'] ?? 1);
if ($masaNo < 1) {
    $masaNo = 1;
}

function ozyinelemeliAdisyonToplami(array $kalemler, int $index = 0): float
{
    if ($index >= count($kalemler)) {
        return 0.0;
    }

    $satirToplam = (float)($kalemler[$index]['fiyat'] ?? 0) * (int)($kalemler[$index]['urunMiktar'] ?? 0);
    return $satirToplam + ozyinelemeliAdisyonToplami($kalemler, $index + 1);
}

$stmt = $pdo->prepare("
    SELECT
        a.id,
        a.urunMiktar,
        u.urunAdi,
        u.fiyat
    FROM adisyonlar a
    JOIN urunler u ON u.id = a.urunId
    WHERE a.masaNo = ?
    ORDER BY a.id ASC
");
$stmt->execute([$masaNo]);
$kalemler = $stmt->fetchAll();

$araToplam = ozyinelemeliAdisyonToplami($kalemler);
$kdv = $araToplam * 0.05;
$genelToplam = $araToplam + $kdv;
$fisNo = str_pad((string)$masaNo, 4, '0', STR_PAD_LEFT);
$tarih = date('d.m.Y - H:i');
?>
<!DOCTYPE html>
<html lang="tr">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>BOSTANLI SÖĞÜŞÇÜSÜ - Fiş / Yazdır</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="style.css">
  <style>
    @media print {
      header, nav, .btn, .d-flex.justify-content-between.align-items-center.mb-4 a {
        display: none !important;
      }
      body {
        background: #fff !important;
      }
    }
  </style>
</head>

<body>

<?php require_once 'header.php'; ?>

  <div class="container-fluid px-3 px-md-4 py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h5 class="fw-semibold mb-0">Fiş / Yazdır</h5>
      <div class="d-flex gap-2">
        <a href="adisyon.php?masa=<?= $masaNo ?>" class="btn btn-outline-light btn-sm px-3">Adisyona Dön</a>
        <button type="button" onclick="window.print()" class="btn btn-warning btn-sm fw-semibold px-3">Yazdır</button>
      </div>
    </div>

    <div class="receipt-paper">
      <div class="text-center mb-2">
        <div class="fw-bold fs-6">BOSTANLI SÖĞÜŞÇÜSÜ</div>
        <div class="small">İzmir / Bostanlı</div>
      </div>
      <div class="small mb-2">
        Tarih: <?= htmlspecialchars($tarih) ?><br />
        Masa: Masa <?= $masaNo ?><br />
        Fiş No: <?= htmlspecialchars($fisNo) ?>
      </div>
      <div class="receipt-divider"></div>

      <?php if ($kalemler): ?>
        <?php foreach ($kalemler as $k): ?>
          <?php $satirToplam = (float)$k['fiyat'] * (int)$k['urunMiktar']; ?>
          <div class="d-flex justify-content-between">
            <span><?= (int)$k['urunMiktar'] ?> x <?= htmlspecialchars((string)$k['urunAdi']) ?></span>
            <span><?= number_format($satirToplam, 2, ',', '.') ?> ₺</span>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="text-center small py-2">Bu masada kayıtlı ürün yok.</div>
      <?php endif; ?>

      <div class="receipt-divider"></div>
      <div class="d-flex justify-content-between small">
        <span>ARA TOPLAM:</span>
        <span><?= number_format($araToplam, 2, ',', '.') ?> ₺</span>
      </div>
      <div class="d-flex justify-content-between small">
        <span>KDV (%5):</span>
        <span><?= number_format($kdv, 2, ',', '.') ?> ₺</span>
      </div>
      <div class="receipt-divider"></div>
      <div class="d-flex justify-content-between fw-bold fs-6">
        <span>GENEL TOPLAM:</span>
        <span><?= number_format($genelToplam, 2, ',', '.') ?> ₺</span>
      </div>
      <div class="text-center small mt-3">Afiyet olsun, yine bekleriz.</div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>