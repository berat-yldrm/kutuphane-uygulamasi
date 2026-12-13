# Kütüphane Kataloğu

PHP ve MySQL (PDO) kullanılarak geliştirilmiş kütüphane kitap listeleme ve ödünç durum yönetimi uygulaması.

## Özellikler

- Yazarlar, kitaplar ve ödünç kayıtları için ilişkisel MySQL veritabanı yapısı (`yazarlar`, `kitaplar`, `oduncler`)
- Toplam, rafta mevcut ve ödünçteki kitap sayıları için özet kartlar
- Kitap adı veya yazara göre canlı arama ve duruma göre filtreleme (_Tümü_, _Ödünçte_, _Rafta_)
- İadesi yapılmamış kitaplarda **Ödünçte** durum rozeti ve ödünç bilgisi gösterimi
- Arayüz üzerinden kitap durumunu **Rafta** veya **Ödünçte** olarak güncelleyebilme
- Veritabanı bağlantı ayarlarının `ayarlar.php` içinde tutulması, `.gitignore` ile depoya gönderilmemesi ve `ayarlar.ornek.php` şablonunun paylaşılması

## Kurulum

1. `kutuphane.sql` dosyasını phpMyAdmin veya MySQL üzerinden içe aktarın.
2. `ayarlar.ornek.php` dosyasını `ayarlar.php` olarak kopyalayın ve kendi veritabanı bilgilerinizi girin.
3. Proje klasörünü web sunucunuza (`htdocs` vb.) yerleştirip `index.php` üzerinden çalıştırın.

## Güvenlik Notu

Hassas bağlantı bilgileri ve şifreler `ayarlar.php` dosyasında yer alır; `.gitignore` sayesinde GitHub deposuna yüklenmez. Depoda şifre bulunmadığına dair ekran görüntüsü aşağıdadır:

![Depoda Şifre Bulunmadığına Dair Ekran Görüntüsü](ekran-goruntusu.png)
