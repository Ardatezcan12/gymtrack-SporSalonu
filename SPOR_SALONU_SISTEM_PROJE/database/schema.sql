-- GymTrack veritabanı şeması
-- Kullanım (phpMyAdmin > İçe Aktar ya da komut satırı):
--   mysql -u KULLANICI -p < database/schema.sql
--
-- Not: Mevcut tabloları silmez (DROP yok). Tablolar zaten varsa atlanır,
-- örnek kayıtlar da INSERT IGNORE ile eklendiği için tekrar çalıştırmak güvenlidir.
-- Tüm örnek veriler sentetiktir; gerçek kişilere ait değildir.

CREATE DATABASE IF NOT EXISTS spor_salonu
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_turkish_ci;

USE spor_salonu;

-- --------------------------------------------------------
-- Üyeler
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS uyeler (
  UYE_ID          INT AUTO_INCREMENT PRIMARY KEY,
  AD              VARCHAR(50)  NOT NULL,
  SOY_AD          VARCHAR(50)  NOT NULL,
  TC_NO           CHAR(11)     NOT NULL,
  E_MAIL          VARCHAR(100) NULL,
  SALON_ID        INT          NOT NULL DEFAULT 1,
  UYELIK_TIPI_ID  INT          NOT NULL DEFAULT 1,
  BOY             DECIMAL(5,2) NOT NULL DEFAULT 0,
  KILO            DECIMAL(5,2) NOT NULL DEFAULT 0,
  -- Aynı TC Kimlik No ile ikinci bir üye kaydı veritabanı düzeyinde de engellenir
  UNIQUE KEY uk_uyeler_tc (TC_NO)
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Antrenörler
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS antrenorler (
  ANTRENOR_ID      INT AUTO_INCREMENT PRIMARY KEY,
  ANTRENOR_ADI     VARCHAR(50)   NOT NULL,
  ANTRENOR_SOY_AD  VARCHAR(50)   NOT NULL,
  UZMANLIK_ALANI   VARCHAR(100)  NOT NULL,
  SALON_ID         INT           NOT NULL DEFAULT 1,
  TELEFON          VARCHAR(15)   NOT NULL DEFAULT '0000000000',
  EGITIM_SEVIYESI  VARCHAR(50)   NOT NULL DEFAULT 'Belirtilmedi',
  SERTIFIKA_NO     VARCHAR(50)   NOT NULL,
  MAAS             DECIMAL(10,2) NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Giriş hesapları (sadece password_hash ile hash'lenmiş şifre tutulur)
-- REF_ID: rol 'uye' ise uyeler.UYE_ID, 'antrenor' ise antrenorler.ANTRENOR_ID
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS kullanicilar (
  KULLANICI_ID   INT AUTO_INCREMENT PRIMARY KEY,
  KULLANICI_ADI  VARCHAR(50)  NOT NULL UNIQUE,
  SIFRE          VARCHAR(255) NOT NULL,
  ROL            ENUM('admin','antrenor','uye') NOT NULL,
  REF_ID         INT          NULL,
  AKTIF          TINYINT(1)   NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Grup dersleri ve katılım
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS grup_dersleri (
  GRUP_DERS_ID   INT AUTO_INCREMENT PRIMARY KEY,
  DERS_ADI       VARCHAR(100)  NOT NULL,
  ANTRENOR_ID    INT           NULL,
  KONTENJAN      INT           NOT NULL DEFAULT 0,
  DERS_TARIH     DATETIME      NOT NULL,
  SALON_ID       INT           NOT NULL DEFAULT 1,
  KATEGORISI     VARCHAR(50)   NOT NULL DEFAULT 'Genel',
  DERS_GUNU      VARCHAR(20)   NOT NULL DEFAULT 'Pazartesi',
  BASLAMA_SAATI  TIME          NOT NULL DEFAULT '09:00:00',
  BITIS_SAATI    TIME          NOT NULL DEFAULT '10:00:00',
  DERS_SURESI    TIME          NOT NULL DEFAULT '01:00:00',
  DERS_UCRETI    DECIMAL(10,2) NOT NULL DEFAULT 0,
  FOREIGN KEY (ANTRENOR_ID) REFERENCES antrenorler(ANTRENOR_ID) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS grup_ders_katilim (
  DERS_KATILIM_ID     INT AUTO_INCREMENT PRIMARY KEY,
  GRUP_DERS_ID        INT          NOT NULL,
  UYE_ID              INT          NOT NULL,
  KATILIM_TARIHI      DATETIME     NOT NULL,
  DERS_ADI            VARCHAR(100) NOT NULL DEFAULT 'Genel',
  ANTRENOR_ID         INT          NULL,
  ANTRENOR_ADI        VARCHAR(50)  NOT NULL DEFAULT 'Belirtilmedi',
  ANTRENOR_SOY_ADI    VARCHAR(50)  NOT NULL DEFAULT 'Belirtilmedi',
  KATILIMCI_SAYISI    INT          NOT NULL DEFAULT 1,
  KATILAMAYAN_SAYISI  INT          NOT NULL DEFAULT 0,
  UNIQUE KEY uq_ders_uye (GRUP_DERS_ID, UYE_ID),
  FOREIGN KEY (GRUP_DERS_ID) REFERENCES grup_dersleri(GRUP_DERS_ID) ON DELETE CASCADE,
  FOREIGN KEY (UYE_ID)       REFERENCES uyeler(UYE_ID)              ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- PT (birebir) dersleri
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS pt_dersleri (
  PT_DERS_ID        INT AUTO_INCREMENT PRIMARY KEY,
  UYE_ID            INT           NOT NULL,
  ANTRENOR_ID       INT           NULL,
  UYE_ADI           VARCHAR(100)  NOT NULL,
  ANTRENOR_ADI      VARCHAR(100)  NOT NULL,
  DERS_TARIH        DATETIME      NOT NULL,
  DERS_UCRETI       DECIMAL(10,2) NOT NULL DEFAULT 0,
  YAKILAN_KALORI    DECIMAL(8,2)  NOT NULL DEFAULT 0,
  DERS_TURU         VARCHAR(50)   NOT NULL DEFAULT 'Genel',
  YAKILAN_KILO      DECIMAL(5,2)  NOT NULL DEFAULT 0,
  BASLAMA_SAAT      TIME          NOT NULL DEFAULT '09:00:00',
  BITIS_SAAT        TIME          NOT NULL DEFAULT '10:00:00',
  DERS_IPTAL_SEBEP  VARCHAR(255)  NOT NULL DEFAULT 'Yok',
  SET_SAYISI        INT           NOT NULL DEFAULT 1,
  DERS_SURESI       TIME          NOT NULL DEFAULT '01:00:00',
  FOREIGN KEY (UYE_ID)      REFERENCES uyeler(UYE_ID)           ON DELETE CASCADE,
  FOREIGN KEY (ANTRENOR_ID) REFERENCES antrenorler(ANTRENOR_ID) ON DELETE SET NULL
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Antrenman programları
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS programlar (
  PROGRAM_ID              INT AUTO_INCREMENT PRIMARY KEY,
  UYE_ID                  INT           NOT NULL,
  ANTRENOR_ID             INT           NULL,
  PROGRAM_ADI             VARCHAR(100)  NOT NULL,
  PROGRAM_TURU            VARCHAR(50)   NOT NULL,
  BASLAMA_TARIHI          DATETIME      NOT NULL,
  BITIS_TARIHI            DATETIME      NOT NULL,
  EGZERSIZ_SAYISI         INT           NOT NULL DEFAULT 0,
  SET_SAYISI              INT           NOT NULL DEFAULT 0,
  TEKRAR_SAYISI           INT           NOT NULL DEFAULT 0,
  DINLENME_SURESI         TIME          NOT NULL DEFAULT '00:01:00',
  HEDEF_KILO              DECIMAL(5,2)  NOT NULL DEFAULT 0,
  HEDEF_KAS_GRUBU         VARCHAR(100)  NOT NULL DEFAULT '',
  HEDEF_YAG_ORANI         DECIMAL(5,2)  NOT NULL DEFAULT 0,
  HEDEF_KOL_CM            DECIMAL(5,2)  NOT NULL DEFAULT 0,
  HEDEF_HEDEF_BOY_CM      DECIMAL(5,2)  NOT NULL DEFAULT 0,
  HEDEF_KAS_KUTLESI       DECIMAL(5,2)  NOT NULL DEFAULT 0,
  BESIN_TAKVIYESI         VARCHAR(255)  NOT NULL DEFAULT '',
  GUNLUK_KALORI_IHTIYACI  INT           NOT NULL DEFAULT 0,
  FOREIGN KEY (UYE_ID)      REFERENCES uyeler(UYE_ID)           ON DELETE CASCADE,
  FOREIGN KEY (ANTRENOR_ID) REFERENCES antrenorler(ANTRENOR_ID) ON DELETE SET NULL
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Vücut ölçümleri
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS vucut_olcumleri (
  OLCUM_ID     INT AUTO_INCREMENT PRIMARY KEY,
  UYE_ID       INT          NOT NULL,
  OLCUM_TARIH  DATE         NOT NULL,
  BOY_CM       DECIMAL(5,2) NOT NULL DEFAULT 0,
  KILO_KG      DECIMAL(5,2) NOT NULL DEFAULT 0,
  YAG_ORANI    DECIMAL(5,2) NOT NULL DEFAULT 0,
  KAS_ORANI    DECIMAL(5,2) NOT NULL DEFAULT 0,
  BEL_CM       DECIMAL(5,2) NOT NULL DEFAULT 0,
  GOGUS_CM     DECIMAL(5,2) NOT NULL DEFAULT 0,
  KOL_CM       DECIMAL(5,2) NOT NULL DEFAULT 0,
  BACAK_CM     DECIMAL(5,2) NOT NULL DEFAULT 0,
  OMUZ_CM      DECIMAL(5,2) NOT NULL DEFAULT 0,
  FOREIGN KEY (UYE_ID) REFERENCES uyeler(UYE_ID) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Salon giriş/çıkış kayıtları
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS giris_kayitlari (
  GIRIS_ID              INT AUTO_INCREMENT PRIMARY KEY,
  UYE_ID                INT          NOT NULL,
  SALON_ID              INT          NOT NULL DEFAULT 1,
  GIRIS_SAAT            DATETIME     NOT NULL,
  CIKIS_SAAT            DATETIME     NULL,
  GIRIS_KOD             INT          NOT NULL,
  FOTO                  VARCHAR(255) NOT NULL DEFAULT '',
  GUNLUK_GIRIS_SAYISI   INT          NOT NULL DEFAULT 1,
  GUNLUK_CIKIS_SAYISI   INT          NOT NULL DEFAULT 0,
  MISAFIR_GIRIS_SAYISI  INT          NOT NULL DEFAULT 0,
  MISAFIR_CIKIS_SAYISI  INT          NOT NULL DEFAULT 0,
  FOREIGN KEY (UYE_ID) REFERENCES uyeler(UYE_ID) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Ödemeler
-- ODEME_TURU_ID için yabancı anahtar yok: uye/odemelerim.php "Ürün" seçeneğinde 0 gönderiyor.
-- CIHAZ_ID / URUN_ID / ANTRENOR_ID / PERSONEL_ID kodda sabit 1 olarak yazılıyor, bu yüzden onlarda da yok.
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS odeme_turleri (
  ODEME_TURU_ID   INT AUTO_INCREMENT PRIMARY KEY,
  ODEME_TURU_ADI  VARCHAR(100) NOT NULL,
  SIRA_NO         INT          NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS odeme_kayitlari (
  ODEME_ID       INT AUTO_INCREMENT PRIMARY KEY,
  UYE_ID         INT           NOT NULL,
  ODEME_TURU_ID  INT           NOT NULL,
  TOPLAM_UCRET   DECIMAL(10,2) NOT NULL,
  ODEME_SEKLI    VARCHAR(30)   NOT NULL,
  ODEME_TARIHI   DATE          NOT NULL,
  MAKBUZ_NO      VARCHAR(50)   NOT NULL,
  KDV            DECIMAL(10,2) NOT NULL DEFAULT 0,
  IBAN           VARCHAR(34)   NOT NULL DEFAULT '-',
  ONAY_KODU      VARCHAR(50)   NOT NULL,
  HARCANAN_PARA  DECIMAL(10,2) NOT NULL DEFAULT 0,
  KALAN_PARA     DECIMAL(10,2) NOT NULL DEFAULT 0,
  ISLEM_NO       VARCHAR(50)   NOT NULL,
  CIHAZ_ID       INT           NULL,
  URUN_ID        INT           NULL,
  ANTRENOR_ID    INT           NULL,
  PERSONEL_ID    INT           NULL,
  ACIKLAMA       VARCHAR(255)  NOT NULL DEFAULT '',
  FOREIGN KEY (UYE_ID) REFERENCES uyeler(UYE_ID) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Cihazlar ve bakım kayıtları
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS cihazlar (
  CIHAZ_ID                  INT AUTO_INCREMENT PRIMARY KEY,
  CIHAZ_ADI                 VARCHAR(100)  NOT NULL,
  KATEGORI                  VARCHAR(50)   NOT NULL,
  SALON_ID                  INT           NOT NULL DEFAULT 1,
  PERSONEL_ID               INT           NULL,
  SERI_NO                   VARCHAR(50)   NOT NULL DEFAULT '000',
  CIHAZ_DURUMU              VARCHAR(30)   NOT NULL DEFAULT 'Çalışıyor',
  CIHAZ_ADETI               INT           NOT NULL DEFAULT 1,
  CIHAZ_STOKU               INT           NOT NULL DEFAULT 1,
  CIHAZ_MARKA               VARCHAR(50)   NOT NULL DEFAULT 'Belirtilmedi',
  CIHAZ_MODEL               VARCHAR(50)   NOT NULL DEFAULT 'Belirtilmedi',
  CIHAZ_FIRMASI             VARCHAR(100)  NOT NULL DEFAULT 'Belirtilmedi',
  ALIM_TARIHI               DATE          NULL,
  GARANTI_BASLANGIC_TARIHI  DATE          NULL,
  GARANTI_BITIS_TARIHI      DATE          NULL,
  CIHAZ_ALIM_FIYATI         DECIMAL(10,2) NOT NULL DEFAULT 0,
  CIHAZ_ARIZA_SEBEBI        VARCHAR(255)  NOT NULL DEFAULT 'Yok',
  CIHAZ_TAMIR_FIYATI        DECIMAL(10,2) NOT NULL DEFAULT 0,
  BOZUK_CIHAZ_ADETI         INT           NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cihaz_bakim (
  CIHAZ_BAKIM_ID          INT AUTO_INCREMENT PRIMARY KEY,
  CIHAZ_ID                INT           NOT NULL,
  ARIZALI_CIHAZ_ADI       VARCHAR(100)  NOT NULL,
  MARKA                   VARCHAR(50)   NOT NULL DEFAULT 'Belirtilmedi',
  MODEL                   VARCHAR(50)   NOT NULL DEFAULT 'Belirtilmedi',
  SERI_NO                 VARCHAR(50)   NOT NULL DEFAULT '000',
  ARIZALI_CIHAZ_ADET      INT           NOT NULL DEFAULT 1,
  ARIZALI_CIHAZ_KATEGORI  VARCHAR(50)   NOT NULL DEFAULT '',
  BOZULMA_TARIHI          DATE          NOT NULL,
  TAMIR_TARIHI            DATE          NULL,
  SERVIS_FIRMA_ADI        VARCHAR(100)  NOT NULL DEFAULT 'Belirtilmedi',
  SERVIS_NO               VARCHAR(50)   NOT NULL DEFAULT '000',
  SERVIS_TURU             VARCHAR(50)   NOT NULL DEFAULT 'Genel',
  BAKIM_TARIHI            DATE          NULL,
  PARCA_DEGISME_DURUMU    VARCHAR(10)   NOT NULL DEFAULT 'Hayır',
  DEGISEN_PARCA           VARCHAR(100)  NOT NULL DEFAULT 'Yok',
  DEGISEN_PARCA_FIYATI    DECIMAL(10,2) NOT NULL DEFAULT 0,
  FOREIGN KEY (CIHAZ_ID) REFERENCES cihazlar(CIHAZ_ID) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Ürünler (salon mağazası)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS urunler (
  URUN_ID              INT AUTO_INCREMENT PRIMARY KEY,
  AD                   VARCHAR(100)  NOT NULL,
  MARKA                VARCHAR(50)   NOT NULL,
  KATEGORISI           VARCHAR(50)   NOT NULL,
  BIRIM_FIYAT          DECIMAL(10,2) NOT NULL DEFAULT 0,
  STOK_ADET            INT           NOT NULL DEFAULT 0,
  URUN_DURUMU          VARCHAR(20)   NOT NULL DEFAULT 'Aktif',
  SON_KULLANIM_TARIHI  DATE          NULL,
  AGIRLIK_KG           DECIMAL(6,2)  NOT NULL DEFAULT 0,
  URETIM_TARIHI        DATE          NULL,
  ALIM_TARIHI          DATE          NULL,
  BARKOD               VARCHAR(20)   NOT NULL DEFAULT '',
  ACIKLAMA             VARCHAR(255)  NOT NULL DEFAULT '',
  FOTO                 VARCHAR(255)  NOT NULL DEFAULT '',
  SIRA_NO              INT           NOT NULL DEFAULT 1,
  URUN_ADET            INT           NOT NULL DEFAULT 0,
  BOYUT                VARCHAR(50)   NOT NULL DEFAULT '0',
  URETIM_YERI          VARCHAR(50)   NOT NULL DEFAULT 'Türkiye',
  URETICI_FIRMA        VARCHAR(100)  NOT NULL DEFAULT 'Belirtilmedi'
) ENGINE=InnoDB;


-- ========================================================
-- SENTETİK ÖRNEK VERİ
-- ========================================================

-- Ödeme türleri (uye/odemelerim.php formu bunları listeler)
INSERT IGNORE INTO odeme_turleri (ODEME_TURU_ID, ODEME_TURU_ADI, SIRA_NO) VALUES
  (1, 'Aylık Üyelik',  1),
  (2, '3 Aylık Üyelik', 2),
  (3, 'Yıllık Üyelik', 3),
  (4, 'PT Paketi',     4);

-- Demo antrenör ve üye
INSERT IGNORE INTO antrenorler (ANTRENOR_ID, ANTRENOR_ADI, ANTRENOR_SOY_AD, UZMANLIK_ALANI, SALON_ID, TELEFON, EGITIM_SEVIYESI, SERTIFIKA_NO, MAAS) VALUES
  (1, 'Demo', 'Antrenör', 'Fonksiyonel Antrenman', 1, '0000000000', 'Lisans', 'SERT-DEMO-001', 0);

INSERT IGNORE INTO uyeler (UYE_ID, AD, SOY_AD, TC_NO, E_MAIL, SALON_ID, UYELIK_TIPI_ID, BOY, KILO) VALUES
  (1, 'Demo', 'Üye', '00000000000', 'demo.uye@example.com', 1, 1, 175.00, 72.00);

-- Demo hesaplar (SIFRE = password_hash(..., PASSWORD_DEFAULT))
INSERT IGNORE INTO kullanicilar (KULLANICI_ID, KULLANICI_ADI, SIFRE, ROL, REF_ID, AKTIF) VALUES
  (1, 'demo_admin',    '$2y$12$GghTNJzjIJ0jMQbXTBPYj.5M8SGX/H719bHI9TXUkkeoh4AJIMAfW', 'admin',    NULL, 1),
  (2, 'demo_antrenor', '$2y$12$2kpeFcwuTp93BYFy9dovseCusE0X/ayld1Ty8bcz41gA86uEO5dzW', 'antrenor', 1,    1),
  (3, 'demo_uye',      '$2y$12$flNsNJQrZJxpf8YPtaqfbOLrTaf2f5w.9nFEY1kDi.eMK7sitKzpm', 'uye',      1,    1);

-- Paneller boş görünmesin diye birkaç örnek kayıt
INSERT IGNORE INTO grup_dersleri (GRUP_DERS_ID, DERS_ADI, ANTRENOR_ID, KONTENJAN, DERS_TARIH) VALUES
  (1, 'Sabah Pilates', 1, 12, '2026-12-15 09:00:00');

INSERT IGNORE INTO grup_ders_katilim (DERS_KATILIM_ID, GRUP_DERS_ID, UYE_ID, KATILIM_TARIHI, ANTRENOR_ID) VALUES
  (1, 1, 1, '2026-12-15 09:00:00', 1);

INSERT IGNORE INTO vucut_olcumleri (OLCUM_ID, UYE_ID, OLCUM_TARIH, BOY_CM, KILO_KG, YAG_ORANI, KAS_ORANI, BEL_CM, GOGUS_CM, KOL_CM, BACAK_CM, OMUZ_CM) VALUES
  (1, 1, '2026-12-01', 175.00, 72.00, 18.50, 40.00, 82.00, 98.00, 32.00, 55.00, 112.00);

INSERT IGNORE INTO odeme_kayitlari (ODEME_ID, UYE_ID, ODEME_TURU_ID, TOPLAM_UCRET, ODEME_SEKLI, ODEME_TARIHI, MAKBUZ_NO, ONAY_KODU, ISLEM_NO, ACIKLAMA) VALUES
  (1, 1, 1, 1490.00, 'Nakit', '2026-12-01', 'MKB-DEMO-0001', 'ONY-DEMO-0001', 'ISL-DEMO-0001', 'Örnek ödeme');

INSERT IGNORE INTO cihazlar (CIHAZ_ID, CIHAZ_ADI, KATEGORI, CIHAZ_DURUMU) VALUES
  (1, 'Koşu Bandı', 'Kardiyo', 'Çalışıyor');

INSERT IGNORE INTO urunler (URUN_ID, AD, MARKA, KATEGORISI, BIRIM_FIYAT, STOK_ADET, URUN_ADET) VALUES
  (1, 'Protein Tozu 1 kg', 'Örnek Marka', 'Takviye', 600.00, 20, 20);
