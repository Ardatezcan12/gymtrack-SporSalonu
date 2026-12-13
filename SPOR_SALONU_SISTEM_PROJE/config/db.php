<?php
// Veritabanı bağlantısı.
// Gizli bilgiler (kullanıcı adı, parola...) bu dosyada değil, proje klasöründeki .env dosyasındadır.
// .env GitHub'a gönderilmez; şablonu .env.example dosyasıdır.

date_default_timezone_set('Europe/Istanbul');

// .env dosyasını satır satır okuyup AD=DEĞER çiftlerini dizi olarak döndürür
function fn_envOku($dosya)
{
    if (!is_file($dosya)) {
        die('.env dosyası bulunamadı. .env.example dosyasını .env adıyla kopyalayıp kendi değerlerinizi yazın.');
    }

    $icerik = file_get_contents($dosya);
    // Not Defteri gibi editörlerin dosya başına eklediği görünmez BOM işaretini kaldır
    $icerik = preg_replace('/^\xEF\xBB\xBF/', '', $icerik);

    $ayarlar = [];
    foreach (preg_split('/\r\n|\r|\n/', $icerik) as $satir) {
        $satir = trim($satir);

        // Boş satırları, # ile başlayan açıklamaları ve = içermeyen satırları atla
        if ($satir === '' || $satir[0] === '#' || strpos($satir, '=') === false) {
            continue;
        }

        [$ad, $deger] = explode('=', $satir, 2);
        $deger = trim($deger);

        // Değer tırnak içindeyse ("..." veya '...') yalnızca dıştaki eş tırnakları kaldır
        if (strlen($deger) >= 2 && ($deger[0] === '"' || $deger[0] === "'") && substr($deger, -1) === $deger[0]) {
            $deger = substr($deger, 1, -1);
        }

        $ayarlar[trim($ad)] = $deger;
    }
    return $ayarlar;
}

$env = fn_envOku(__DIR__ . '/../.env');

define('DB_HOST', $env['DB_HOST'] ?? 'localhost');
define('DB_USER', $env['DB_USER'] ?? '');
define('DB_PASS', $env['DB_PASS'] ?? '');
define('DB_NAME', $env['DB_NAME'] ?? '');
define('DB_CHARSET', $env['DB_CHARSET'] ?? 'utf8mb4');
unset($env); // ayarlar sabitlere aktarıldı, diziye artık gerek yok

// PHP 8.1+ bağlantı hatasında istisna (exception) fırlatır.
// Ayrıntı (kullanıcı adı, dosya yolu) ekranda gösterilmez, yalnızca sunucu hata günlüğüne yazılır.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    mysqli_set_charset($conn, DB_CHARSET);
} catch (mysqli_sql_exception $hata) {
    error_log('GymTrack veritabanı bağlantı hatası: ' . $hata->getMessage());
    http_response_code(500);
    die('Veritabanına bağlanılamadı. MySQL\'in çalıştığını ve .env dosyasındaki bilgilerin doğru olduğunu kontrol edin.');
}
