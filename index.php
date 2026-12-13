<?php
require_once "ayarlar.php";

$mesaj = "";
$mesajTipi = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["durum_guncelle"])) {
    $kitapId = isset($_POST["kitap_id"]) ? (int)$_POST["kitap_id"] : 0;
    $yeniDurum = $_POST["yeni_durum"] ?? "";
    $uyeAdi = trim($_POST["uye_adi"] ?? "");
    if ($uyeAdi === "") {
        $uyeAdi = "Kütüphane Üyesi";
    }
    $bugun = date("Y-m-d");

    if ($kitapId > 0 && in_array($yeniDurum, ["rafta", "oduncte"], true)) {
        try {
            $db->beginTransaction();

            $aktifSorgu = $db->prepare("
                SELECT id FROM oduncler 
                WHERE kitap_id = :kitap_id AND iade_tarihi IS NULL 
                ORDER BY id DESC LIMIT 1
            ");
            $aktifSorgu->execute([":kitap_id" => $kitapId]);
            $aktifKayit = $aktifSorgu->fetch(PDO::FETCH_ASSOC);

            if ($yeniDurum === "oduncte") {
                if (!$aktifKayit) {
                    $ekle = $db->prepare("
                        INSERT INTO oduncler (kitap_id, uye_adi, alis_tarihi, iade_tarihi) 
                        VALUES (:kitap_id, :uye_adi, :alis_tarihi, NULL)
                    ");
                    $ekle->execute([
                        ":kitap_id" => $kitapId,
                        ":uye_adi" => $uyeAdi,
                        ":alis_tarihi" => $bugun
                    ]);
                } else {
                    $guncelleUye = $db->prepare("
                        UPDATE oduncler SET uye_adi = :uye_adi WHERE id = :id
                    ");
                    $guncelleUye->execute([
                        ":uye_adi" => $uyeAdi,
                        ":id" => $aktifKayit["id"]
                    ]);
                }
                $mesaj = "Kitap durumu 'Ödünçte' olarak güncellendi.";
                $mesajTipi = "basari";
            } else {
                if ($aktifKayit) {
                    $iadeEt = $db->prepare("
                        UPDATE oduncler SET iade_tarihi = :iade_tarihi WHERE id = :id
                    ");
                    $iadeEt->execute([
                        ":iade_tarihi" => $bugun,
                        ":id" => $aktifKayit["id"]
                    ]);
                }
                $mesaj = "Kitap durumu 'Rafta' olarak güncellendi.";
                $mesajTipi = "basari";
            }

            $db->commit();
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $mesaj = "Güncelleme sırasında bir hata oluştu.";
            $mesajTipi = "hata";
        }
    }
}

$sql = "
    SELECT 
        k.id,
        k.baslik,
        k.yayin_yili,
        y.ad_soyad AS yazar_adi,
        o.uye_adi,
        o.alis_tarihi,
        o.iade_tarihi,
        CASE 
            WHEN o.id IS NOT NULL AND o.iade_tarihi IS NULL THEN 1 
            ELSE 0 
        END AS oduncte_mi
    FROM kitaplar k
    INNER JOIN yazarlar y ON k.yazar_id = y.id
    LEFT JOIN oduncler o ON o.kitap_id = k.id AND o.iade_tarihi IS NULL
    ORDER BY k.id ASC
";

$kitaplar = $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);

$toplamKitap = count($kitaplar);
$oduncteSayisi = 0;
foreach ($kitaplar as $k) {
    if ((int)$k['oduncte_mi'] === 1) {
        $oduncteSayisi++;
    }
}
$raftaSayisi = $toplamKitap - $oduncteSayisi;
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kütüphane Kataloğu</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 32px 20px 48px;
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            background: #080e1a;
            color: #eef2f7;
            position: relative;
            overflow-x: hidden;
            min-height: 100vh;
        }

        #arkaPlanTuval {
            position: fixed;
            inset: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
            pointer-events: none;
        }

        .kapsayici {
            position: relative;
            z-index: 1;
            max-width: 1200px;
            margin: 0 auto;
        }

        .ust-baslik {
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .ust-baslik h1 { margin: 0 0 6px; font-size: 28px; }
        .ust-baslik h1 span { color: #f5b942; }
        .ust-baslik p { margin: 0; color: #94a3b8; font-size: 14px; }

        .bildirim {
            margin-bottom: 16px;
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            background: rgba(34, 197, 94, 0.14);
            border: 1px solid rgba(34, 197, 94, 0.35);
            color: #86efac;
        }
        .bildirim.hata {
            background: rgba(239, 68, 68, 0.15);
            border-color: rgba(239, 68, 68, 0.4);
            color: #fca5a5;
        }

        .ozet-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 14px;
            margin-bottom: 20px;
        }
        .ozet-kart {
            background: rgba(17, 28, 46, 0.82);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 12px;
            padding: 16px;
        }
        .ozet-etiket { font-size: 12px; color: #94a3b8; margin-bottom: 6px; text-transform: uppercase; }
        .ozet-deger { font-size: 26px; font-weight: 700; }
        .altin { color: #f5b942; }
        .yesil { color: #22c55e; }
        .turuncu { color: #f97316; }

        .filtre-cubugu {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: space-between;
            align-items: center;
            background: rgba(17, 28, 46, 0.82);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 12px;
            padding: 12px;
            margin-bottom: 18px;
        }
        .arama-kutusu {
            flex: 1;
            min-width: 220px;
            padding: 10px 12px;
            border-radius: 8px;
            border: 1px solid rgba(255,255,255,0.12);
            background: rgba(11, 19, 32, 0.9);
            color: #eef2f7;
            font-size: 14px;
            outline: none;
        }
        .arama-kutusu:focus {
            border-color: #f5b942;
        }
        .filtre-butonlar {
            display: inline-flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        .filtre-btn {
            border: 1px solid rgba(255,255,255,0.12);
            background: transparent;
            color: #94a3b8;
            padding: 8px 14px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.15s ease;
        }
        .filtre-btn:hover {
            color: #eef2f7;
        }
        .filtre-btn.aktif {
            background: rgba(245,185,66,0.15);
            color: #f5b942;
            border-color: rgba(245,185,66,0.4);
        }

        .tablo-kutu {
            background: rgba(17, 28, 46, 0.84);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 14px;
            overflow-x: auto;
        }
        table {
            width: 100%;
            min-width: 920px;
            border-collapse: collapse;
        }
        th, td {
            padding: 13px 14px;
            text-align: left;
            border-bottom: 1px solid rgba(255,255,255,0.08);
            font-size: 14px;
            vertical-align: middle;
        }
        th {
            background: rgba(255,255,255,0.03);
            color: #94a3b8;
            font-size: 12px;
            text-transform: uppercase;
            white-space: nowrap;
        }
        tbody tr:last-child td {
            border-bottom: none;
        }
        tbody tr:hover {
            background: rgba(23, 38, 63, 0.85);
        }

        .rozet-oduncte {
            display: inline-block;
            padding: 4px 10px;
            background: rgba(249,115,22,0.18);
            color: #fdba74;
            border: 1px solid rgba(249,115,22,0.4);
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }
        .rozet-rafta {
            display: inline-block;
            padding: 4px 10px;
            background: rgba(34,197,94,0.15);
            color: #86efac;
            border: 1px solid rgba(34,197,94,0.35);
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }

        .odunc-bilgi-metin {
            display: inline-block;
            max-width: 240px;
            line-height: 1.35;
            color: #e2e8f0;
            font-size: 13px;
        }

        .durum-form {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            flex-wrap: nowrap;
            white-space: nowrap;
        }
        .durum-secim {
            width: 104px;
            padding: 7px 9px;
            border-radius: 8px;
            border: 1px solid rgba(255,255,255,0.14);
            background: #0b1320;
            color: #eef2f7;
            font-size: 13px;
            cursor: pointer;
            outline: none;
        }
        .durum-secim:focus {
            border-color: #f5b942;
        }
        .uye-giris {
            width: 152px;
            padding: 7px 10px;
            border-radius: 8px;
            border: 1px solid rgba(255,255,255,0.14);
            background: #0b1320;
            color: #eef2f7;
            font-size: 12px;
            outline: none;
        }
        .uye-giris:focus {
            border-color: #f5b942;
        }
        .guncelle-btn {
            padding: 7px 13px;
            border-radius: 8px;
            border: 1px solid rgba(245, 185, 66, 0.45);
            background: rgba(245, 185, 66, 0.16);
            color: #f5b942;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.15s ease;
        }
        .guncelle-btn:hover {
            background: rgba(245, 185, 66, 0.28);
        }

        .sonuc-yok { display: none; padding: 24px; text-align: center; color: #94a3b8; }

        @media (max-width: 720px) {
            .ozet-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <canvas id="arkaPlanTuval"></canvas>

    <div class="kapsayici">
        <div class="ust-baslik">
            <h1>Kütüphane <span>Kataloğu</span></h1>
            <p>Kitap envanteri, yazar bilgileri ve güncel ödünç durumları</p>
        </div>

        <?php if ($mesaj !== ""): ?>
            <div class="bildirim <?= $mesajTipi === "hata" ? "hata" : "" ?>">
                <?= htmlspecialchars($mesaj) ?>
            </div>
        <?php endif; ?>

        <div class="ozet-grid">
            <div class="ozet-kart">
                <div class="ozet-etiket">Toplam Kitap</div>
                <div class="ozet-deger altin"><?= (int)$toplamKitap ?></div>
            </div>
            <div class="ozet-kart">
                <div class="ozet-etiket">Rafta Mevcut</div>
                <div class="ozet-deger yesil"><?= (int)$raftaSayisi ?></div>
            </div>
            <div class="ozet-kart">
                <div class="ozet-etiket">Ödünçte</div>
                <div class="ozet-deger turuncu"><?= (int)$oduncteSayisi ?></div>
            </div>
        </div>

        <div class="filtre-cubugu">
            <input type="text" id="aramaInput" class="arama-kutusu" placeholder="Kitap adı veya yazar ara...">
            <div class="filtre-butonlar">
                <button type="button" class="filtre-btn aktif" data-durum="hepsi">Tümü</button>
                <button type="button" class="filtre-btn" data-durum="oduncte">Ödünçte</button>
                <button type="button" class="filtre-btn" data-durum="rafta">Rafta</button>
            </div>
        </div>

        <div class="tablo-kutu">
            <table>
                <thead>
                    <tr>
                        <th>Kitap Adı</th>
                        <th>Yazar</th>
                        <th>Yayın Yılı</th>
                        <th>Durum</th>
                        <th>Ödünç Bilgisi</th>
                        <th>Durum Değiştir</th>
                    </tr>
                </thead>
                <tbody id="kitapTabloGovde">
                    <?php foreach ($kitaplar as $kitap): ?>
                        <?php $isOduncte = ((int)$kitap['oduncte_mi'] === 1); ?>
                        <tr
                            data-durum="<?= $isOduncte ? 'oduncte' : 'rafta' ?>"
                            data-arama="<?= htmlspecialchars(strtolower($kitap['baslik'] . ' ' . $kitap['yazar_adi'])) ?>"
                        >
                            <td><strong><?= htmlspecialchars($kitap['baslik']) ?></strong></td>
                            <td><?= htmlspecialchars($kitap['yazar_adi']) ?></td>
                            <td><?= htmlspecialchars($kitap['yayin_yili']) ?></td>
                            <td>
                                <?php if ($isOduncte): ?>
                                    <span class="rozet-oduncte">Ödünçte</span>
                                <?php else: ?>
                                    <span class="rozet-rafta">Rafta</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($isOduncte): ?>
                                    <span class="odunc-bilgi-metin">
                                        <?= htmlspecialchars($kitap['uye_adi']) ?> · Alış: <?= htmlspecialchars($kitap['alis_tarihi']) ?>
                                    </span>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="post" class="durum-form">
                                    <input type="hidden" name="kitap_id" value="<?= (int)$kitap['id'] ?>">
                                    <select name="yeni_durum" class="durum-secim">
                                        <option value="rafta" <?= !$isOduncte ? "selected" : "" ?>>Rafta</option>
                                        <option value="oduncte" <?= $isOduncte ? "selected" : "" ?>>Ödünçte</option>
                                    </select>
                                    <input
                                        type="text"
                                        name="uye_adi"
                                        class="uye-giris"
                                        placeholder="Üye adı (opsiyonel)"
                                        value="<?= $isOduncte ? htmlspecialchars($kitap['uye_adi']) : "" ?>"
                                    >
                                    <button type="submit" name="durum_guncelle" class="guncelle-btn">Güncelle</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <div id="sonucYok" class="sonuc-yok">Uygun kitap bulunamadı.</div>
        </div>
    </div>

    <script>
        const aramaInput = document.getElementById("aramaInput");
        const filtreButonlar = document.querySelectorAll(".filtre-btn");
        const satirlar = document.querySelectorAll("#kitapTabloGovde tr");
        const sonucYok = document.getElementById("sonucYok");
        let aktifDurum = "hepsi";

        function filtrele() {
            const q = aramaInput.value.trim().toLowerCase();
            let sayac = 0;
            satirlar.forEach((tr) => {
                const durumOk = aktifDurum === "hepsi" || tr.dataset.durum === aktifDurum;
                const aramaOk = q === "" || (tr.dataset.arama || "").includes(q);
                if (durumOk && aramaOk) {
                    tr.style.display = "";
                    sayac++;
                } else {
                    tr.style.display = "none";
                }
            });
            sonucYok.style.display = sayac === 0 ? "block" : "none";
        }

        aramaInput.addEventListener("input", filtrele);
        filtreButonlar.forEach((btn) => {
            btn.addEventListener("click", () => {
                filtreButonlar.forEach((b) => b.classList.remove("aktif"));
                btn.classList.add("aktif");
                aktifDurum = btn.dataset.durum;
                filtrele();
            });
        });

        const tuval = document.getElementById("arkaPlanTuval");
        const ctx = tuval.getContext("2d");
        let genislik, yukseklik, baloncuklar;

        const renkler = [
            "rgba(245, 185, 66, 0.14)",
            "rgba(56, 189, 248, 0.12)",
            "rgba(99, 102, 241, 0.12)",
            "rgba(34, 197, 94, 0.08)"
        ];

        function boyutlandir() {
            genislik = tuval.width = window.innerWidth;
            yukseklik = tuval.height = window.innerHeight;
            const adet = Math.min(26, Math.max(12, Math.floor((genislik * yukseklik) / 55000)));
            baloncuklar = Array.from({ length: adet }, () => ({
                x: Math.random() * genislik,
                y: Math.random() * yukseklik,
                r: 14 + Math.random() * 44,
                vx: (Math.random() - 0.5) * 0.35,
                vy: -0.15 - Math.random() * 0.35,
                renk: renkler[Math.floor(Math.random() * renkler.length)],
                faz: Math.random() * Math.PI * 2
            }));
        }

        function ciz() {
            ctx.clearRect(0, 0, genislik, yukseklik);

            const grad = ctx.createRadialGradient(genislik * 0.8, 60, 20, genislik * 0.8, 60, genislik * 0.65);
            grad.addColorStop(0, "rgba(245, 185, 66, 0.08)");
            grad.addColorStop(0.5, "rgba(29, 78, 216, 0.08)");
            grad.addColorStop(1, "rgba(8, 14, 26, 0)");
            ctx.fillStyle = grad;
            ctx.fillRect(0, 0, genislik, yukseklik);

            for (const b of baloncuklar) {
                b.faz += 0.012;
                b.x += b.vx + Math.sin(b.faz) * 0.15;
                b.y += b.vy;

                if (b.y + b.r < -20) {
                    b.y = yukseklik + b.r + 10;
                    b.x = Math.random() * genislik;
                }
                if (b.x < -b.r) b.x = genislik + b.r;
                if (b.x > genislik + b.r) b.x = -b.r;

                ctx.beginPath();
                ctx.arc(b.x, b.y, b.r, 0, Math.PI * 2);
                ctx.fillStyle = b.renk;
                ctx.fill();

                ctx.lineWidth = 1;
                ctx.strokeStyle = "rgba(255, 255, 255, 0.05)";
                ctx.stroke();
            }

            requestAnimationFrame(ciz);
        }

        window.addEventListener("resize", boyutlandir);
        boyutlandir();
        ciz();
    </script>
</body>
</html>
