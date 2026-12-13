-- ========================================================
-- GymTrack: SENTETİK DEMO ETKİNLİK VERİSİ
-- Dashboard grafikleri ve listeleri dolu görünsün diye eklenir.
-- Tüm kişiler ve bilgiler uydurmadır (gerçek kişi, TC veya iletişim bilgisi yoktur).
--
-- Kullanım: schema.sql içe aktarıldıktan SONRA phpMyAdmin > spor_salonu > İçe Aktar
--           veya:  mysql -u root spor_salonu < database/demo_veri.sql
--
-- Tekrar çalıştırılabilir: Tarihler çalıştırıldığı güne göre hesaplanır (CURDATE / NOW).
-- Sunumdan önce yeniden çalıştırırsanız "son 7 gün" grafikleri güncellenir.
-- Önce yalnızca bu dosyanın eklediği kayıtları siler; elle eklenen kayıtlara dokunmaz:
--   * Demo üyeler (UYE_ID 2–9) ve demo antrenörler (ANTRENOR_ID 2–4) sabittir, silinmez.
--   * Etkinlik kayıtları işaretle tanınır: giris_kayitlari.FOTO = 'demo',
--     odeme_kayitlari.ISLEM_NO 'ISL-DEMO-' ile başlar, pt_dersleri.DERS_IPTAL_SEBEP = 'demo-veri',
--     grup_dersleri.DERS_GUNU = 'demo', programlar.HEDEF_HEDEF_BOY_CM = 1, vucut_olcumleri.OMUZ_CM = 111.11
--     (bu sütunlar arayüzde gösterilmez).
-- ========================================================

SET NAMES utf8mb4;

-- ---------- Kişiler (sabit, bir kez eklenir) ----------
INSERT IGNORE INTO antrenorler (ANTRENOR_ID, ANTRENOR_ADI, ANTRENOR_SOY_AD, UZMANLIK_ALANI, SALON_ID, TELEFON, EGITIM_SEVIYESI, SERTIFIKA_NO, MAAS) VALUES
  (2, 'Selin', 'Aydın', 'Pilates', 1, '0000000002', 'Lisans', 'SERT-DEMO-002', 0),
  (3, 'Murat', 'Tan',   'Spinning', 1, '0000000003', 'Önlisans', 'SERT-DEMO-003', 0),
  (4, 'Deniz', 'Kara',  'CrossFit', 1, '0000000004', 'Lisans', 'SERT-DEMO-004', 0);

INSERT IGNORE INTO uyeler (UYE_ID, AD, SOY_AD, TC_NO, E_MAIL, SALON_ID, UYELIK_TIPI_ID, BOY, KILO) VALUES
  (2, 'Ahmet', 'Yıldız',  '10000000002', 'ahmet.demo@example.com', 1, 1, 180, 84),
  (3, 'Büşra', 'Demirel', '10000000003', 'busra.demo@example.com', 1, 1, 165, 61),
  (4, 'Caner', 'Koç',     '10000000004', 'caner.demo@example.com', 1, 1, 178, 79),
  (5, 'Elif',  'Şen',     '10000000005', 'elif.demo@example.com',  1, 1, 168, 58),
  (6, 'Mert',  'Çakır',   '10000000006', 'mert.demo@example.com',  1, 1, 185, 92),
  (7, 'Zeynep','Arslan',  '10000000007', 'zeynep.demo@example.com',1, 1, 170, 64),
  (8, 'Emre',  'Polat',   '10000000008', 'emre.demo@example.com',  1, 1, 176, 75),
  (9, 'Ayşe',  'Kurt',    '10000000009', 'ayse.demo@example.com',  1, 1, 162, 55);

-- ---------- Önceki demo etkinliklerini temizle ----------
DELETE FROM giris_kayitlari WHERE FOTO = 'demo';
DELETE FROM odeme_kayitlari WHERE ISLEM_NO LIKE 'ISL-DEMO-%';
DELETE FROM pt_dersleri     WHERE DERS_IPTAL_SEBEP = 'demo-veri';
DELETE FROM grup_dersleri   WHERE DERS_GUNU = 'demo';            -- katılımları da silinir (CASCADE)
DELETE FROM programlar      WHERE HEDEF_HEDEF_BOY_CM = 1;
DELETE FROM vucut_olcumleri WHERE OMUZ_CM = 111.11;

-- ---------- Ödemeler (üyelik durumu bunlardan hesaplanır) ----------
-- Tür: 1 Aylık, 2 Üç Aylık, 3 Yıllık, 4 PT Paketi
INSERT INTO odeme_kayitlari (UYE_ID, ODEME_TURU_ID, TOPLAM_UCRET, ODEME_SEKLI, ODEME_TARIHI, MAKBUZ_NO, ONAY_KODU, ISLEM_NO, ACIKLAMA) VALUES
  (1, 3, 14990, 'Kredi Kartı', CURDATE() - INTERVAL 117 DAY, 'MKB-DEMO-0101', 'ONY-DEMO', 'ISL-DEMO-0101', 'Demo: yıllık üyelik'),
  (1, 4, 3600, 'Kredi Kartı', CURDATE() - INTERVAL 20 DAY,  'MKB-DEMO-0102', 'ONY-DEMO', 'ISL-DEMO-0102', 'Demo: PT paketi'),
  (2, 3, 14990, 'Havale',      CURDATE() - INTERVAL 40 DAY,  'MKB-DEMO-0201', 'ONY-DEMO', 'ISL-DEMO-0201', 'Demo'),
  (3, 2, 3990, 'Nakit',       CURDATE() - INTERVAL 25 DAY,  'MKB-DEMO-0301', 'ONY-DEMO', 'ISL-DEMO-0301', 'Demo'),
  (4, 2, 3990, 'Kredi Kartı', CURDATE() - INTERVAL 70 DAY,  'MKB-DEMO-0401', 'ONY-DEMO', 'ISL-DEMO-0401', 'Demo'),
  (5, 1, 1490, 'Nakit',       CURDATE() - INTERVAL 3 DAY,   'MKB-DEMO-0501', 'ONY-DEMO', 'ISL-DEMO-0501', 'Demo'),
  (6, 1, 1490, 'Kredi Kartı', CURDATE() - INTERVAL 45 DAY,  'MKB-DEMO-0601', 'ONY-DEMO', 'ISL-DEMO-0601', 'Demo: süresi dolmuş'),
  (7, 3, 14990, 'Kredi Kartı', CURDATE() - INTERVAL 5 DAY,   'MKB-DEMO-0701', 'ONY-DEMO', 'ISL-DEMO-0701', 'Demo'),
  (8, 4, 3600, 'Havale',      CURDATE() - INTERVAL 2 DAY,   'MKB-DEMO-0801', 'ONY-DEMO', 'ISL-DEMO-0801', 'Demo'),
  (2, 4, 3600, 'Kredi Kartı', CURDATE() - INTERVAL 1 DAY,   'MKB-DEMO-0202', 'ONY-DEMO', 'ISL-DEMO-0202', 'Demo'),
  (3, 1, 1490, 'Nakit',       CURDATE() - INTERVAL 33 DAY,  'MKB-DEMO-0302', 'ONY-DEMO', 'ISL-DEMO-0302', 'Demo'),
  (4, 1, 1490, 'Nakit',       CURDATE() - INTERVAL 62 DAY,  'MKB-DEMO-0402', 'ONY-DEMO', 'ISL-DEMO-0402', 'Demo'),
  (6, 2, 3990, 'Kredi Kartı', CURDATE() - INTERVAL 200 DAY,  'MKB-DEMO-0602', 'ONY-DEMO', 'ISL-DEMO-0602', 'Demo'),
  (5, 1, 1490, 'Nakit',       CURDATE() - INTERVAL 150 DAY, 'MKB-DEMO-0502', 'ONY-DEMO', 'ISL-DEMO-0502', 'Demo');
-- (9 numaralı üyenin ödemesi yok: listede "Ödeme Bekliyor" görünür)

-- Üyelerin kayıtta seçtiği plan (uyeler.UYELIK_TIPI_ID): son üyelik ödemeleriyle uyumlu
UPDATE uyeler SET UYELIK_TIPI_ID = 3 WHERE UYE_ID IN (1, 2, 7);
UPDATE uyeler SET UYELIK_TIPI_ID = 2 WHERE UYE_ID IN (3, 4, 6, 9);
UPDATE uyeler SET UYELIK_TIPI_ID = 1 WHERE UYE_ID IN (5, 8);

-- ---------- Salon girişleri: son 14 gün ----------
-- Üye 1 (demo_uye): bu hafta 4 gün; çıkışları yapılmış
INSERT INTO giris_kayitlari (UYE_ID, SALON_ID, GIRIS_SAAT, CIKIS_SAAT, GIRIS_KOD, FOTO) VALUES
  (1, 1, CURDATE() - INTERVAL 13 DAY + INTERVAL 18 HOUR, CURDATE() - INTERVAL 13 DAY + INTERVAL 19 HOUR + INTERVAL 20 MINUTE, 100001, 'demo'),
  (1, 1, CURDATE() - INTERVAL 11 DAY + INTERVAL 18 HOUR, CURDATE() - INTERVAL 11 DAY + INTERVAL 19 HOUR + INTERVAL 5 MINUTE,  100002, 'demo'),
  (1, 1, CURDATE() - INTERVAL 9 DAY + INTERVAL 7 HOUR,   CURDATE() - INTERVAL 9 DAY + INTERVAL 8 HOUR + INTERVAL 30 MINUTE,   100003, 'demo'),
  (1, 1, CURDATE() - INTERVAL 8 DAY + INTERVAL 18 HOUR,  CURDATE() - INTERVAL 8 DAY + INTERVAL 19 HOUR,                      100004, 'demo'),
  (1, 1, CURDATE() - INTERVAL 6 DAY + INTERVAL 18 HOUR,  CURDATE() - INTERVAL 6 DAY + INTERVAL 19 HOUR + INTERVAL 15 MINUTE,  100005, 'demo'),
  (1, 1, CURDATE() - INTERVAL 4 DAY + INTERVAL 7 HOUR,   CURDATE() - INTERVAL 4 DAY + INTERVAL 8 HOUR + INTERVAL 40 MINUTE,   100006, 'demo'),
  (1, 1, CURDATE() - INTERVAL 3 DAY + INTERVAL 18 HOUR,  CURDATE() - INTERVAL 3 DAY + INTERVAL 19 HOUR + INTERVAL 30 MINUTE,  100007, 'demo'),
  (1, 1, CURDATE() - INTERVAL 1 DAY + INTERVAL 19 HOUR,  CURDATE() - INTERVAL 1 DAY + INTERVAL 20 HOUR + INTERVAL 10 MINUTE,  100008, 'demo');

-- Diğer demo üyeler: her gün değişen sayıda giriş
INSERT INTO giris_kayitlari (UYE_ID, SALON_ID, GIRIS_SAAT, CIKIS_SAAT, GIRIS_KOD, FOTO) VALUES
  (2,1,CURDATE()-INTERVAL 6 DAY+INTERVAL 8 HOUR,CURDATE()-INTERVAL 6 DAY+INTERVAL 9 HOUR,200001,'demo'),
  (3,1,CURDATE()-INTERVAL 6 DAY+INTERVAL 17 HOUR,CURDATE()-INTERVAL 6 DAY+INTERVAL 18 HOUR,200002,'demo'),
  (2,1,CURDATE()-INTERVAL 5 DAY+INTERVAL 8 HOUR,CURDATE()-INTERVAL 5 DAY+INTERVAL 9 HOUR,200003,'demo'),
  (4,1,CURDATE()-INTERVAL 5 DAY+INTERVAL 12 HOUR,CURDATE()-INTERVAL 5 DAY+INTERVAL 13 HOUR,200004,'demo'),
  (5,1,CURDATE()-INTERVAL 5 DAY+INTERVAL 18 HOUR,CURDATE()-INTERVAL 5 DAY+INTERVAL 19 HOUR,200005,'demo'),
  (7,1,CURDATE()-INTERVAL 5 DAY+INTERVAL 19 HOUR,CURDATE()-INTERVAL 5 DAY+INTERVAL 20 HOUR,200006,'demo'),
  (3,1,CURDATE()-INTERVAL 4 DAY+INTERVAL 9 HOUR,CURDATE()-INTERVAL 4 DAY+INTERVAL 10 HOUR,200007,'demo'),
  (6,1,CURDATE()-INTERVAL 4 DAY+INTERVAL 18 HOUR,CURDATE()-INTERVAL 4 DAY+INTERVAL 19 HOUR,200008,'demo'),
  (2,1,CURDATE()-INTERVAL 3 DAY+INTERVAL 8 HOUR,CURDATE()-INTERVAL 3 DAY+INTERVAL 9 HOUR,200009,'demo'),
  (4,1,CURDATE()-INTERVAL 3 DAY+INTERVAL 12 HOUR,CURDATE()-INTERVAL 3 DAY+INTERVAL 13 HOUR,200010,'demo'),
  (5,1,CURDATE()-INTERVAL 3 DAY+INTERVAL 17 HOUR,CURDATE()-INTERVAL 3 DAY+INTERVAL 18 HOUR,200011,'demo'),
  (7,1,CURDATE()-INTERVAL 3 DAY+INTERVAL 18 HOUR,CURDATE()-INTERVAL 3 DAY+INTERVAL 19 HOUR,200012,'demo'),
  (8,1,CURDATE()-INTERVAL 3 DAY+INTERVAL 19 HOUR,CURDATE()-INTERVAL 3 DAY+INTERVAL 20 HOUR,200013,'demo'),
  (3,1,CURDATE()-INTERVAL 2 DAY+INTERVAL 9 HOUR,CURDATE()-INTERVAL 2 DAY+INTERVAL 10 HOUR,200014,'demo'),
  (6,1,CURDATE()-INTERVAL 2 DAY+INTERVAL 18 HOUR,CURDATE()-INTERVAL 2 DAY+INTERVAL 19 HOUR,200015,'demo'),
  (2,1,CURDATE()-INTERVAL 1 DAY+INTERVAL 8 HOUR,CURDATE()-INTERVAL 1 DAY+INTERVAL 9 HOUR,200016,'demo'),
  (3,1,CURDATE()-INTERVAL 1 DAY+INTERVAL 10 HOUR,CURDATE()-INTERVAL 1 DAY+INTERVAL 11 HOUR,200017,'demo'),
  (4,1,CURDATE()-INTERVAL 1 DAY+INTERVAL 12 HOUR,CURDATE()-INTERVAL 1 DAY+INTERVAL 13 HOUR,200018,'demo'),
  (5,1,CURDATE()-INTERVAL 1 DAY+INTERVAL 17 HOUR,CURDATE()-INTERVAL 1 DAY+INTERVAL 18 HOUR,200019,'demo'),
  (7,1,CURDATE()-INTERVAL 1 DAY+INTERVAL 18 HOUR,CURDATE()-INTERVAL 1 DAY+INTERVAL 19 HOUR,200020,'demo'),
  (8,1,CURDATE()-INTERVAL 1 DAY+INTERVAL 19 HOUR,CURDATE()-INTERVAL 1 DAY+INTERVAL 20 HOUR,200021,'demo'),
  (9,1,CURDATE()-INTERVAL 1 DAY+INTERVAL 20 HOUR,CURDATE()-INTERVAL 1 DAY+INTERVAL 21 HOUR,200022,'demo'),
  -- Bugün: bir kısmı çıktı, bir kısmı hâlâ salonda (anlık trafik)
  (2,1,CURDATE()+INTERVAL 7 HOUR,CURDATE()+INTERVAL 8 HOUR,200023,'demo'),
  (4,1,CURDATE()+INTERVAL 8 HOUR,CURDATE()+INTERVAL 9 HOUR,200024,'demo'),
  (3,1,LEAST(NOW(), CURDATE()+INTERVAL 10 HOUR)-INTERVAL 30 MINUTE,NULL,200025,'demo'),
  (5,1,LEAST(NOW(), CURDATE()+INTERVAL 10 HOUR)-INTERVAL 20 MINUTE,NULL,200026,'demo'),
  (7,1,LEAST(NOW(), CURDATE()+INTERVAL 10 HOUR)-INTERVAL 10 MINUTE,NULL,200027,'demo');

-- ---------- Grup dersleri (yaklaşan) ve katılımlar ----------
INSERT INTO grup_dersleri (DERS_ADI, ANTRENOR_ID, KONTENJAN, DERS_TARIH, KATEGORISI, DERS_GUNU) VALUES
  ('CrossFit',        4, 20, CURDATE() + INTERVAL 1 DAY + INTERVAL 14 HOUR + INTERVAL 30 MINUTE, 'Güç',     'demo'),
  ('Pilates',         2, 25, CURDATE() + INTERVAL 1 DAY + INTERVAL 16 HOUR,                      'Pilates', 'demo'),
  ('Spinning',        3, 20, CURDATE() + INTERVAL 1 DAY + INTERVAL 18 HOUR + INTERVAL 30 MINUTE, 'Kardiyo', 'demo'),
  ('Fonksiyonel Güç', 1, 15, CURDATE() + INTERVAL 2 DAY + INTERVAL 19 HOUR,                      'Güç',     'demo'),
  ('Mobilite',        1, 12, CURDATE() + INTERVAL 4 DAY + INTERVAL 10 HOUR,                      'Esneme',  'demo');

INSERT INTO grup_ders_katilim (GRUP_DERS_ID, UYE_ID, KATILIM_TARIHI, ANTRENOR_ID)
  SELECT g.GRUP_DERS_ID, u.UYE_ID, NOW() - INTERVAL (u.UYE_ID % 4) DAY, g.ANTRENOR_ID
  FROM grup_dersleri g JOIN uyeler u ON u.UYE_ID BETWEEN 1 AND 9
  WHERE g.DERS_GUNU = 'demo'
    AND ( (g.DERS_ADI = 'CrossFit'        AND u.UYE_ID IN (1,2,4,6,8))
       OR (g.DERS_ADI = 'Pilates'         AND u.UYE_ID IN (3,5,7,9))
       OR (g.DERS_ADI = 'Spinning'        AND u.UYE_ID IN (1,2,5,7,8,9))
       OR (g.DERS_ADI = 'Fonksiyonel Güç' AND u.UYE_ID IN (1,2,3,4,6,8))
       OR (g.DERS_ADI = 'Mobilite'        AND u.UYE_ID IN (3,5,9)) );

-- ---------- PT seansları (demo_antrenor = ANTRENOR_ID 1) ----------
INSERT INTO pt_dersleri (UYE_ID, ANTRENOR_ID, UYE_ADI, ANTRENOR_ADI, DERS_TARIH, DERS_UCRETI, YAKILAN_KALORI, DERS_TURU, DERS_IPTAL_SEBEP) VALUES
  -- Geçmiş seanslar (grafikler ve gelir için)
  (1, 1, 'Demo Üye',      'Demo Antrenör', CURDATE() - INTERVAL 12 DAY + INTERVAL 18 HOUR, 450, 520, 'Kas Kazanma',   'demo-veri'),
  (1, 1, 'Demo Üye',      'Demo Antrenör', CURDATE() - INTERVAL 8 DAY + INTERVAL 18 HOUR,  450, 610, 'Kas Kazanma',   'demo-veri'),
  (1, 1, 'Demo Üye',      'Demo Antrenör', CURDATE() - INTERVAL 4 DAY + INTERVAL 7 HOUR,   450, 580, 'Kas Kazanma',   'demo-veri'),
  (1, 1, 'Demo Üye',      'Demo Antrenör', CURDATE() - INTERVAL 1 DAY + INTERVAL 19 HOUR,  450, 640, 'Kas Kazanma',   'demo-veri'),
  (2, 1, 'Ahmet Yıldız',  'Demo Antrenör', CURDATE() - INTERVAL 6 DAY + INTERVAL 8 HOUR,   450, 0, 'Kas Kazanma',   'demo-veri'),
  (2, 1, 'Ahmet Yıldız',  'Demo Antrenör', CURDATE() - INTERVAL 3 DAY + INTERVAL 8 HOUR,   450, 0, 'Kas Kazanma',   'demo-veri'),
  (3, 1, 'Büşra Demirel', 'Demo Antrenör', CURDATE() - INTERVAL 5 DAY + INTERVAL 10 HOUR,  450, 0, 'Kilo Verme',     'demo-veri'),
  (3, 1, 'Büşra Demirel', 'Demo Antrenör', CURDATE() - INTERVAL 2 DAY + INTERVAL 10 HOUR,  450, 0, 'Kilo Verme',     'demo-veri'),
  (6, 1, 'Mert Çakır',    'Demo Antrenör', CURDATE() - INTERVAL 4 DAY + INTERVAL 18 HOUR,  450, 0, 'Kondisyon',    'demo-veri'),
  (8, 1, 'Emre Polat',    'Demo Antrenör', CURDATE() - INTERVAL 1 DAY + INTERVAL 17 HOUR,  450, 0, 'Rehabilitasyon', 'demo-veri'),
  (2, 1, 'Ahmet Yıldız',  'Demo Antrenör', CURDATE() - INTERVAL 40 DAY + INTERVAL 8 HOUR,  400, 0, 'Kas Kazanma',   'demo-veri'),
  (3, 1, 'Büşra Demirel', 'Demo Antrenör', CURDATE() - INTERVAL 45 DAY + INTERVAL 8 HOUR,  400, 0, 'Kilo Verme',     'demo-veri'),
  (6, 1, 'Mert Çakır',    'Demo Antrenör', CURDATE() - INTERVAL 75 DAY + INTERVAL 8 HOUR,  400, 0, 'Kondisyon',    'demo-veri'),
  -- Bugün: ikisi sabah (tamamlandı), ikisi akşam (bekliyor)
  (2, 1, 'Ahmet Yıldız',  'Demo Antrenör', CURDATE() + INTERVAL 7 HOUR,                    450, 0, 'Kas Kazanma',   'demo-veri'),
  (3, 1, 'Büşra Demirel', 'Demo Antrenör', CURDATE() + INTERVAL 8 HOUR + INTERVAL 30 MINUTE, 450, 0, 'Kilo Verme',   'demo-veri'),
  (6, 1, 'Mert Çakır',    'Demo Antrenör', CURDATE() + INTERVAL 20 HOUR,                   450, 0, 'Kondisyon',    'demo-veri'),
  (8, 1, 'Emre Polat',    'Demo Antrenör', CURDATE() + INTERVAL 21 HOUR,                   450, 0, 'Rehabilitasyon', 'demo-veri'),
  -- Demo üyenin yaklaşan seansları
  (1, 1, 'Demo Üye',      'Demo Antrenör', CURDATE() + INTERVAL 2 DAY + INTERVAL 18 HOUR,  450, 0, 'Kas Kazanma',     'demo-veri'),
  (1, 1, 'Demo Üye',      'Demo Antrenör', CURDATE() + INTERVAL 5 DAY + INTERVAL 18 HOUR,  450, 0, 'Kas Kazanma',     'demo-veri');

-- ---------- Antrenman programları (demo_antrenor tarafından) ----------
INSERT INTO programlar (UYE_ID, ANTRENOR_ID, PROGRAM_ADI, PROGRAM_TURU, BASLAMA_TARIHI, BITIS_TARIHI, EGZERSIZ_SAYISI, SET_SAYISI, TEKRAR_SAYISI, DINLENME_SURESI, HEDEF_KILO, HEDEF_KAS_GRUBU, HEDEF_YAG_ORANI, BESIN_TAKVIYESI, GUNLUK_KALORI_IHTIYACI, HEDEF_HEDEF_BOY_CM) VALUES
  (1, 1, 'Göğüs & Triceps',    'Kas Kazanma',  CURDATE() - INTERVAL 51 DAY, CURDATE() + INTERVAL 9 DAY,  4, 4, 10, '00:01:30', 75, 'Göğüs, Triceps', 15, 'Whey protein', 2600, 1),
  (2, 1, 'Güç & Kuvvet',       'Kas Kazanma',         CURDATE() - INTERVAL 30 DAY, CURDATE() + INTERVAL 30 DAY, 5, 5, 5,  '00:03:00', 86, 'Tüm vücut',      14, '',             3000, 1),
  (3, 1, 'Yağ Yakımı',         'Kondisyon',   CURDATE() - INTERVAL 20 DAY, CURDATE() + INTERVAL 40 DAY, 6, 3, 15, '00:00:45', 57, 'Tüm vücut',      22, '',             1800, 1),
  (6, 1, 'Fonksiyonel Temel',  'Kondisyon', CURDATE() - INTERVAL 10 DAY, CURDATE() + INTERVAL 50 DAY, 5, 3, 12, '00:01:00', 88, 'Core, Bacak',    18, '',             2800, 1),
  (8, 1, 'Postür & Mobilite',  'Rehabilitasyon', CURDATE() - INTERVAL 55 DAY, CURDATE() + INTERVAL 5 DAY, 6, 2, 12, '00:01:00', 74, 'Sırt, Omuz', 17, '',             2400, 1);

-- ---------- Ölçümler (demo üyenin kilo geçmişi) ----------
INSERT INTO vucut_olcumleri (UYE_ID, OLCUM_TARIH, BOY_CM, KILO_KG, YAG_ORANI, KAS_ORANI, BEL_CM, GOGUS_CM, KOL_CM, BACAK_CM, OMUZ_CM) VALUES
  (1, CURDATE() - INTERVAL 50 DAY, 175, 74.8, 19.6, 39.0, 85, 97, 31.5, 55, 111.11),
  (1, CURDATE() - INTERVAL 38 DAY, 175, 74.1, 19.1, 39.4, 84, 97, 31.8, 55, 111.11),
  (1, CURDATE() - INTERVAL 26 DAY, 175, 73.0, 18.4, 40.0, 83, 98, 32.0, 55, 111.11),
  (1, CURDATE() - INTERVAL 14 DAY, 175, 72.6, 17.9, 40.3, 82, 98, 32.2, 55, 111.11),
  (1, CURDATE() - INTERVAL 2 DAY,  175, 72.1, 17.2, 40.8, 81, 99, 32.5, 56, 111.11),
  (2, CURDATE() - INTERVAL 6 DAY,  180, 84.0, 16.0, 43.0, 88, 104, 36, 60, 111.11),
  (3, CURDATE() - INTERVAL 9 DAY,  165, 61.0, 24.0, 33.0, 72, 88, 27, 52, 111.11),
  (6, CURDATE() - INTERVAL 3 DAY,  185, 92.0, 21.0, 41.0, 95, 108, 37, 62, 111.11);
