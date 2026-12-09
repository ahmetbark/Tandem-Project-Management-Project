# Tandem · Proje Yönetim Platformu

Tandem, ekiplerin projelerini, görevlerini, teslimlerini ve bütçelerini tek bir yerden takip etmesi için geliştirilen bir **MIS327 Web Teknolojileri** projesidir. Uygulama PHP, MySQL/MariaDB, HTML ve CSS kullanır.

## Mevcut sürüm

Kullanıcılar hesap açabilir, giriş yapabilir ve **My Projects** ekranından proje oluşturabilir. Proje sayfasında açıklama, yönetici, başlangıç ve bitiş tarihleri ile ekip üyeleri görünür. Projeyi oluşturan kişi o projenin yöneticisi olur ve kayıtlı kullanıcıları e-posta adresleriyle ekleyebilir. Aynı kişi başka bir projede üye olabilir.

Beş modülün sayfaları proje menüsünden açılır. Modül sayfalarında geliştirme kapsamı yer alır.

| Modül | Planlanan işlevler |
| --- | --- |
| [Planlama](planning.php) | Proje bilgilerini düzenleme, kilometre taşı ekleme ve durum güncelleme |
| [Görevler](tasks.php) | Görev oluşturma ve atama, üye ve durum filtreleri, geciken görev takibi |
| [Teslimler](deliverables.php) | Görevlere 5 MB’a kadar PDF, JPG veya PNG ekleme, indirme ve yönetici incelemesi |
| [Bütçe](budget.php) | Bütçe belirleme, masrafları kategoriye göre takip etme ve kalan bütçeyi TRY cinsinden gösterme |
| [Raporlar](reports.php) | Görev durumları, gecikmeler, tamamlanan kilometre taşları ve bütçe özeti |

## XAMPP ile kurulum

1. Bu repoyu GitHub’dan **Code → Download ZIP** ile indirin ve arşivi açın.
2. İçinde `index.php` ve `database.sql` bulunan klasörü XAMPP’in `htdocs` dizinine `tandem` adıyla kopyalayın. Windows’ta örnek konum `C:\xampp\htdocs\tandem`.
3. XAMPP Control Panel’den **Apache** ve **MySQL** servislerini başlatın.
4. [phpMyAdmin](http://localhost/phpmyadmin/) ana ekranındaki **Import** sekmesinden [database.sql](database.sql) dosyasını içe aktarın. Dosya `group5` veritabanını ve gerekli tabloları oluşturur.
5. [Tandem’i açın](http://localhost/tandem/) ve **Create an account** ile kayıt olun. MySQL kullanıcı adınız veya parolanız XAMPP varsayılanlarından farklıysa bağlantı ayarlarını [bootstrap.php](bootstrap.php) dosyasında güncelleyin.

## Temel kullanım

İki hesap açın. İlk hesapla **My Projects** üzerinden bir proje oluşturun. Proje sayfasında ikinci hesabın e-postasını girip **Add member** düğmesine basın. İkinci hesapla giriş yaptığınızda proje **My Projects** ekranında görünür.

## Geliştirici notları

- [auth.php](auth.php) kayıt, giriş ve çıkışı yönetir. [index.php](index.php) proje listesini ve yeni proje formunu, [project.php](project.php) proje özetini ve üye ekleme formunu içerir.
- Modül sayfalarında `require_project($db)` oturum ve proje üyeliğini kontrol eder. Yönetici işlemlerinde sunucu tarafında `is_manager($project)` kontrolünü kullanın. POST formlarına `form_token()` ekleyin ve isteği `check_form_token()` ile doğrulayın.
- Rapor ekranı mevcut görev, kilometre taşı ve masraf kayıtlarından hesaplanacak. JavaScript ve jQuery kullanımı modüllerin form ve filtre ihtiyaçlarına göre eklenecek.
