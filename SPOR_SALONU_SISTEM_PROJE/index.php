<?php
session_start();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

// ------------------------------------------------------------------
// Ayarlar: veritabanında tutulmayan, salona göre düzenlenecek bilgiler
// ------------------------------------------------------------------
$SALON_KAPASITESI = SALON_KAPASITESI;   // includes/functions.php içinde tanımlı (paneller de kullanır)

// Üyelik paketleri: ad ve fiyat, kayıt ve ödemede kullanılan UYELIK_PLANLARI'ndan gelir
// (includes/functions.php). Böylece anasayfadaki fiyat ile ödenen tutar her zaman aynıdır.
// Anahtar = plan numarası; "Planı Seç" düğmesi bu numarayla kayıt sayfasını açar.
$PAKET_DETAYLARI = [
    1 => [
        'etiket' => 'BAŞLANGIÇ',
        'donem' => 'ay',
        'populer' => false,
        'ozellik' => ['06:00 – 24:00 sınırsız salon kullanımı', 'Grup derslerine katılım', 'Kişiye özel başlangıç programı'],
    ],
    2 => [
        'etiket' => 'PERFORMANS',
        'donem' => '3 ay',
        'populer' => true,
        'ozellik' => ['Aylık üyeliğin tüm hakları', 'Aylık 1.330 ₺ (%11 avantaj)', 'Antrenör tarafından hazırlanan program', 'Ölçüm ve gelişim takibi'],
    ],
    3 => [
        'etiket' => 'UZUN VADE',
        'donem' => 'yıl',
        'populer' => false,
        'ozellik' => ['3 aylık üyeliğin tüm hakları', 'Aylık yaklaşık 1.249 ₺ (%16 avantaj)', 'Düzenli ölçüm ve program güncellemesi'],
    ],
];

$PAKETLER = [];
foreach ($PAKET_DETAYLARI as $plan_no => $detay) {
    $plan = fn_plan($plan_no);
    $PAKETLER[] = $detay + [
        'plan_no' => $plan_no,
        'ad' => $plan['ad'],
        'fiyat' => '₺' . number_format($plan['ucret'], 0, ',', '.'),
    ];
}

// ------------------------------------------------------------------
// Veritabanından canlı bilgiler
// ------------------------------------------------------------------
function sayiAl($conn, $sql)
{
    $sonuc = mysqli_query($conn, $sql);
    if (!$sonuc)
        return 0;
    $satir = mysqli_fetch_row($sonuc);
    return (int) ($satir[0] ?? 0);
}

$uye_sayisi = sayiAl($conn, "SELECT COUNT(*) FROM uyeler");
$antrenor_sayisi = sayiAl($conn, "SELECT COUNT(*) FROM antrenorler");
$haftalik_ders = sayiAl($conn, "SELECT COUNT(*) FROM grup_dersleri WHERE DERS_TARIH BETWEEN NOW() AND NOW() + INTERVAL 7 DAY");
$iceride = sayiAl($conn, "SELECT COUNT(*) FROM giris_kayitlari WHERE CIKIS_SAAT IS NULL AND DATE(GIRIS_SAAT) = CURDATE()");

$doluluk = $SALON_KAPASITESI > 0 ? min(100, (int) round($iceride / $SALON_KAPASITESI * 100)) : 0;
if ($doluluk < 35) {
    $doluluk_durumu = 'SAKİN';
} elseif ($doluluk < 70) {
    $doluluk_durumu = 'İDEAL';
} else {
    $doluluk_durumu = 'YOĞUN';
}

// Yaklaşan grup dersleri ve doluluğu
$dersler = [];
$sonuc = mysqli_query($conn, "
    SELECT g.DERS_ADI, g.DERS_TARIH, g.KONTENJAN, g.KATEGORISI,
           a.ANTRENOR_ADI, a.ANTRENOR_SOY_AD,
           (SELECT COUNT(*) FROM grup_ders_katilim k WHERE k.GRUP_DERS_ID = g.GRUP_DERS_ID) AS DOLU
    FROM grup_dersleri g
    LEFT JOIN antrenorler a ON g.ANTRENOR_ID = a.ANTRENOR_ID
    WHERE g.DERS_TARIH >= NOW()
    ORDER BY g.DERS_TARIH ASC
    LIMIT 6
");
if ($sonuc) {
    while ($satir = mysqli_fetch_assoc($sonuc))
        $dersler[] = $satir;
}
$sonraki_ders = $dersler[0] ?? null;
$kategoriler = array_values(array_unique(array_map(function ($d) {
    return $d['KATEGORISI']; }, $dersler)));

// Antrenör kadrosu
$antrenorler = [];
$sonuc = mysqli_query($conn, "SELECT ANTRENOR_ADI, ANTRENOR_SOY_AD, UZMANLIK_ALANI FROM antrenorler ORDER BY ANTRENOR_ID LIMIT 6");
if ($sonuc) {
    while ($satir = mysqli_fetch_assoc($sonuc))
        $antrenorler[] = $satir;
}

// Giriş yapmış kullanıcıya "Panelime Git" gösterilir
$oturum = $_SESSION['kullanici'] ?? null;
$panelUrl = $oturum ? fn_rolPanelUrl($oturum['rol']) : null;

// ------------------------------------------------------------------
// Küçük yardımcılar
// ------------------------------------------------------------------
// e() ekrana yazarken kaçışlama yapar: includes/functions.php içinde tanımlı.

function gunAdi($tarih)
{
    $gunler = ['Pazar', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi'];
    $zaman = strtotime($tarih);
    if (date('Y-m-d', $zaman) === date('Y-m-d'))
        return 'Bugün';
    if (date('Y-m-d', $zaman) === date('Y-m-d', strtotime('+1 day')))
        return 'Yarın';
    return $gunler[(int) date('w', $zaman)];
}

function basHarfler($ad, $soyad)
{
    return mb_strtoupper(mb_substr($ad, 0, 1) . mb_substr($soyad, 0, 1), 'UTF-8');
}

// Basit çizgi ikonlar (dış kütüphane gerekmesin diye)
function ikon($ad)
{
    $yollar = [
        'halter' => '<path d="M6 7v10M3 9v6M18 7v10M21 9v6M6 12h12"/>',
        'simsek' => '<path d="M13 2 4 14h7l-1 8 9-12h-7l1-8z"/>',
        'kalkan' => '<path d="M12 3 5 6v6c0 4.5 3 7.5 7 9 4-1.5 7-4.5 7-9V6l-7-3z"/>',
        'nabiz' => '<path d="M20.8 6.6a5 5 0 0 0-8.8-2.1 5 5 0 0 0-8.8 2.1C2.4 11 7 15 12 20c5-5 9.6-9 8.8-13.4z"/><path d="M3.5 12h4l2-3 3 6 2-3h6"/>',
        'tik' => '<path d="M20 6 9 17l-5-5"/>',
        'ok' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'capraz' => '<path d="M7 17 17 7M8 7h9v9"/>',
        'alev' => '<path d="M12 2c1 4 5 5.5 5 10a5 5 0 0 1-10 0c0-2 1-3.5 2-4.5 0 2 1 3 2 3 0-3-1-5 1-8.5z"/>',
    ];
    return '<svg class="ikon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . ($yollar[$ad] ?? '') . '</svg>';
}
?>
<!DOCTYPE html>
<html lang="tr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GymTrack | Spor Salonu</title>
    <meta name="description" content="GymTrack spor salonu: grup dersleri, birebir antrenman, ölçüm ve program takibi.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Chakra+Petch:ital,wght@0,600;0,700;1,700&family=Inter:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="assets/css/kinetix.css">
    <link rel="stylesheet" href="assets/css/anasayfa.css">
    <script src="assets/js/arka-plan.js"></script>
</head>

<body>

    <!-- Üst menü -->
    <header class="nav">
        <div class="kap nav-ic">
            <a href="#ust" class="nav-marka">
                <span class="logo-rozet sporcu-yazi">GT</span>
                <span>
                    <span class="logo-ad sporcu-yazi">GYM<span>TRACK</span></span>
                    <span class="logo-alt">PERFORMANS &amp; SPOR KULÜBÜ</span>
                </span>
            </a>

            <nav class="nav-linkler" aria-label="Sayfa bölümleri">
                <a href="#programlar">Programlar</a>
                <a href="#takvim">Ders Takvimi</a>
                <a href="#paketler">Üyelik</a>
                <a href="#antrenorler">Antrenörler</a>
            </nav>

            <div class="nav-butonlar">
                <?php if ($oturum): ?>
                    <a href="<?php echo e($panelUrl); ?>" class="btn btn-ana">Panelime Git <?php echo ikon('capraz'); ?></a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-cam cam">Giriş Yap</a>
                    <a href="kayit.php" class="btn btn-ana">Üye Ol <?php echo ikon('capraz'); ?></a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <main id="ust" class="icerik">

        <!-- 1. Giriş bölümü -->
        <section class="kap hero">
            <div class="hero-sol">
                <span class="rozet"><i></i> YENİ SEZON KAYITLARI BAŞLADI • 06:00 – 24:00 AÇIK</span>

                <h1 class="sporcu-yazi">Sınırlarını <br><span>Yeniden Tanımla.</span></h1>

                <p class="hero-metin">
                    Serbest ağırlık alanı, yüksek tempolu grup dersleri, düzenli vücut ölçümü ve
                    antrenörünün senin için hazırladığı programla hedefine en kısa yoldan ulaş.
                </p>

                <div class="hero-butonlar">
                    <a href="#paketler" class="btn btn-ana btn-buyuk">Üyelik Planlarını İncele
                        <?php echo ikon('ok'); ?></a>
                    <a href="#takvim" class="btn btn-cam btn-buyuk cam"><?php echo ikon('alev'); ?> Grup Derslerine Göz
                        At</a>
                </div>

                <div class="istatistikler">
                    <div>
                        <div class="sayi sporcu-yazi"><?php echo $uye_sayisi; ?></div>
                        <div class="sayi-etiket">Kayıtlı Üye</div>
                    </div>
                    <div>
                        <div class="sayi sporcu-yazi vurgu"><?php echo $haftalik_ders; ?></div>
                        <div class="sayi-etiket">Bu Haftaki Grup Dersi</div>
                    </div>
                    <div>
                        <div class="sayi sporcu-yazi"><?php echo $antrenor_sayisi; ?></div>
                        <div class="sayi-etiket">Uzman Antrenör</div>
                    </div>
                </div>
            </div>

            <!-- Canlı salon durumu -->
            <aside class="durum-karti cam">
                <div class="durum-ust">
                    <div>
                        <span class="kucuk-etiket">ANLIK SALON DURUMU</span>
                        <h3 class="sporcu-yazi">Canlı Doluluk</h3>
                    </div>
                    <span class="durum-rozet"><?php echo $doluluk_durumu; ?> • %<?php echo $doluluk; ?></span>
                </div>

                <div class="cubuk-satir">
                    <div class="cubuk-baslik">
                        <span>Şu an salonda</span>
                        <strong><?php echo $iceride; ?> / <?php echo $SALON_KAPASITESI; ?> kişi</strong>
                    </div>
                    <div class="cubuk"><span style="width: <?php echo $doluluk; ?>%"></span></div>
                </div>

                <?php if ($sonraki_ders): ?>
                    <?php
                    $kontenjan = (int) $sonraki_ders['KONTENJAN'];
                    $ders_doluluk = $kontenjan > 0 ? min(100, (int) round($sonraki_ders['DOLU'] / $kontenjan * 100)) : 0;
                    ?>
                    <div class="cubuk-satir">
                        <div class="cubuk-baslik">
                            <span>Sıradaki dersin doluluğu</span>
                            <strong><?php echo (int) $sonraki_ders['DOLU']; ?> / <?php echo $kontenjan; ?></strong>
                        </div>
                        <div class="cubuk"><span style="width: <?php echo $ders_doluluk; ?>%"></span></div>
                    </div>

                    <div class="siradaki">
                        <div class="siradaki-ikon"><?php echo ikon('alev'); ?></div>
                        <div class="siradaki-bilgi">
                            <div class="kucuk"><?php echo e(gunAdi($sonraki_ders['DERS_TARIH'])); ?> •
                                <?php echo e(date('H:i', strtotime($sonraki_ders['DERS_TARIH']))); ?></div>
                            <div class="sporcu-yazi siradaki-ad">
                                <?php echo e(mb_strtoupper($sonraki_ders['DERS_ADI'], 'UTF-8')); ?></div>
                        </div>
                        <a href="<?php echo $oturum ? e($panelUrl) : 'kayit.php'; ?>"
                            class="btn btn-ana btn-kucuk"><?php echo $oturum ? 'Panel' : 'Katıl'; ?></a>
                    </div>
                <?php else: ?>
                    <div class="siradaki">
                        <div class="siradaki-ikon"><?php echo ikon('alev'); ?></div>
                        <div class="siradaki-bilgi">
                            <div class="kucuk">Grup dersleri</div>
                            <div class="siradaki-ad">Yakında yeni dersler eklenecek.</div>
                        </div>
                    </div>
                <?php endif; ?>
            </aside>
        </section>

        <!-- 2. Programlar -->
        <section id="programlar" class="kap bolum">
            <div class="bolum-ust">
                <div>
                    <span class="ust-etiket">UZMANLIK ALANLARIMIZ</span>
                    <h2 class="sporcu-yazi">Hedefine Uygun Disiplini Seç</h2>
                </div>
                <p>Tüm üyeliklerde ücretsiz vücut ölçümü ve antrenörünün hazırladığı kişiye özel başlangıç programı
                    dahildir.</p>
            </div>

            <div class="program-grid">
                <article class="program cam">
                    <div class="program-ikon"><?php echo ikon('halter'); ?></div>
                    <h3 class="sporcu-yazi">KAS &amp; GÜÇ</h3>
                    <p>Olimpik barlar, ağırlık plakaları ve makinelerle planlı kas gelişimi.</p>
                </article>
                <article class="program cam">
                    <div class="program-ikon"><?php echo ikon('simsek'); ?></div>
                    <h3 class="sporcu-yazi">HIIT &amp; KONDİSYON</h3>
                    <p>Yüksek nabızlı interval antrenmanlarla dayanıklılık ve yağ yakımı.</p>
                </article>
                <article class="program cam">
                    <div class="program-ikon"><?php echo ikon('kalkan'); ?></div>
                    <h3 class="sporcu-yazi">BOKS &amp; KICKBOKS</h3>
                    <p>Kum torbası ve teknik derslerle çeviklik, refleks ve kondisyon.</p>
                </article>
                <article class="program cam">
                    <div class="program-ikon"><?php echo ikon('nabiz'); ?></div>
                    <h3 class="sporcu-yazi">ESNEKLİK &amp; PİLATES</h3>
                    <p>Pilates, esneme ve toparlanma seanslarıyla sağlıklı hareket.</p>
                </article>
            </div>
        </section>

        <!-- 3. Ders takvimi (veritabanından) -->
        <section id="takvim" class="kap bolum">
            <div class="takvim cam">
                <div class="bolum-ust takvim-ust">
                    <div>
                        <span class="ust-etiket">DERS TAKVİMİ</span>
                        <h2 class="sporcu-yazi">Yaklaşan Grup Dersleri</h2>
                    </div>
                    <?php if (count($kategoriler) > 1): ?>
                        <div class="filtreler" role="group" aria-label="Kategoriye göre filtrele">
                            <button type="button" class="filtre secili" data-filtre="hepsi"
                                aria-pressed="true">Tümü</button>
                            <?php foreach ($kategoriler as $kategori): ?>
                                <button type="button" class="filtre" data-filtre="<?php echo e($kategori); ?>"
                                    aria-pressed="false"><?php echo e($kategori); ?></button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($dersler): ?>
                    <div class="ders-grid">
                        <?php foreach ($dersler as $ders): ?>
                            <?php $kalan = max(0, (int) $ders['KONTENJAN'] - (int) $ders['DOLU']); ?>
                            <div class="ders" data-kategori="<?php echo e($ders['KATEGORISI']); ?>">
                                <div class="ders-ust">
                                    <span class="ders-saat sporcu-yazi"><?php echo e(gunAdi($ders['DERS_TARIH'])); ?>
                                        <?php echo e(date('H:i', strtotime($ders['DERS_TARIH']))); ?></span>
                                    <span
                                        class="ders-kontenjan"><?php echo $kalan > 0 ? $kalan . ' yer kaldı' : 'Dolu'; ?></span>
                                </div>
                                <h4 class="sporcu-yazi"><?php echo e(mb_strtoupper($ders['DERS_ADI'], 'UTF-8')); ?></h4>
                                <p>
                                    <?php if ($ders['ANTRENOR_ADI']): ?>
                                        Antrenör: <?php echo e($ders['ANTRENOR_ADI'] . ' ' . $ders['ANTRENOR_SOY_AD']); ?>
                                    <?php else: ?>
                                        Antrenör belirlenecek
                                    <?php endif; ?>
                                </p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="bos-mesaj">Şu an planlanmış bir grup dersi yok. Yeni dersler eklendiğinde burada görünecek.
                    </p>
                <?php endif; ?>
            </div>
        </section>

        <!-- 4. Üyelik paketleri -->
        <section id="paketler" class="kap bolum">
            <div class="bolum-ust ortali">
                <span class="ust-etiket">ŞEFFAF FİYATLANDIRMA</span>
                <h2 class="sporcu-yazi">Sana En Uygun Üyeliği Seç</h2>
                <p>Aylık, 3 aylık veya yıllık planını seç; ödemeni kayıttan sonra üye panelinden yap.</p>
            </div>

            <div class="paket-grid">
                <?php foreach ($PAKETLER as $paket): ?>
                    <article class="paket cam<?php echo $paket['populer'] ? ' populer' : ''; ?>">
                        <?php if ($paket['populer']): ?>
                            <span class="paket-rozet">EN ÇOK TERCİH EDİLEN</span>
                        <?php endif; ?>
                        <div>
                            <div class="paket-etiket"><?php echo e($paket['etiket']); ?></div>
                            <h3 class="sporcu-yazi"><?php echo e($paket['ad']); ?></h3>
                            <div class="paket-fiyat"><span class="sporcu-yazi"><?php echo e($paket['fiyat']); ?></span> / <?php echo e($paket['donem']); ?>
                            </div>
                            <ul>
                                <?php foreach ($paket['ozellik'] as $ozellik): ?>
                                    <li><?php echo ikon('tik'); ?>         <?php echo e($ozellik); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <a href="kayit.php?plan=<?php echo (int) $paket['plan_no']; ?>&amp;kaynak=paketler" class="btn <?php echo $paket['populer'] ? 'btn-ana' : 'btn-soluk'; ?> btn-tam">
                            <?php echo $paket['populer'] ? 'Hemen Başla' : 'Planı Seç'; ?>
                        </a>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- 5. Antrenörler (veritabanından) -->
        <section id="antrenorler" class="kap bolum">
            <div class="bolum-ust">
                <div>
                    <span class="ust-etiket">ANTRENÖR KADROSU</span>
                    <h2 class="sporcu-yazi">Performans Koçlarımız</h2>
                </div>
            </div>

            <?php if ($antrenorler): ?>
                <div class="antrenor-grid">
                    <?php foreach ($antrenorler as $a): ?>
                        <div class="antrenor cam">
                            <div class="antrenor-harf sporcu-yazi">
                                <?php echo e(basHarfler($a['ANTRENOR_ADI'], $a['ANTRENOR_SOY_AD'])); ?></div>
                            <div>
                                <h4 class="sporcu-yazi"><?php echo e($a['ANTRENOR_ADI'] . ' ' . $a['ANTRENOR_SOY_AD']); ?></h4>
                                <p class="vurgu"><?php echo e($a['UZMANLIK_ALANI']); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="bos-mesaj">Antrenör kadromuz yakında burada.</p>
            <?php endif; ?>
        </section>

        <!-- Kapanış çağrısı -->
        <section class="kap bolum">
            <div class="kapanis cam">
                <div>
                    <h2 class="sporcu-yazi">Antrenmana <span>bugün</span> başla.</h2>
                    <p>Üye ol, antrenörün programını hazırlasın; derslerini, ölçümlerini ve ödemelerini tek panelden
                        takip et.</p>
                </div>
                <div class="kapanis-butonlar">
                    <?php if ($oturum): ?>
                        <a href="<?php echo e($panelUrl); ?>" class="btn btn-ana btn-buyuk">Panelime Git
                            <?php echo ikon('ok'); ?></a>
                    <?php else: ?>
                        <a href="kayit.php" class="btn btn-ana btn-buyuk">Üye Ol <?php echo ikon('ok'); ?></a>
                        <a href="login.php" class="btn btn-cam btn-buyuk cam">Giriş Yap</a>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    </main>

    <footer class="alt-bilgi">
        <div class="kap alt-bilgi-ic">
            <span>© <?php echo date('Y'); ?> GymTrack Spor Salonu Yönetim Sistemi</span>
            <span><a href="login.php">Giriş</a> · <a href="kayit.php">Kayıt</a></span>
        </div>
    </footer>

    <?php if (count($kategoriler) > 1): ?>
        <script>
            // Ders takviminde kategoriye göre filtreleme
            document.querySelectorAll('.filtre').forEach(function (dugme) {
                dugme.addEventListener('click', function () {
                    var secim = dugme.dataset.filtre;
                    document.querySelectorAll('.filtre').forEach(function (d) {
                        d.classList.toggle('secili', d === dugme);
                        d.setAttribute('aria-pressed', String(d === dugme));
                    });
                    document.querySelectorAll('.ders').forEach(function (ders) {
                        ders.hidden = secim !== 'hepsi' && ders.dataset.kategori !== secim;
                    });
                });
            });
        </script>
    <?php endif; ?>
</body>

</html>