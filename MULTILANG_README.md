# Çoklu Dil Desteği (Multi-Language Support)

Chronixy uygulaması artık Türkçe, İngilizce ve İspanyolca dillerini desteklemektedir. Varsayılan dil İngilizce olarak ayarlanmıştır.

## Özellikler

- **3 Dil Desteği**: Türkçe (tr), İngilizce (en), İspanyolca (es)
- **Varsayılan Dil**: İngilizce
- **Otomatik Dil Tespiti**: Browser diline göre otomatik dil seçimi
- **Kullanıcı Tercihi**: Kullanıcılar dil tercihlerini değiştirebilir
- **Session Tabanlı**: Dil tercihi session'da saklanır
- **Veritabanı Entegrasyonu**: Kullanıcı dil tercihi veritabanında saklanır

## Dosya Yapısı

```
lang/
├── en.php          # İngilizce çeviriler (varsayılan)
├── tr.php          # Türkçe çeviriler
└── es.php          # İspanyolca çeviriler

includes/
├── LanguageManager.php    # Dil yönetim sınıfı
└── LanguageSelector.php   # Dil seçici bileşeni
```

## Kullanım

### Dil Değiştirme
```php
// URL parametresi ile dil değiştirme
?lang=en  // İngilizce
?lang=tr  // Türkçe
?lang=es  // İspanyolca
```

### Çeviri Fonksiyonu
```php
// Basit çeviri
echo __('welcome');

// Parametreli çeviri
echo __('welcome_user', ['name' => 'John']);
```

### Dil Seçici Bileşeni
```php
// Desktop için
echo renderLanguageSelector('language-selector-nav');

// Mobile için
echo renderMobileLanguageSelector();
```

## Dil Dosyası Yapısı

Her dil dosyası bir PHP array döndürür:

```php
<?php
return [
    'app_name' => 'Chronixy',
    'welcome' => 'Welcome',
    'login' => 'Login',
    // ... diğer çeviriler
];
```

## Veritabanı Değişiklikleri

Users tablosuna `language` kolonu eklenmiştir:

```sql
ALTER TABLE users ADD COLUMN language VARCHAR(2) DEFAULT 'en';
```

## CSS Stilleri

Dil seçici için özel CSS stilleri `assets/css/main.css` dosyasına eklenmiştir:

- `.language-selector` - Desktop dil seçici
- `.mobile-language-selector` - Mobile dil seçici
- Responsive tasarım desteği

## Test

Çoklu dil sistemini test etmek için `test-lang.php` dosyasını kullanabilirsiniz:

```
http://localhost/chronixy/test-lang.php
```

## Desteklenen Diller

| Kod | Dil | Yerel Ad | Bayrak |
|-----|-----|----------|--------|
| en  | İngilizce | English | 🇺🇸 |
| tr  | Türkçe | Türkçe | 🇹🇷 |
| es  | İspanyolca | Español | 🇪🇸 |

## Gelecek Geliştirmeler

- [ ] Daha fazla dil desteği
- [ ] RTL dil desteği (Arapça, Farsça)
- [ ] Admin panelinde dil yönetimi
- [ ] Çeviri editörü
- [ ] Otomatik çeviri entegrasyonu

## Notlar

- Dil değişiklikleri session'da saklanır
- Kullanıcı giriş yapmışsa dil tercihi veritabanında güncellenir
- Browser dili otomatik tespit edilir
- Fallback olarak varsayılan dil (İngilizce) kullanılır
