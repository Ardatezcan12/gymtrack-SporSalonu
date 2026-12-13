<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/bilesenler.php';

rolKontrol('uye');

$sayfa_basligi = 'Ödemelerim';
$kullanici = oturumAl();
$uye_id = (int) $kullanici['ref_id'];
$hatalar = [];
$basari = fn_flashAl();

$ODEME_SEKILLERI = ['Nakit', 'Kredi Kartı', 'Havale'];

// Üyenin kayıtta seçtiği plan (uyeler.UYELIK_TIPI_ID). Ödeme yalnızca bu plan için yapılabilir.
$uye = fn_tekKayit($conn, "SELECT UYELIK_TIPI_ID FROM uyeler WHERE UYE_ID = ?", 'i', [$uye_id]);
$plan_id = (int) ($uye['UYELIK_TIPI_ID'] ?? 0);
$plan = fn_plan($plan_id);

// Üyelik durumu. Aktif üyelik varken (bitiş tarihi gelmeden) yeni ödeme alınmaz.
$durum = fn_uyelikDurumu($conn, $uye_id);
$aktif = $durum && $durum['kalan'] > 0;

// ÖDEME YAP
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['odeme_yap'])) {
    $odeme_sekli = temizle($_POST['odeme_sekli'] ?? '');
    $aciklama = temizle($_POST['aciklama'] ?? '');

    if (!$plan)
        $hatalar[] = 'Hesabında geçerli bir üyelik planı yok; planını belirlemesi için salon yönetimine başvur.';
    if ($aktif)
        $hatalar[] = 'Üyeliğin ' . date('d.m.Y', $durum['bitis']) . ' tarihine kadar zaten ödenmiş (' . $durum['kalan'] . ' gün kaldı). Yeni ödemeyi bu tarihten itibaren yapabilirsin.';
    if (!in_array($odeme_sekli, $ODEME_SEKILLERI, true))
        $hatalar[] = 'Ödeme şekli Nakit, Kredi Kartı veya Havale olmalıdır.';
    if (fn_uzunluk($aciklama) > 255)
        $hatalar[] = 'Açıklama en fazla 255 karakter olabilir.';

    if (empty($hatalar)) {
        // Tür ve tutar formdan değil, üyenin planından alınır (formdaki değer değiştirilse bile etkisizdir)
        fn_sorgu(
            $conn,
            "INSERT INTO odeme_kayitlari (UYE_ID, ODEME_TURU_ID, TOPLAM_UCRET, ODEME_SEKLI, ODEME_TARIHI, MAKBUZ_NO, KDV, IBAN, ONAY_KODU, HARCANAN_PARA, KALAN_PARA, ISLEM_NO, CIHAZ_ID, URUN_ID, ANTRENOR_ID, PERSONEL_ID, ACIKLAMA) VALUES (?, ?, ?, ?, CURDATE(), ?, 0, '-', ?, 0, 0, ?, NULL, NULL, NULL, NULL, ?)",
            'iidsssss',
            [$uye_id, $plan_id, $plan['ucret'], $odeme_sekli, uniqid('MKB-'), uniqid('ONY-'), uniqid('ISL-'), $aciklama]
        );
        $durum = fn_uyelikDurumu($conn, $uye_id);
        fn_basariylaDon(fn_para($plan['ucret']) . ' tutarındaki "' . $plan['ad'] . '" ödemen alındı. Üyeliğin '
            . date('d.m.Y', $durum['bitis']) . ' tarihine kadar geçerli.');
    }
}

// Ödeme yapılabiliyorsa üyelik bugün başlar; bitiş tarihi plan süresi kadar sonradır
$yeni_bitis = $plan ? strtotime('+' . $plan['gun'] . ' days', strtotime('today')) : null;

$odemeler = fn_sorgu($conn, "
    SELECT o.*, ot.ODEME_TURU_ADI
    FROM odeme_kayitlari o
    LEFT JOIN odeme_turleri ot ON o.ODEME_TURU_ID = ot.ODEME_TURU_ID
    WHERE o.UYE_ID = ?
    ORDER BY o.ODEME_ID DESC
", 'i', [$uye_id]);

$eski = $_POST;

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<?php fn_mesajGoster($basari, $hatalar); ?>

<div class="card">
    <div class="card-title">💳 Üyelik Ödemesi</div>

    <?php if (!$plan): ?>
        <p class="bos-kutu">Hesabında geçerli bir üyelik planı yok. Planını belirlemesi için salon yönetimine başvur.</p>
    <?php else: ?>
        <div class="odeme-ozet">
            <div>
                <span class="kpi-etiket">Seçtiğin plan</span>
                <strong><?php echo e($plan['ad']); ?></strong>
                <small><?php echo e($plan['aciklama']); ?></small>
            </div>
            <div>
                <span class="kpi-etiket">Ödenecek tutar</span>
                <strong class="vurgu-yazi"><?php echo fn_para($plan['ucret']); ?></strong>
                <small><?php echo $plan['gun']; ?> günlük üyelik</small>
            </div>
            <div>
                <span class="kpi-etiket">Üyelik durumu</span>
                <?php if ($aktif): ?>
                    <strong><?php echo $durum['kalan']; ?> gün kaldı</strong>
                    <small><?php echo date('d.m.Y', $durum['bitis']); ?> tarihine kadar ödendi</small>
                <?php else: ?>
                    <strong><?php echo $durum ? 'Süresi doldu' : 'Ödeme bekleniyor'; ?></strong>
                    <small>Ödemeyle üyeliğin bugün başlar</small>
                <?php endif; ?>
            </div>
            <div>
                <?php if ($aktif): ?>
                    <span class="kpi-etiket">Sonraki ödeme</span>
                    <strong><?php echo date('d.m.Y', $durum['bitis']); ?></strong>
                    <small>Bu tarihten itibaren ödeme yapabilirsin</small>
                <?php else: ?>
                    <span class="kpi-etiket">Ödeme sonrası bitiş</span>
                    <strong><?php echo date('d.m.Y', $yeni_bitis); ?></strong>
                    <small>Plan değişikliği için salon yönetimine başvur</small>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($aktif): ?>
            <div class="alert alert-warning">⏳ Bu dönemin ödemesi yapıldı. Üyeliğin
                <strong><?php echo date('d.m.Y', $durum['bitis']); ?></strong> tarihine kadar geçerli; bir sonraki
                <?php echo e($plan['ad']); ?> ödemesini bu tarihten itibaren yapabilirsin.</div>
        <?php else: ?>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label for="odeme_sekli">Ödeme Şekli</label>
                        <select id="odeme_sekli" name="odeme_sekli" class="form-control" required>
                            <?php foreach ($ODEME_SEKILLERI as $s): ?>
                                <option value="<?php echo e($s); ?>" <?php echo ($eski['odeme_sekli'] ?? '') === $s ? 'selected' : ''; ?>><?php echo e($s); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="aciklama">Açıklama (isteğe bağlı)</label>
                        <input type="text" id="aciklama" name="aciklama" class="form-control" maxlength="255"
                            placeholder="Örn: Aralık dönemi" value="<?php echo e($eski['aciklama'] ?? ''); ?>">
                    </div>
                </div>
                <button type="submit" name="odeme_yap" class="btn btn-primary"><?php echo e(fn_para($plan['ucret'])); ?>
                    Öde</button>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-title">📋 Ödeme Geçmişim</div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Ödeme Türü</th>
                    <th>Tutar</th>
                    <th>Tarih</th>
                    <th>Ödeme Şekli</th>
                    <th>Açıklama</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($odemeler) === 0)
                    fn_bosSatir(6, 'Henüz ödeme kaydınız yok.'); ?>
                <?php while ($o = mysqli_fetch_assoc($odemeler)): ?>
                    <tr>
                        <td><?php echo (int) $o['ODEME_ID']; ?></td>
                        <td><?php echo e($o['ODEME_TURU_ADI'] ?? '-'); ?></td>
                        <td><?php echo number_format($o['TOPLAM_UCRET'], 2, ',', '.'); ?> ₺</td>
                        <td><?php echo fn_formatTarih($o['ODEME_TARIHI']); ?></td>
                        <td><?php echo e($o['ODEME_SEKLI']); ?></td>
                        <td><?php echo $o['ACIKLAMA'] !== '' ? e($o['ACIKLAMA']) : '-'; ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>