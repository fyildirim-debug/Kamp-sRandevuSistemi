# Çeviri Dosyaları / Translation Files

Bu klasör School Form Plugin eklentisinin çeviri dosyalarını içerir.

## Dosyalar / Files

### school-form-plugin.pot
- **Açıklama**: Ana çeviri şablonu dosyası
- **Kullanım**: Yeni dil çevirileri oluşturmak için kullanılır
- **Description**: Main translation template file
- **Usage**: Used to create new language translations

### school-form-plugin-tr_TR.po
- **Açıklama**: Türkçe çeviri dosyası
- **Kullanım**: WordPress tarafından otomatik olarak yüklenir
- **Description**: Turkish translation file
- **Usage**: Automatically loaded by WordPress

## Yeni Dil Ekleme / Adding New Languages

Yeni bir dil eklemek için:

1. `school-form-plugin.pot` dosyasını kopyalayın
2. Dosya adını `school-form-plugin-{locale}.po` olarak değiştirin
   - Örnek: İngilizce için `school-form-plugin-en_US.po`
   - Örnek: Almanca için `school-form-plugin-de_DE.po`
3. Dosyayı bir çeviri editörü (Poedit, Loco Translate vb.) ile açın
4. Çevirileri tamamlayın
5. Dosyayı kaydedin

## Desteklenen Diller / Supported Languages

- 🇹🇷 Türkçe (tr_TR) - %100 tamamlandı
- 🌍 Diğer diller için katkıda bulunabilirsiniz

## Çeviri Katkısı / Translation Contribution

Çeviri yapmak istiyorsanız:
1. Bu repository'yi fork edin
2. Yeni dil dosyası oluşturun
3. Çevirileri tamamlayın
4. Pull request gönderin

## Teknik Notlar / Technical Notes

- WordPress `load_plugin_textdomain()` fonksiyonu ile çeviriler yüklenir
- Text domain: `school-form-plugin`
- Domain path: `/languages`
- Çeviri dosyaları UTF-8 kodlamasında olmalıdır
- Translation files must be in UTF-8 encoding

## Çeviri Durumu / Translation Status

| Dil / Language | Kod / Code | Durum / Status | Tamamlanma / Completion |
|----------------|------------|----------------|-------------------------|
| Türkçe         | tr_TR      | ✅ Tamamlandı   | %100                    |
| English        | en_US      | ⏳ Beklemede    | %0                      |
| Deutsch        | de_DE      | ⏳ Beklemede    | %0                      |
| Français       | fr_FR      | ⏳ Beklemede    | %0                      |
| Español        | es_ES      | ⏳ Beklemede    | %0                      |

## İletişim / Contact

Çeviri ile ilgili sorularınız için lütfen iletişime geçin.