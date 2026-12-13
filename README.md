# GymTrack — Spor Salonu Yönetim Sistemi

PHP ve MySQL ile yazılmış spor salonu yönetim uygulaması (İnternet Programcılığı II proje ödevi).
Yönetici, antrenör ve üye olmak üzere üç rol vardır; her rol yalnızca kendi paneline girebilir.

## Çalışan özellikler

- **CRUD:** Üye, antrenör, grup dersi, cihaz ve ürünlerde ekleme, listeleme, güncelleme ve silme.
- **Kalıcı veri:** MySQL (`spor_salonu`). Kullanıcıdan veri alan sorgular prepared statement ile çalışır.
- **Giriş:** Parolalar `password_hash` ile saklanır, `password_verify` ile doğrulanır. Oturum PHP session ile tutulur. Her korunan sayfa ve veri değiştiren işlem sunucuda `rolKontrol()` ile denetlenir.
- **Doğrulama ve mesajlar:** PHP tarafında alan kontrolleri (ör. fiyat negatif olamaz, TC 11 rakam ve benzersiz olmalı). Başarı, hata, "Henüz kayıt eklenmedi" ve "Uygun kayıt bulunamadı" mesajları.
- **Üyelik ve ödeme:** Üye kayıtta plan seçer (Aylık / 3 Aylık / Yıllık), yalnızca kendi planını öder; dönem bitmeden ikinci ödeme ve ödeme yapılmadan salon girişi yapılamaz.

## Kurulum (XAMPP)

1. Depoyu indirin: `git clone https://github.com/Ardatezcan12/gymtrack-SporSalonu.git` (ya da GitHub'da **Code → Download ZIP**). İndirilen klasörün içindeki `SPOR_SALONU_SISTEM_PROJE` klasörü sonraki adımlarda kullanılır.
2. XAMPP Control Panel'den **Apache** ve **MySQL**'i başlatın.
3. `SPOR_SALONU_SISTEM_PROJE` klasörünü `C:\xampp\htdocs\gymtrack` olarak kopyalayın. Klasör adı tam olarak `gymtrack` olmalıdır.
4. phpMyAdmin → **İçe Aktar** ile `database/schema.sql` dosyasını içe aktarın (veritabanını, tabloları ve demo hesapları oluşturur). İsteğe bağlı: soldan `spor_salonu` veritabanını seçip `database/demo_veri.sql` dosyasını da içe aktarın (grafikler için örnek veri).
5. `.env.example` dosyasını aynı klasöre `.env` adıyla kopyalayıp MySQL bilgilerinizi yazın (XAMPP: `DB_USER=root`, `DB_PASS` boş). `.env` `.gitignore` içindedir, depoya eklenmez.
6. Tarayıcıda açın: **http://localhost/gymtrack/** (Apache 8080 portundaysa `http://localhost:8080/gymtrack/`).

## Demo hesaplar

| Rol | Kullanıcı adı | Parola |
|---|---|---|
| Yönetici | `demo_admin` | `Demo.Admin2026` |
| Antrenör | `demo_antrenor` | `Demo.Antrenor2026` |
| Üye | `demo_uye` | `Demo.Uye2026` |

Demo verideki tüm kişi bilgileri sentetiktir.

## localStorage tercihi

Sağ alttaki **"Arka Plan"** düğmesiyle seçilen renk ve animasyon `gymtrack_arkaplan` anahtarıyla saklanır; sayfa yeniden açıldığında `assets/js/arka-plan.js` okuyup uygular. Parola ve oturum bilgisi localStorage'da tutulmaz.

## Bilinen eksikler

- Formlarda CSRF koruması ve girişte hatalı deneme sınırı yoktur.
- Ödeme ekranı gerçek ödeme almaz, yalnızca kayıt oluşturur.
- Üye planını kendisi değiştiremez (yönetici değiştirir).
- PT derslerinde güncelleme yoktur; giriş ve ödeme kayıtları yalnızca eklenip listelenir.

## Geliştirici

**Arda Tezcan** · [GitHub](https://github.com/Ardatezcan12)
