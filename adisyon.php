<?php
require_once 'db.php';
$pdo = getDbConnection();

$masaNo = (int)($_GET['masa'] ?? $_POST['masa_no'] ?? 1);
if ($masaNo < 1) $masaNo = 1;

$mesaj = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ekle'])) {
    $urunId = (int)$_POST['urun_id'];
    $miktar = max(1, (int)$_POST['miktar']);

    $stmt = $pdo->prepare('INSERT INTO adisyonlar (masaNo, urunId, urunMiktar) VALUES (?, ?, ?)');
    $stmt->execute([$masaNo, $urunId, $miktar]);

    $pdo->prepare('UPDATE urunler SET urunStok = GREATEST(0, COALESCE(urunStok, 0) - ?) WHERE id = ?')->execute([$miktar, $urunId]);
    $pdo->prepare('UPDATE masalar SET durum = 1 WHERE masaNo = ?')->execute([$masaNo]);

    header("Location: adisyon.php?masa=$masaNo&ok=1");
    exit;
}

if (isset($_GET['sil'])) {
    $satirId = (int)$_GET['sil'];

    $stmt = $pdo->prepare('SELECT urunId, urunMiktar FROM adisyonlar WHERE id = ? AND masaNo = ?');
    $stmt->execute([$satirId, $masaNo]);
    $satir = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($satir) {
        $pdo->prepare('UPDATE urunler SET urunStok = COALESCE(urunStok, 0) + ? WHERE id = ?')->execute([$satir['urunMiktar'], $satir['urunId']]);
        $pdo->prepare('DELETE FROM adisyonlar WHERE id = ?')->execute([$satirId]);
    }

    header("Location: adisyon.php?masa=$masaNo");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kapat'])) {
    $pdo->prepare('DELETE FROM adisyonlar WHERE masaNo = ?')->execute([$masaNo]);
    $pdo->prepare('UPDATE masalar SET durum = 0 WHERE masaNo = ?')->execute([$masaNo]);

    header('Location: index.php');
    exit;
}

if (isset($_GET['ok'])) {
    $mesaj = 'Ürün adisyona eklendi.';
}

$masaStmt = $pdo->prepare('SELECT * FROM masalar WHERE masaNo = ?');
$masaStmt->execute([$masaNo]);
$masa = $masaStmt->fetch(PDO::FETCH_ASSOC);
$doluMu = ($masa['durum'] ?? 0) == 1;

$urunler = $pdo->query('SELECT * FROM urunler ORDER BY urunAdi')->fetchAll(PDO::FETCH_ASSOC);

$kalemStmt = $pdo->prepare('
    SELECT a.id, a.urunMiktar, u.urunAdi, u.fiyat
    FROM adisyonlar a
    JOIN urunler u ON u.id = a.urunId
    WHERE a.masaNo = ?
');
$kalemStmt->execute([$masaNo]);
$kalemler = $kalemStmt->fetchAll(PDO::FETCH_ASSOC);

$araToplam = 0;
foreach ($kalemler as $k) {
    $araToplam += $k['fiyat'] * $k['urunMiktar'];
}
$kdv = $araToplam * 0.05;
$genelToplam = $araToplam + $kdv;
?>
<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>BOSTANLI SÖĞÜŞÇÜSÜ - Adisyon</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="style.css">
</head>
<body>

<?php require_once 'header.php'; ?>

<div class="container-fluid px-3 px-md-4 py-4">
  <div class="d-flex align-items-center gap-2 mb-3">
    <h5 class="fw-semibold mb-0">Masa <?= $masaNo ?> - Adisyon</h5>
    <span class="badge <?= $doluMu ? 'badge-dolu' : 'badge-bos' ?> rounded-pill px-2 py-1">
      <?= $doluMu ? 'Dolu' : 'Boş' ?>
    </span>
  </div>

  <?php if ($mesaj): ?>
    <div class="alert alert-success py-2 small"><?= $mesaj ?></div>
  <?php endif; ?>

  <div class="row g-3">
    <div class="col-12 col-lg-4">
      <div class="panel-card p-3 h-100">
        <h6 class="fw-bold mb-3">Ürün Ekle</h6>

        <form method="post">
          <input type="hidden" name="masa_no" value="<?= $masaNo ?>">

          <div class="mb-2">
            <label class="form-label small text-light mb-1">1. Kategori Seçin</label>
            <select id="kategoriSelect" class="form-select form-select-sm">
              <option value="">Tümü</option>
              <option value="yiyecek">Yiyecek</option>
              <option value="içecek">İçecek</option>
            </select>
          </div>

          <div class="mb-2">
            <label class="form-label small text-light mb-1">2. Ürün Seçin</label>
            <select name="urun_id" id="urunSelect" class="form-select form-select-sm" required>
              <?php foreach ($urunler as $u): ?>
                <option value="<?= $u['id'] ?>" data-kat="<?= strtolower((string)$u['urunKategori']) ?>">
                  <?= htmlspecialchars((string)$u['urunAdi']) ?> (<?= $u['fiyat'] ?> ₺ · Stok: <?= $u['urunStok'] ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="d-flex gap-2 mb-3">
            <input type="number" name="miktar" class="form-control form-control-sm" value="1" min="1" style="width: 80px;" />
            <button type="submit" name="ekle" class="btn btn-warning btn-sm fw-semibold flex-grow-1">Ekle</button>
          </div>
        </form>

        <div class="text-light small mb-2">Hızlı Seçim</div>
        <div class="d-flex flex-wrap gap-2">
          <?php foreach (array_slice($urunler, 0, 4) as $u): ?>
            <form method="post" class="m-0">
              <input type="hidden" name="masa_no" value="<?= $masaNo ?>">
              <input type="hidden" name="urun_id" value="<?= $u['id'] ?>">
              <input type="hidden" name="miktar" value="1">
              <button type="submit" name="ekle" class="btn btn-outline-secondary btn-sm text-light">
                <?= htmlspecialchars((string)$u['urunAdi']) ?>
              </button>
            </form>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <div class="col-12 col-lg-8">
      <div class="panel-card p-3">
        <div class="table-responsive">
          <table class="table table-dark-custom align-middle mb-3">
            <thead>
              <tr class="text-light small">
                <th>Ürün</th>
                <th>Adet</th>
                <th>Birim</th>
                <th class="text-end">Toplam</th>
                <th class="text-end">Sil</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($kalemler as $k): ?>
                <?php $satirToplam = $k['fiyat'] * $k['urunMiktar']; ?>
                <tr>
                  <td><?= htmlspecialchars((string)$k['urunAdi']) ?></td>
                  <td><?= $k['urunMiktar'] ?></td>
                  <td><?= number_format((float)$k['fiyat'], 2, ',', '.') ?> ₺</td>
                  <td class="text-end"><?= number_format((float)$satirToplam, 2, ',', '.') ?> ₺</td>
                  <td class="text-end">
                    <a href="adisyon.php?masa=<?= $masaNo ?>&sil=<?= $k['id'] ?>" class="btn btn-outline-danger btn-sm py-0 px-2">X</a>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$kalemler): ?>
                <tr><td colspan="5" class="text-center text-secondary">Henüz ürün yok.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <div class="border-top border-secondary pt-3">
          <div class="d-flex justify-content-between small text-light mb-1">
            <span>Ara Toplam:</span><span><?= number_format($araToplam, 2, ',', '.') ?> ₺</span>
          </div>
          <div class="d-flex justify-content-between small text-light mb-1">
            <span>KDV (%5):</span><span><?= number_format($kdv, 2, ',', '.') ?> ₺</span>
          </div>
          <div class="d-flex justify-content-between fw-bold fs-5 text-warning mt-2">
            <span>Genel Toplam:</span><span><?= number_format($genelToplam, 2, ',', '.') ?> ₺</span>
          </div>
        </div>

        <div class="d-flex flex-wrap gap-2 mt-3">
          <a href="fis.php?masa=<?= $masaNo ?>" class="btn btn-success btn-sm fw-semibold px-3">Hesabı Çıkar</a>
          <form method="post" class="m-0">
            <input type="hidden" name="masa_no" value="<?= $masaNo ?>">
            <button type="submit" name="kapat" class="btn btn-danger btn-sm fw-semibold px-3">Masayı Kapat</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
  const kategoriSelect = document.getElementById('kategoriSelect');
  const urunSelect = document.getElementById('urunSelect');
  const tumOpsiyonlar = [...urunSelect.options];

  kategoriSelect.addEventListener('change', () => {
    const secilen = kategoriSelect.value;
    urunSelect.innerHTML = '';
    tumOpsiyonlar.forEach(opt => {
      if (!secilen || opt.dataset.kat === secilen) {
        urunSelect.appendChild(opt);
      }
    });
  });
</script>
</body>
</html>
