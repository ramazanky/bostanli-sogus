<?php
require_once 'db.php';

$pdo = getDbConnection();
$mesaj = '';
$hata = '';

function ozyinelemeliEnvanterDegeri(array $kalemler, int $index = 0): float {
    if ($index >= count($kalemler)) {
        return 0.0;
    }
    $adet  = max(0.0, (float)($kalemler[$index]['stok_miktari'] ?? 0));
    $fiyat = max(0.0, (float)($kalemler[$index]['birim_fiyat'] ?? 0));
    return ($adet * $fiyat) + ozyinelemeliEnvanterDegeri($kalemler, $index + 1);
}

    $satirDegeri = (float)($urunler[$index]['urunStok'] ?? 0) * (float)($urunler[$index]['fiyat'] ?? 0);
    return $satirDegeri + ozyinelemeliEnvanterDegeri($urunler, $index + 1);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['siparis_id'])) {
        $urunId = (int)$_POST['siparis_id'];
        $ekAdet = max(1, (int)($_POST['siparis_adet'] ?? 10));

        $stmt = $pdo->prepare('UPDATE urunler SET urunStok = COALESCE(urunStok, 0) + ? WHERE id = ?');
        $stmt->execute([$ekAdet, $urunId]);

        header('Location: stok.php?ok=siparis');
        exit;
    }

    if (isset($_POST['stok_kaydet'])) {
        $id = (int)($_POST['urun_id'] ?? 0);
        $urunAdi = trim((string)($_POST['urun_adi'] ?? ''));
        $kategori = trim((string)($_POST['kategori'] ?? 'Genel'));
        $birim = trim((string)($_POST['birim'] ?? 'adet'));
        $fiyat = max(0, (int)($_POST['fiyat'] ?? 0));
        $kritik = max(0, (int)($_POST['kritik_stok'] ?? 5));
        $stok = max(0, (int)($_POST['stok'] ?? 0));

        if ($urunAdi === '') {
            $hata = 'Ürün adı girin.';
        } elseif ($id > 0) {
            $guncelle = $pdo->prepare(
                'UPDATE urunler
                 SET urunKategori = ?, urunAdi = ?, birim = ?, urunStok = ?, kritikStok = ?, fiyat = ?
                 WHERE id = ?'
            );
            $guncelle->execute([$kategori ?: 'Genel', $urunAdi, $birim ?: 'adet', $stok, $kritik, $fiyat, $id]);

            header('Location: stok.php?ok=guncelle');
            exit;
        } else {
            $ekle = $pdo->prepare(
                'INSERT INTO urunler (urunKategori, urunAdi, birim, urunStok, kritikStok, fiyat)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $ekle->execute([$kategori ?: 'Genel', $urunAdi, $birim ?: 'adet', $stok, $kritik, $fiyat]);

            header('Location: stok.php?ok=ekle');
            exit;
        }
    }
}

if (isset($_GET['ok'])) {
    if ($_GET['ok'] === 'siparis') {
        $mesaj = 'Sipariş stoğa eklendi.';
    } elseif ($_GET['ok'] === 'guncelle') {
        $mesaj = 'Ürün güncellendi.';
    } else {
        $mesaj = 'Yeni ürün eklendi.';
    }
}

$urunler = $pdo->query(
    'SELECT id, urunKategori, urunAdi, birim, urunStok, kritikStok, fiyat FROM urunler ORDER BY urunAdi ASC'
)->fetchAll();

$toplamCesit = count($urunler);
$toplamAdet = 0;
$kritikUrunler = [];

foreach ($urunler as $u) {
    $stok = (int)($u['urunStok'] ?? 0);
    $kritik = (int)($u['kritikStok'] ?? 5);

    $toplamAdet += $stok;

    if ($stok <= $kritik) {
        $kritikUrunler[] = $u;
    }
}

$envanterDegeri = ozyinelemeliEnvanterDegeri($urunler);
$kritikSayisi = count($kritikUrunler);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>BOSTANLI SÖĞÜŞÇÜSÜ - Stok Yönetimi</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="style.css">
</head>
<body>

<?php require_once 'header.php'; ?>

  <div class="container-fluid px-3 px-md-4 py-4">
    <h5 class="fw-semibold mb-3">Stok Yönetimi / Envanter</h5>

    <?php if ($mesaj): ?>
      <div class="alert alert-success py-2 small"><?= htmlspecialchars($mesaj) ?></div>
    <?php endif; ?>
    <?php if ($hata): ?>
      <div class="alert alert-danger py-2 small"><?= htmlspecialchars($hata) ?></div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
      <div class="col-6 col-md-3">
        <div class="stat-card p-3 h-100">
          <div class="stat-label">Toplam Ürün Çeşidi</div>
          <div class="stat-value"><?= $toplamCesit ?></div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="stat-card p-3 h-100">
          <div class="stat-label">Kritik Stoktaki Ürünler</div>
          <div class="stat-value text-danger"><?= $kritikSayisi ?></div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="stat-card p-3 h-100">
          <div class="stat-label">Toplam Stok Adedi</div>
          <div class="stat-value"><?= number_format($toplamAdet, 0, ',', '.') ?> adet</div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="stat-card p-3 h-100">
          <div class="stat-label">Envanter Değeri</div>
          <div class="stat-value"><?= number_format($envanterDegeri, 0, ',', '.') ?> ₺</div>
        </div>
      </div>
    </div>

    <div class="row g-3">
      <div class="col-12 col-lg-8">
        <div class="panel-card p-3 h-100">
          <h6 class="fw-bold mb-3">Stok Durumu ve Takip</h6>
          <div class="table-responsive">
            <table class="table table-dark-custom align-middle mb-0">
              <thead>
                <tr class="text-light small">
                  <th>Ürün Adı</th>
                  <th>Kategori</th>
                  <th>Kalan Stok</th>
                  <th>Birim</th>
                  <th>Fiyat</th>
                  <th>Durum</th>
                  <th class="text-end">Düzenle</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($urunler as $u): ?>
                  <?php
                  $stok = (int)($u['urunStok'] ?? 0);
                  $kritik = (int)($u['kritikStok'] ?? 5);

                  if ($stok <= $kritik) {
                      $badge = 'bg-danger';
                      $durum = 'Kritik';
                  } elseif ($stok <= $kritik * 2) {
                      $badge = 'bg-warning text-dark';
                      $durum = 'Azalıyor';
                  } else {
                      $badge = 'bg-success';
                      $durum = 'Yeterli';
                  }
                  ?>
                  <tr>
                    <td><?= htmlspecialchars((string)$u['urunAdi']) ?></td>
                    <td><?= htmlspecialchars((string)$u['urunKategori']) ?></td>
                    <td><?= $stok ?></td>
                    <td><?= htmlspecialchars((string)$u['birim']) ?></td>
                    <td><?= (int)($u['fiyat'] ?? 0) ?> ₺</td>
                    <td><span class="badge <?= $badge ?>"><?= $durum ?></span></td>
                    <td class="text-end">
                      <button
                        type="button"
                        class="btn btn-outline-warning btn-sm py-0 px-2 duzenle-btn"
                        title="Düzenle"
                        data-id="<?= (int)$u['id'] ?>"
                        data-adi="<?= htmlspecialchars((string)$u['urunAdi'], ENT_QUOTES) ?>"
                        data-kategori="<?= htmlspecialchars((string)$u['urunKategori'], ENT_QUOTES) ?>"
                        data-birim="<?= htmlspecialchars((string)$u['birim'], ENT_QUOTES) ?>"
                        data-stok="<?= $stok ?>"
                        data-kritik="<?= $kritik ?>"
                        data-fiyat="<?= (int)($u['fiyat'] ?? 0) ?>"
                      >&#9998;</button>
                    </td>
                  </tr>
                <?php endforeach; ?>
                <?php if (!$urunler): ?>
                  <tr><td colspan="7" class="text-center text-secondary">Ürün kaydı bulunamadı.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="col-12 col-lg-4 d-flex flex-column gap-3">
        <div class="panel-card p-3">
          <h6 class="fw-bold mb-3">Kritik Stok Uyarıları</h6>
          <?php foreach ($kritikUrunler as $ku): ?>
            <form method="post" class="alert-item d-flex justify-content-between align-items-center mb-2">
              <span class="small text-light">
                <?= htmlspecialchars((string)$ku['urunAdi']) ?>: <?= (int)$ku['urunStok'] ?> <?= htmlspecialchars((string)$ku['birim']) ?> kaldı (Min: <?= (int)$ku['kritikStok'] ?>)
              </span>
              <input type="hidden" name="siparis_id" value="<?= (int)$ku['id'] ?>">
              <input type="hidden" name="siparis_adet" value="10">
              <button type="submit" class="btn btn-danger btn-sm py-0 px-2">Sipariş Ver</button>
            </form>
          <?php endforeach; ?>
          <?php if (!$kritikUrunler): ?>
            <div class="small text-secondary">Kritik stokta ürün yok.</div>
          <?php endif; ?>
        </div>

        <div class="panel-card p-3">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="fw-bold mb-0" id="formBaslik">Yeni Ürün Ekle</h6>
            <button type="button" class="btn btn-outline-light btn-sm py-0 px-2" id="temizleBtn">Temizle</button>
          </div>

          <form method="post" id="stokForm">
            <input type="hidden" name="urun_id" id="urunId" value="">

            <div class="mb-2">
              <input type="text" name="urun_adi" id="urunAdi" class="form-control form-control-sm" placeholder="Ürün Adı" required />
            </div>

            <div class="row g-2 mb-2">
              <div class="col-6">
                <input type="text" name="kategori" id="urunKategori" class="form-control form-control-sm" placeholder="Kategori (yiyecek/icecek)" />
              </div>
              <div class="col-6">
                <input type="text" name="birim" id="urunBirim" class="form-control form-control-sm" placeholder="Birim (adet/porsiyon)" />
              </div>
            </div>

            <div class="row g-2 mb-2">
              <div class="col-4">
                <input type="number" name="stok" id="urunStok" class="form-control form-control-sm" placeholder="Stok" min="0" value="0" required />
              </div>
              <div class="col-4">
                <input type="number" name="kritik_stok" id="kritikStok" class="form-control form-control-sm" placeholder="Kritik" min="0" value="5" />
              </div>
              <div class="col-4">
                <input type="number" name="fiyat" id="urunFiyat" class="form-control form-control-sm" placeholder="Fiyat" min="0" value="0" />
              </div>
            </div>

            <button type="submit" name="stok_kaydet" id="kaydetBtn" class="btn btn-warning btn-sm fw-semibold w-100">Kaydet</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    const urunId = document.getElementById('urunId');
    const urunAdi = document.getElementById('urunAdi');
    const urunKategori = document.getElementById('urunKategori');
    const urunBirim = document.getElementById('urunBirim');
    const urunStok = document.getElementById('urunStok');
    const kritikStok = document.getElementById('kritikStok');
    const urunFiyat = document.getElementById('urunFiyat');
    const formBaslik = document.getElementById('formBaslik');
    const kaydetBtn = document.getElementById('kaydetBtn');
    const temizleBtn = document.getElementById('temizleBtn');

    document.querySelectorAll('.duzenle-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        urunId.value = btn.dataset.id;
        urunAdi.value = btn.dataset.adi;
        urunKategori.value = btn.dataset.kategori;
        urunBirim.value = btn.dataset.birim;
        urunStok.value = btn.dataset.stok;
        kritikStok.value = btn.dataset.kritik;
        urunFiyat.value = btn.dataset.fiyat;

        formBaslik.textContent = btn.dataset.adi;
        kaydetBtn.textContent = 'Güncelle';
        urunAdi.focus();
      });
    });
  </script>
</body>
</html>
