# Tandem başlangıç iskeleti

Kayıt, giriş, proje oluşturma, kayıtlı kullanıcıyı projeye ekleme ve modüllere geçiş ortak altyapıyı oluşturur. Projeyi açan kullanıcı o projenin yöneticisi olur. Aynı kullanıcı başka bir projede üye olabilir.

## XAMPP kurulumu

1. `Tandem_Iskelet` klasörünü XAMPP içindeki `htdocs` klasörüne kopyalayın. Örneğin `C:\xampp\htdocs\Tandem_Iskelet`.
2. XAMPP’tan Apache ve MySQL’i başlatın.
3. Tarayıcıda `http://localhost/phpmyadmin/` adresini açın. Ana ekrandaki **Import** sekmesinden `database.sql` dosyasını içe aktarın. Dosya `group5` veritabanını ve temel tabloları oluşturur.
4. `http://localhost/Tandem_Iskelet/` adresini açın. **Create an account** üzerinden kendi hesabınızı oluşturun.

Üye eklemeyi denemek için ikinci bir hesap açın. İlk hesapla proje oluşturun, proje sayfasında ikinci hesabın e-postasını girip **Add member** düğmesine basın. İkinci hesapla giriş yapınca proje **My Projects** bölümünde görünür.

## Beş modül

| Dosya | Temel veri | Geliştirilecek bölüm |
|---|---|---|
| `planning.php` | `projects`, `milestones` | Proje düzenleme, kilometre taşı ekleme ve durum güncelleme |
| `tasks.php` | `tasks`, `project_members` | Görev işlemleri, üye atama, filtreleme ve gecikme etiketi |
| `deliverables.php` | `deliverables`, `tasks` | En fazla 5 MB PDF/JPG/PNG yükleme, indirme ve yönetici incelemesi |
| `budget.php` | `projects.total_budget`, `expenses` | Bütçe ayarı, masraf işlemleri, kategori filtresi ve limit uyarısı |
| `reports.php` | `tasks`, `milestones`, `expenses` | Güncel durum sayıları, geciken görevler, tamamlanma yüzdesi ve bütçe özeti |

Her modül sayfası `require_project($db)` ile oturumu ve proje üyeliğini kontrol eder. Yalnızca yöneticinin yapabileceği işlemlerde sunucuda `is_manager($project)` kontrolünü kullanın. Formlara `form_token()` ekleyin ve POST isteğinde `check_form_token()` çağırın.

Ortak proje sayfası şu aşamada proje bilgilerini ve üyeleri gösterir. Görev, kilometre taşı ve bütçe özetleri ilgili modüller tamamlandığında bu sayfaya bağlanabilir. Rapor ekranı mevcut tablolardan hesaplanacağı için ayrı bir rapor tablosu yok. JavaScript/jQuery kullanımı modüllerin filtre ve form ihtiyaçlarına bırakıldı.
