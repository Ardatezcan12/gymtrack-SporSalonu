<?php

// Session başlat
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Korunan sayfaların hepsi bir alt klasörde (admin/, antrenor/, uye/) durur;
// giriş sayfası bu yüzden her zaman bir üst klasördedir.
const GIRIS_SAYFASI = '../login.php';

// Giriş yapılmış mı kontrolü
function girisKontrol()
{
    if (!isset($_SESSION['kullanici'])) {
        header('Location: ' . GIRIS_SAYFASI);
        exit();
    }
}

// Rol kontrolü: sayfayı açmadan ve veri değiştirmeden önce sunucuda çalışır
function rolKontrol($gerekliRol)
{
    global $conn;
    girisKontrol();

    // Hesap hâlâ var ve aktif mi? (Oturum açıkken yönetici hesabı silmiş veya
    // pasifleştirmiş olabilir.) Değilse oturum kapatılır, giriş sayfasına dönülür.
    $hesap = fn_tekKayit($conn, "SELECT ROL, AKTIF FROM kullanicilar WHERE KULLANICI_ID = ?", 'i', [(int) $_SESSION['kullanici']['id']]);
    if (!$hesap || (int) $hesap['AKTIF'] !== 1 || $hesap['ROL'] !== $_SESSION['kullanici']['rol']) {
        $_SESSION = [];
        session_destroy();
        header('Location: ' . GIRIS_SAYFASI);
        exit();
    }

    $rol = $_SESSION['kullanici']['rol'];

    // Dizi de olabilir tek string de
    $izinliRoller = is_array($gerekliRol) ? $gerekliRol : [$gerekliRol];

    if (!in_array($rol, $izinliRoller, true)) {
        // Yetkisi olmayan kullanıcı kendi paneline gönderilir
        header('Location: ../' . fn_rolPanelUrl($rol));
        exit();
    }
}

// Oturumu al
function oturumAl()
{
    return $_SESSION['kullanici'] ?? null;
}
