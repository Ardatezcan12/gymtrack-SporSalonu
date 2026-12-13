<?php

// Tarih formatlama
function fn_formatTarih($tarih, $format = 'd.m.Y')
{
    if (!$tarih)
        return '-';
    return date($format, strtotime($tarih));
}

// Rol adı çevirme
function fn_rolAdi($rol)
{
    $roller = [
        'admin' => 'Yönetici',
        'antrenor' => 'Antrenör',
        'uye' => 'Üye'
    ];
    return $roller[$rol] ?? 'Bilinmiyor';
}

/**
 * Şifre kuralı: en az 8 karakter, en az bir harf ve en az bir rakam.
 * Kurala uyuyorsa null, uymuyorsa hangi kuralın bozulduğunu söyleyen mesaj döner.
 * $alanAdi mesajın başında görünür ("Şifre", "Yeni şifre").
 */
function fn_sifreKuraliHatasi($sifre, $alanAdi = 'Şifre')
{
    if (mb_strlen($sifre, 'UTF-8') < 8)
        return $alanAdi . ' en az 8 karakter olmalıdır.';
    if (!preg_match('/\p{L}/u', $sifre))
        return $alanAdi . ' en az bir harf içermelidir.';
    if (!preg_match('/[0-9]/', $sifre))
        return $alanAdi . ' en az bir rakam içermelidir.';
    return null;
}

// Şifre hashleme
function fn_sifrele($sifre)
{
    return password_hash($sifre, PASSWORD_DEFAULT);
}

// Şifre doğrulama
function fn_sifreDogrula($sifre, $hash)
{
    return password_verify($sifre, $hash);
}

// Formdan gelen metni temizler: baştaki/sondaki boşluk ve HTML etiketleri atılır.
// Veritabanına ham metin yazılır; ekrana basarken e() ile kaçışlanır.
function temizle($veri)
{
    return trim(strip_tags((string) $veri));
}

// Ekrana yazarken XSS'e karşı kaçışlama
function e($deger)
{
    return htmlspecialchars((string) $deger, ENT_QUOTES, 'UTF-8');
}

/* ---------------------------------------------------------------
   VERİTABANI YARDIMCILARI
   Tüm sorgular hazır ifade (prepared statement) ile çalışır;
   kullanıcı verisi SQL metnine hiçbir zaman doğrudan eklenmez.
---------------------------------------------------------------- */

// SELECT için sonuç kümesini, diğer sorgular için etkilenen satır sayısını döndürür
function fn_sorgu($conn, $sql, $tipler = '', $degerler = [])
{
    $stmt = mysqli_prepare($conn, $sql);
    if ($tipler !== '') {
        mysqli_stmt_bind_param($stmt, $tipler, ...$degerler);
    }
    mysqli_stmt_execute($stmt);
    $sonuc = mysqli_stmt_get_result($stmt);
    return $sonuc !== false ? $sonuc : mysqli_stmt_affected_rows($stmt);
}

// Veritabanının benzersizlik kuralına (UNIQUE) takılan kayıt için alana özel mesaj döndürür.
// PHP tarafındaki kontrol aynı anda gelen iki isteği kaçırsa bile veritabanı ikinci kaydı reddeder.
// Hata benzersizlikle ilgili değilse null döner.
function fn_tekrarKayitHatasi(mysqli_sql_exception $hata)
{
    if ($hata->getCode() !== 1062) { // 1062 = MySQL "Duplicate entry" (tekrarlanan kayıt) hatası
        return null;
    }
    if (strpos($hata->getMessage(), 'uk_uyeler_tc') !== false) {
        return 'Bu TC Kimlik No ile kayıtlı bir üye zaten var.';
    }
    if (strpos($hata->getMessage(), 'KULLANICI_ADI') !== false) {
        return 'Bu kullanıcı adı zaten kullanılıyor, başka bir kullanıcı adı seçin.';
    }
    return 'Bu bilgilerle kayıtlı bir kayıt zaten var.';
}

// Tek satır döndürür; kayıt yoksa null
function fn_tekKayit($conn, $sql, $tipler = '', $degerler = [])
{
    $satir = mysqli_fetch_assoc(fn_sorgu($conn, $sql, $tipler, $degerler));
    return $satir ?: null;
}

/* ---------------------------------------------------------------
   DOĞRULAMA YARDIMCILARI (PHP tarafı; HTML kontrollerine ek olarak)
---------------------------------------------------------------- */

// Sayı mı? Virgüllü yazımı da kabul eder (12,5)
function fn_sayiMi($deger)
{
    return is_numeric(str_replace(',', '.', trim((string) $deger)));
}

function fn_sayi($deger)
{
    return (float) str_replace(',', '.', trim((string) $deger));
}

// Pozitif tam sayı mı? (kimlik, kontenjan, adet gibi alanlar)
function fn_pozitifTamSayiMi($deger)
{
    return filter_var($deger, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false;
}

// Tarih verilen biçimde ve gerçekten var olan bir gün mü? (31.02 gibi tarihleri reddeder)
function fn_tarihMi($deger, $bicim = 'Y-m-d')
{
    $tarih = DateTime::createFromFormat('!' . $bicim, (string) $deger);
    return $tarih !== false && $tarih->format($bicim) === $deger;
}

// <input type="datetime-local"> değeri (2026-12-15T09:30) → MySQL biçimi
function fn_tarihSaatMi($deger)
{
    return fn_tarihMi($deger, 'Y-m-d\TH:i');
}

function fn_mysqlTarihSaat($deger)
{
    return str_replace('T', ' ', $deger) . ':00';
}

function fn_uzunluk($metin)
{
    return mb_strlen($metin, 'UTF-8');
}

/* ---------------------------------------------------------------
   MESAJLAR
---------------------------------------------------------------- */

// Başarılı işlemden sonra mesajı oturuma yazıp aynı sayfaya döner.
// (Sayfa yenilendiğinde form ikinci kez gönderilmez.)
function fn_basariylaDon($mesaj, $ekParametre = '')
{
    $_SESSION['flash_basari'] = $mesaj;
    header('Location: ' . basename($_SERVER['PHP_SELF']) . $ekParametre);
    exit();
}

// Önceki istekten kalan başarı mesajını bir kez okur
function fn_flashAl()
{
    $mesaj = $_SESSION['flash_basari'] ?? '';
    unset($_SESSION['flash_basari']);
    return $mesaj;
}

// Başarı mesajı ve hata listesini gösterir
function fn_mesajGoster($basari, $hatalar)
{
    if ($basari !== '') {
        echo '<div class="alert alert-success">✓ ' . e($basari) . '</div>';
    }
    if (!empty($hatalar)) {
        echo '<div class="alert alert-danger"><div><strong>Lütfen şunları düzeltin:</strong><ul class="hata-listesi">';
        foreach ($hatalar as $hata) {
            echo '<li>' . e($hata) . '</li>';
        }
        echo '</ul></div></div>';
    }
}

// Liste boşken tabloda gösterilen satır
function fn_bosSatir($sutunSayisi, $mesaj = 'Henüz kayıt eklenmedi.')
{
    echo '<tr><td colspan="' . (int) $sutunSayisi . '" class="bos-liste">' . e($mesaj) . '</td></tr>';
}

// Rolün panel adresi (giriş animasyonu için yönlendirmeden önce de lazım)
function fn_rolPanelUrl($rol)
{
    $adresler = [
        'admin' => 'admin/dashboard.php',
        'antrenor' => 'antrenor/dashboard.php',
        'uye' => 'uye/dashboard.php',
    ];
    return $adresler[$rol] ?? 'login.php';
}

// Rol bazlı panel yönlendirme
function fn_rolYonlendir($rol)
{
    header('Location: ' . fn_rolPanelUrl($rol));
    exit();
}

// Salonda aynı anda bulunabilecek en fazla kişi (doluluk yüzdeleri buna göre hesaplanır)
const SALON_KAPASITESI = 140;

/**
 * Üyelik planları. Anahtar hem uyeler.UYELIK_TIPI_ID hem de odeme_turleri.ODEME_TURU_ID değeridir
 * (1 Aylık, 2 Üç Aylık, 3 Yıllık). Üye kayıt olurken plan seçer; ödeme tutarı buradan alınır,
 * formdan gelen tutara güvenilmez.
 */
const UYELIK_PLANLARI = [
    1 => ['ad' => 'Aylık Üyelik', 'gun' => 30, 'ucret' => 1490, 'aciklama' => '1 ay sınırsız salon kullanımı'],
    2 => ['ad' => '3 Aylık Üyelik', 'gun' => 90, 'ucret' => 3990, 'aciklama' => '3 ay • aylık 1.330 ₺'],
    3 => ['ad' => 'Yıllık Üyelik', 'gun' => 365, 'ucret' => 14990, 'aciklama' => '12 ay • aylık yaklaşık 1.249 ₺'],
];

// Plan numarasına göre plan bilgisi; tanımsız numara için null
function fn_plan($plan_id)
{
    return UYELIK_PLANLARI[(int) $plan_id] ?? null;
}

/* ---------------------------------------------------------------
   ÖNCEKİ AŞAMAYA DÖNÜŞ
   Akış: Anasayfa (paketler) → Kayıt → Giriş
   Linkler ?kaynak=... ile nereden gelindiğini bildirir. Değer yalnızca bu
   listeden seçilir; listede olmayan bir değer gelirse anasayfaya dönülür.
---------------------------------------------------------------- */
const GERI_HEDEFLERI = [
    'paketler' => ['url' => 'index.php#paketler', 'metin' => 'Paketlere Dön'],
    'kayit'    => ['url' => 'kayit.php',          'metin' => 'Kayıt Sayfasına Dön'],
    'giris'    => ['url' => 'login.php',          'metin' => 'Giriş Sayfasına Dön'],
];

// $buSayfa: sayfanın kendi adı ('kayit' / 'giris'); sayfa kendine geri dönmesin diye
function fn_geriHedefi($kaynak, $buSayfa)
{
    if (is_string($kaynak) && $kaynak !== $buSayfa && isset(GERI_HEDEFLERI[$kaynak])) {
        return GERI_HEDEFLERI[$kaynak];
    }
    return ['url' => 'index.php', 'metin' => 'Anasayfaya Dön'];
}

/**
 * Rol bazlı panel yapısı: her rolün kendi menüsü, alt başlığı ve üst çubuk düğmeleri vardır.
 * Menüdeki 'sayac' anahtarı, includes/sidebar.php içinde veritabanından sayılan bir rozettir.
 */
function fn_panelYapisi($rol)
{
    $yapilar = [
        'admin' => [
            'logo_ikon' => 'nabiz',
            'alt_baslik' => 'Pro Yönetim Sistemi',
            'rozet' => 'Yönetici',
            'arama' => ['adres' => 'uyeler.php', 'yer_tutucu' => 'Üye adı veya kullanıcı adı ara...'],
            'eylemler' => [
                ['url' => 'uyeler.php#ekle', 'ikon' => 'arti', 'metin' => 'Hızlı Üye Ekle', 'ana' => true],
                ['url' => 'raporlar.php', 'ikon' => 'nabiz', 'metin' => 'Raporlar', 'ana' => false],
            ],
            'bolumler' => [
                'Ana Panel' => [
                    ['url' => 'dashboard.php', 'ikon' => 'ev', 'baslik' => 'Dashboard'],
                    ['url' => 'uyeler.php', 'ikon' => 'kullanicilar', 'baslik' => 'Üyeler', 'sayac' => 'uye'],
                    ['url' => 'antrenorler.php', 'ikon' => 'antrenor', 'baslik' => 'Antrenörler'],
                    ['url' => 'dersler.php', 'ikon' => 'takvim', 'baslik' => 'Dersler & Seanslar'],
                ],
                'Finans & Satış' => [
                    ['url' => 'odemeler.php', 'ikon' => 'kart', 'baslik' => 'Ödemeler'],
                    ['url' => 'urunler.php', 'ikon' => 'sepet', 'baslik' => 'Ürünler & Mağaza'],
                    ['url' => 'pt_dersleri.php', 'ikon' => 'halter', 'baslik' => 'PT Hizmetleri'],
                ],
                'İşletmecilik' => [
                    ['url' => 'cihazlar.php', 'ikon' => 'cihaz', 'baslik' => 'Cihazlar & Ekipman'],
                    ['url' => 'cihaz_bakim.php', 'ikon' => 'anahtar', 'baslik' => 'Cihaz Bakım', 'sayac' => 'bakim'],
                    ['url' => 'giris_kayitlari.php', 'ikon' => 'pano', 'baslik' => 'Giriş Kayıtları'],
                    ['url' => 'raporlar.php', 'ikon' => 'grafik', 'baslik' => 'Raporlar & Analiz'],
                ],
            ],
        ],
        'antrenor' => [
            'logo_ikon' => 'nabiz',
            'alt_baslik' => 'Pro Antrenör Sistemi',
            'rozet' => 'Antrenör',
            'arama' => null,
            'eylemler' => [
                ['url' => 'program.php', 'ikon' => 'arti', 'metin' => 'Program Oluştur', 'ana' => true],
                ['url' => 'olcum.php', 'ikon' => 'cetvel', 'metin' => 'Ölçüm Gir', 'ana' => false],
            ],
            'bolumler' => [
                'Antrenör Paneli' => [
                    ['url' => 'dashboard.php', 'ikon' => 'ev', 'baslik' => 'Dashboard'],
                    ['url' => 'uyelerim.php', 'ikon' => 'kullanicilar', 'baslik' => 'Öğrencilerim', 'sayac' => 'ogrenci'],
                    ['url' => 'program.php', 'ikon' => 'pano', 'baslik' => 'Program Oluşturucu'],
                    ['url' => 'derslerim.php', 'ikon' => 'takvim', 'baslik' => 'Grup Derslerim'],
                ],
                'Takip & Performans' => [
                    ['url' => 'olcum.php', 'ikon' => 'cetvel', 'baslik' => 'Vücut Ölçümleri'],
                    ['url' => 'pt_dersi.php', 'ikon' => 'halter', 'baslik' => 'PT Seansları'],
                    ['url' => 'katilim.php', 'ikon' => 'onay_liste', 'baslik' => 'Ders Yoklaması'],
                ],
                'Hesabım' => [
                    ['url' => 'profilim.php', 'ikon' => 'kisi', 'baslik' => 'Profil & Ayarlar'],
                ],
            ],
        ],
        'uye' => [
            'logo_ikon' => 'halter',
            'alt_baslik' => 'Pro Üye Sistemi',
            'rozet' => 'Üye',
            'arama' => null,
            'eylemler' => [
                ['url' => 'giris.php', 'ikon' => 'kapi', 'metin' => 'Salon Giriş / Çıkış', 'ana' => true],
            ],
            'bolumler' => [
                'Üye Paneli' => [
                    ['url' => 'dashboard.php', 'ikon' => 'ev', 'baslik' => 'Dashboard'],
                    ['url' => 'programim.php', 'ikon' => 'halter', 'baslik' => 'Antrenman Programım'],
                    ['url' => 'derslerim.php', 'ikon' => 'takvim', 'baslik' => 'Grup Derslerim'],
                    ['url' => 'olcumlerim.php', 'ikon' => 'cetvel', 'baslik' => 'Ölçümlerim'],
                ],
                'Hizmetler & Ödeme' => [
                    ['url' => 'pt_derslerim.php', 'ikon' => 'kullanicilar', 'baslik' => 'PT Seanslarım'],
                    ['url' => 'odemelerim.php', 'ikon' => 'kart', 'baslik' => 'Ödemelerim'],
                ],
                'Hesabım' => [
                    ['url' => 'giris.php', 'ikon' => 'gecmis', 'baslik' => 'Giriş Geçmişi'],
                    ['url' => 'profilim.php', 'ikon' => 'kisi', 'baslik' => 'Profil & Ayarlar'],
                ],
            ],
        ],
    ];
    return $yapilar[$rol] ?? ['logo_ikon' => 'nabiz', 'alt_baslik' => '', 'rozet' => '', 'arama' => null, 'eylemler' => [], 'bolumler' => []];
}
