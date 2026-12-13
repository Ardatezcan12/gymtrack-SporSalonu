<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/bilesenler.php';

$kullanici = oturumAl();
$rol = $kullanici['rol'];
$yapi = fn_panelYapisi($rol);          // role özel menü, alt başlık ve düğmeler
$mevcut_sayfa = basename($_SERVER['PHP_SELF']);
$ref_id = (int) ($kullanici['ref_id'] ?? 0);

// Görünen ad: üye ve antrenörde kayıtlı ad soyad, yöneticide kullanıcı adı
$gorunen_ad = $kullanici['kullanici_adi'];
if ($rol === 'uye') {
    $kisi = fn_tekKayit($conn, "SELECT AD, SOY_AD FROM uyeler WHERE UYE_ID = ?", 'i', [$ref_id]);
    if ($kisi)
        $gorunen_ad = $kisi['AD'] . ' ' . $kisi['SOY_AD'];
} elseif ($rol === 'antrenor') {
    $kisi = fn_tekKayit($conn, "SELECT ANTRENOR_ADI AS AD, ANTRENOR_SOY_AD AS SOY_AD FROM antrenorler WHERE ANTRENOR_ID = ?", 'i', [$ref_id]);
    if ($kisi)
        $gorunen_ad = $kisi['AD'] . ' ' . $kisi['SOY_AD'];
}
$bas_harf = isset($kisi) && $kisi ? fn_basHarf($kisi['AD'], $kisi['SOY_AD']) : mb_strtoupper(mb_substr($gorunen_ad, 0, 2));

// Üye için salon girişi düğmesi: aktif üyelik yoksa (ve şu an salonda değilse) pasif görünür.
// Asıl engel uye/giris.php içinde sunucuda yapılır; bu yalnızca düğmenin görünümüdür.
$giris_pasif = false;
if ($rol === 'uye') {
    $uyelik_bilgi = fn_uyelikDurumu($conn, $ref_id);
    $salonda = fn_tekKayit($conn, "SELECT GIRIS_ID FROM giris_kayitlari WHERE UYE_ID = ? AND CIKIS_SAAT IS NULL LIMIT 1", 'i', [$ref_id]);
    $giris_pasif = !($uyelik_bilgi && $uyelik_bilgi['kalan'] > 0) && !$salonda;
}

// Menüdeki sayaç rozetleri (veritabanından)
function fn_menuSayaci($conn, $anahtar, $ref_id)
{
    switch ($anahtar) {
        case 'uye':
            return ['sayi' => (int) fn_tekKayit($conn, "SELECT COUNT(*) AS s FROM uyeler")['s'], 'tur' => 'normal'];
        case 'bakim':
            return ['sayi' => (int) fn_tekKayit($conn, "SELECT COUNT(*) AS s FROM cihaz_bakim WHERE TAMIR_TARIHI IS NULL")['s'], 'tur' => 'uyari'];
        case 'ogrenci':
            return [
                'sayi' => (int) fn_tekKayit($conn, "
                SELECT COUNT(DISTINCT UYE_ID) AS s FROM (
                    SELECT k.UYE_ID FROM grup_ders_katilim k JOIN grup_dersleri g ON g.GRUP_DERS_ID = k.GRUP_DERS_ID WHERE g.ANTRENOR_ID = ?
                    UNION SELECT UYE_ID FROM pt_dersleri WHERE ANTRENOR_ID = ?
                    UNION SELECT UYE_ID FROM programlar  WHERE ANTRENOR_ID = ?
                ) t", 'iii', [$ref_id, $ref_id, $ref_id])['s'],
                'tur' => 'normal'
            ];
    }
    return null;
}
?>

<aside class="sidebar">
    <div class="sidebar-logo">
        <a href="dashboard.php" class="logo-blok">
            <span class="logo-kutu"><?php echo fn_ikon($yapi['logo_ikon']); ?></span>
            <span>
                <span class="brand">GYM<span>TRACK</span></span>
                <span class="brand-sub"><?php echo e($yapi['alt_baslik']); ?></span>
                <span class="surum-rozet">GymTrack • <?php echo e($yapi['rozet']); ?></span>
            </span>
        </a>
    </div>

    <nav class="sidebar-menu" aria-label="Panel menüsü">
        <?php foreach ($yapi['bolumler'] as $bolum_adi => $ogeler): ?>
            <div class="sidebar-section"><?php echo e($bolum_adi); ?></div>
            <?php foreach ($ogeler as $oge):
                $sayac = isset($oge['sayac']) ? fn_menuSayaci($conn, $oge['sayac'], $ref_id) : null; ?>
                <a href="<?php echo e($oge['url']); ?>" class="<?php echo $mevcut_sayfa === $oge['url'] ? 'active' : ''; ?>">
                    <?php echo fn_ikon($oge['ikon']); ?>
                    <span class="menu-metin"><?php echo e($oge['baslik']); ?></span>
                    <?php if ($sayac && $sayac['tur'] === 'uyari' && $sayac['sayi'] > 0): ?>
                        <span class="menu-sayac uyari"
                            title="Tamir bekleyen bakım kaydı"><?php echo fn_ikon('uyari'); ?><?php echo $sayac['sayi']; ?></span>
                    <?php elseif ($sayac && $sayac['tur'] === 'normal'): ?>
                        <span class="menu-sayac"><?php echo $sayac['sayi']; ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
        <div class="kullanici-kart">
            <span class="kullanici-avatar"><?php echo e($bas_harf); ?><i class="cevrimici"></i></span>
            <span>
                <span class="kullanici-ad"><?php echo e($gorunen_ad); ?></span>
                <span class="kullanici-durum"><i></i><?php echo e(fn_rolAdi($rol)); ?> • Çevrimiçi</span>
            </span>
        </div>
        <a href="../logout.php" class="cikis-dugme"><?php echo fn_ikon('cikis'); ?> Çıkış Yap</a>
    </div>
</aside>

<div class="main-content">
    <header class="topbar">
        <div class="topbar-baslik">
            <h1 class="topbar-title"><?php echo e($sayfa_basligi ?? 'Dashboard'); ?></h1>
            <div class="topbar-alt">Hoş geldin, <?php echo e($gorunen_ad); ?> • <?php echo e(fn_turkceTarih()); ?></div>
        </div>
        <div class="topbar-right">
            <?php if ($yapi['arama']): ?>
                <form method="GET" action="<?php echo e($yapi['arama']['adres']); ?>" class="ust-arama" role="search">
                    <?php echo fn_ikon('arama'); ?>
                    <input type="search" name="ara" placeholder="<?php echo e($yapi['arama']['yer_tutucu']); ?>"
                        aria-label="Ara">
                </form>
            <?php endif; ?>
            <?php foreach ($yapi['eylemler'] as $eylem): ?>
                <?php if ($giris_pasif && $eylem['url'] === 'giris.php'): ?>
                    <span class="btn btn-secondary ust-eylem pasif" aria-disabled="true"
                        title="Salona giriş için önce üyelik ödemesi yapmalısın">
                        <?php echo fn_ikon($eylem['ikon']); ?> <span><?php echo e($eylem['metin']); ?></span>
                    </span>
                    <a href="odemelerim.php" class="btn btn-primary ust-eylem"><?php echo fn_ikon('kart'); ?> <span>Ödeme
                            Yap</span></a>
                    <?php continue; endif; ?>
                <a href="<?php echo e($eylem['url']); ?>"
                    class="btn <?php echo $eylem['ana'] ? 'btn-primary' : 'btn-secondary'; ?> ust-eylem">
                    <?php echo fn_ikon($eylem['ikon']); ?> <span><?php echo e($eylem['metin']); ?></span>
                </a>
            <?php endforeach; ?>
            <div class="user-pill">
                <div class="user-avatar"><?php echo e($bas_harf); ?></div>
                <div class="user-info">
                    <div class="name"><?php echo e($gorunen_ad); ?></div>
                    <div class="role"><i></i><?php echo e(fn_rolAdi($rol)); ?></div>
                </div>
            </div>
        </div>
    </header>

    <div class="page-content">