<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>BOSTANLI SÖĞÜŞÇÜSÜ - Yazdır</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    body {
      background-color: #111315;
      color: #f1f3f4;
      font-family: "Courier New", Courier, monospace;
      padding: 24px 12px;
    }
    .fis-kagit {
      width: 320px;
      max-width: 100%;
      margin: 0 auto;
      background-color: #ffffff;
      color: #111111;
      padding: 20px 18px;
      border-radius: 4px;
      font-size: 0.9rem;
    }
    .cizgi {
      border-top: 1px dashed #444444;
      margin: 12px 0;
    }
    @media print {
      body {
        background-color: #ffffff;
        color: #000000;
        padding: 0;
      }
      .fis-kagit {
        width: 100%;
        padding: 0;
        border-radius: 0;
      }
      .yazdirma-bar {
        display: none !important;
      }
    }
  </style>
</head>
<body>

  <div class="fis-kagit">
    <div class="text-center fw-bold fs-6">BOSTANLI SÖĞÜŞÇÜSÜ</div>
    <div class="text-center small mb-2">İzmir / Bostanlı</div>

    <div class="small mb-2">
      Tarih: 28.12.2026 - 20:45<br />
      Masa: Masa 3<br />
      Fiş No: 0002
    </div>

    <div class="cizgi"></div>

    <div class="d-flex justify-content-between"><span>2 x Söğüş Ekmek</span><span>90,00 ₺</span></div>
    <div class="d-flex justify-content-between"><span>2 x Ayran</span><span>30,00 ₺</span></div>
    <div class="d-flex justify-content-between"><span>1 x Söğüş Porsiyon</span><span>75,00 ₺</span></div>
    <div class="d-flex justify-content-between"><span>1 x Şalgam</span><span>18,00 ₺</span></div>

    <div class="cizgi"></div>

    <div class="d-flex justify-content-between small"><span>ARA TOPLAM:</span><span>213,00 ₺</span></div>
    <div class="d-flex justify-content-between small"><span>KDV (%5):</span><span>10,65 ₺</span></div>

    <div class="cizgi"></div>

    <div class="d-flex justify-content-between fw-bold fs-6">
      <span>GENEL TOPLAM:</span>
      <span>223,65 ₺</span>
    </div>

    <div class="text-center small mt-3">Afiyet olsun, yine bekleriz.</div>
  </div>


<script>
  let kapandi = false;

  addEventListener("load", () => setTimeout(() => print(), 100));
  addEventListener("afterprint", () => {
    if (kapandi) return;
    kapandi = true;
    close();
    setTimeout(() => location.replace("fis.php"), 200);
  });
</script>
</body>
</html>
