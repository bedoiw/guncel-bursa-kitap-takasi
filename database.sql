-- Bursa Kitap Takası - Veritabanı Şeması ve Başlangıç Verileri
-- Karakter Seti: UTF8MB4 (Türkçe karakter tam uyumlu)
-- XAMPP / MAMP / Laragon phpMyAdmin veya MySQL CLI üzerinden doğrudan içe aktarılabilir.

CREATE DATABASE IF NOT EXISTS `bursa_kitap_takasi`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_turkish_ci;

USE `bursa_kitap_takasi`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `takas_istekleri`;
DROP TABLE IF EXISTS `ilanlar`;
DROP TABLE IF EXISTS `kullanicilar`;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. Kullanıcılar Tablosu
CREATE TABLE `kullanicilar` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ad_soyad` VARCHAR(120) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `sifre_hash` VARCHAR(255) NOT NULL,
  `bolum` VARCHAR(120) NOT NULL,
  `olusturma_tarihi` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_kullanicilar_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- 2. Kitap İlanları Tablosu
CREATE TABLE `ilanlar` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kullanici_id` INT UNSIGNED NOT NULL,
  `kitap_adi` VARCHAR(180) NOT NULL,
  `yazar` VARCHAR(140) NOT NULL,
  `durum` ENUM('Yeni gibi', 'İyi durumda', 'Notlu', 'Yıpranmış') NOT NULL DEFAULT 'İyi durumda',
  `takas_tercihi` VARCHAR(150) NOT NULL DEFAULT 'Herhangi',
  `aciklama` TEXT NOT NULL,
  `fotograf_yolu` VARCHAR(255) NOT NULL,
  `olusturma_tarihi` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ilanlar_kullanici` (`kullanici_id`),
  KEY `idx_ilanlar_durum` (`durum`),
  CONSTRAINT `fk_ilanlar_kullanici`
    FOREIGN KEY (`kullanici_id`) REFERENCES `kullanicilar` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- 3. Takas İstekleri Tablosu
CREATE TABLE `takas_istekleri` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `isteyen_id` INT UNSIGNED NOT NULL,
  `ilan_id` INT UNSIGNED NOT NULL,
  `mesaj` TEXT NULL,
  `durum` ENUM('bekliyor', 'kabul', 'red') NOT NULL DEFAULT 'bekliyor',
  `olusturma_tarihi` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_takas_isteyen` (`isteyen_id`),
  KEY `idx_takas_ilan` (`ilan_id`),
  KEY `idx_takas_durum` (`durum`),
  CONSTRAINT `fk_takas_isteyen`
    FOREIGN KEY (`isteyen_id`) REFERENCES `kullanicilar` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT `fk_takas_ilan`
    FOREIGN KEY (`ilan_id`) REFERENCES `ilanlar` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- ============================================================================
-- ÖRNEK BAŞLANGIÇ VERİLERİ (SEED DATA)
-- Her iki test hesabının şifresi: 123456 (PHP password_verify uyumlu bcrypt)
-- ============================================================================

INSERT INTO `kullanicilar` (`id`, `ad_soyad`, `email`, `sifre_hash`, `bolum`, `olusturma_tarihi`) VALUES
(1, 'Topluluk Başkanı Ece', 'ece@uludag.edu.tr', '$2y$10$uMuEk.OzoUn.V5nPAk7MbeZXBLmHUd83s13jVimSLQxmYdZfLa6Gm', 'Bilgisayar Mühendisliği', NOW() - INTERVAL 14 DAY),
(2, 'Bedirhan', 'bedirhan@uludag.edu.tr', '$2y$10$g80vNfRRVM4lY4IrbxJ.Be/nz/Aju7oVNPuTOd1Kim14dLQaPQN8O', 'Endüstri Mühendisliği', NOW() - INTERVAL 10 DAY);

INSERT INTO `ilanlar` (`id`, `kullanici_id`, `kitap_adi`, `yazar`, `durum`, `takas_tercihi`, `aciklama`, `fotograf_yolu`, `olusturma_tarihi`) VALUES
(1, 1, 'Calculus 1 (Thomas)', 'George B. Thomas, Joel Hass', 'İyi durumda', 'Fizik 1', '14. baskı Türkçe çeviri. Sayfalarında yırtık veya eksik yok, sadece birkaç bölüm başında kurşun kalemle işaret var. Görükle Kampüsü Kütüphane önünde elden takas yapabiliriz.', 'uploads/samples/calculus-1.svg', NOW() - INTERVAL 6 DAY),
(2, 2, 'Veritabanı Sistemleri', 'Ramez Elmasri, Shamkant B. Navathe', 'Notlu', 'Herhangi', 'Vize ve final hazırlığı için kenar boşluklarına düzenli çalışma notları aldım, önemli SQL ve normalizasyon kısımları fosforlu kalemle işaretli. İşine yarayacak her mühendislik kitabıyla takas düşünebilirim.', 'uploads/samples/veritabani-sistemleri.svg', NOW() - INTERVAL 5 DAY),
(3, 1, 'Algoritma ve Programlamaya Giriş', 'Rifat Çölkesen', 'İyi durumda', 'Veri Yapıları', '1. sınıfta C temelleri için kullandım, temiz ve cilt sağlam. Önceliğim Veri Yapıları ders kitabı ama yakın içerikli kaynaklar için de mesaj atabilirsiniz.', 'uploads/samples/algoritma-programlama.svg', NOW() - INTERVAL 4 DAY),
(4, 2, 'Genel Fizik 1 (Serway)', 'Raymond A. Serway, John W. Jewett', 'Notlu', 'Calculus 2', 'Mekanik ve termodinamik konularında çözümlü örneklerin yanında kendi çözüm adımlarım mevcut. Mühendislik Fakültesi kantininde teslim edebilirim.', 'uploads/samples/genel-fizik-1.svg', NOW() - INTERVAL 3 DAY),
(5, 1, 'Lineer Cebir', 'Gilbert Strang', 'Yeni gibi', 'Diferansiyel Denklemler', 'Sadece bir dönem masada referans olarak kullanıldı, içi tamamen tertemiz ve çiziksiz. Diferansiyel Denklemler kitabıyla birebir takas arıyorum.', 'uploads/samples/lineer-cebir.svg', NOW() - INTERVAL 2 DAY),
(6, 2, 'Web Tabanlı Programlama', 'Jon Duckett', 'İyi durumda', 'Herhangi', 'HTML, CSS ve JavaScript anlatımı oldukça görsel ve akıcı. Renkli kuşe baskı, kapağında hafif rafta durma izi dışında hiçbir kusuru yok.', 'uploads/samples/web-programlama.svg', NOW() - INTERVAL 36 HOUR),
(7, 1, 'İşletmeye Giriş', 'İsmet Mucuk', 'Yeni gibi', 'İktisada Giriş', 'Seçmeli ders için almıştım, neredeyse hiç kullanılmadı. İİBF binası çevresinde İktisada Giriş kitabıyla takas edebiliriz.', 'uploads/samples/isletmeye-giris.svg', NOW() - INTERVAL 18 HOUR),
(8, 2, 'Bilgisayar Ağları', 'James F. Kurose, Keith W. Ross', 'Yıpranmış', 'Herhangi', 'Üstten aşağıya yaklaşım (Top-Down Approach). Kapağı ve köşeleri çantada taşınmaktan biraz yıprandı fakat tüm sayfalar eksiksiz ve okunaklı. Kampüste elden takasa açık.', 'uploads/samples/bilgisayar-aglari.svg', NOW() - INTERVAL 5 HOUR);

-- Örnek Takas İstekleri (Panelim sayfasındaki sekmeleri hemen test edebilmek için)
INSERT INTO `takas_istekleri` (`id`, `isteyen_id`, `ilan_id`, `mesaj`, `durum`, `olusturma_tarihi`) VALUES
(1, 2, 1, 'Merhaba Ece, bende Serway Genel Fizik 1 var. Çarşamba günü Merkez Kütüphane önünde takas edebilir miyiz?', 'bekliyor', NOW() - INTERVAL 12 HOUR),
(2, 1, 2, 'Selam Bedirhan, Veritabanı Sistemleri için Lineer Cebir veya İşletmeye Giriş kitaplarımdan birini önerebilirim.', 'kabul', NOW() - INTERVAL 20 HOUR);
