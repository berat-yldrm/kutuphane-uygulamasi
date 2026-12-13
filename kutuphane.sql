CREATE DATABASE IF NOT EXISTS kutuphane CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kutuphane;

CREATE TABLE IF NOT EXISTS yazarlar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ad_soyad VARCHAR(120) NOT NULL
);

CREATE TABLE IF NOT EXISTS kitaplar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    baslik VARCHAR(150) NOT NULL,
    yazar_id INT NOT NULL,
    yayin_yili INT NOT NULL,
    FOREIGN KEY (yazar_id) REFERENCES yazarlar(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS oduncler (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kitap_id INT NOT NULL,
    uye_adi VARCHAR(120) NOT NULL,
    alis_tarihi DATE NOT NULL,
    iade_tarihi DATE NULL,
    FOREIGN KEY (kitap_id) REFERENCES kitaplar(id) ON DELETE CASCADE
);

INSERT INTO yazarlar (ad_soyad) VALUES
('Sabahattin Ali'),
('Orhan Pamuk'),
('George Orwell'),
('Fyodor Dostoyevski'),
('Oğuz Atay'),
('Ahmet Hamdi Tanpınar'),
('Yaşar Kemal');

INSERT INTO kitaplar (baslik, yazar_id, yayin_yili) VALUES
('Kürk Mantolu Madonna', 1, 1943),
('Kuyucaklı Yusuf', 1, 1937),
('İçimizdeki Şeytan', 1, 1940),
('Kar', 2, 2002),
('1984', 3, 1949),
('Hayvan Çiftliği', 3, 1945),
('Suç ve Ceza', 4, 1866),
('Karamazov Kardeşler', 4, 1880),
('Beyaz Geceler', 4, 1848),
('Tutunamayanlar', 5, 1971),
('Saatleri Ayarlama Enstitüsü', 6, 1961),
('İnce Memed', 7, 1955);

INSERT INTO oduncler (kitap_id, uye_adi, alis_tarihi, iade_tarihi) VALUES
(1, 'Ahmet Yılmaz', '2026-12-01', NULL),
(5, 'Ayşe Demir', '2026-12-03', NULL),
(2, 'Mehmet Kaya', '2026-11-10', '2026-11-20');
