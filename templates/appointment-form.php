<?php
/**
 * Appointment Form Display Template
 * 
 * Bu şablon frontend'de randevu formu görüntülemek için kullanılır.
 * 
 * @package SchoolFormPlugin
 * @var array $atts Shortcode attributes
 * @var array $settings Plugin settings
 */

// Doğrudan erişimi engelle
if (!defined('ABSPATH')) {
    exit;
}

// Varsayılan değerler
$form_title = $settings['appointment_form_title'] ?? 'Beşevler 10. Yıl Yerleşkesi Ziyaret / Genel Tanıtım Talep Formu';
$submit_text = $settings['appointment_submit_text'] ?? 'Randevu Talep Et';
$show_title = isset($atts['title']) ? $atts['title'] !== 'false' : true;
$form_class = 'appointment-form';

// Ek CSS sınıfları
if (!empty($atts['class'])) {
    $form_class .= ' ' . sanitize_html_class($atts['class']);
}

// Form ID
$form_id = 'appointment-form-' . wp_rand(1000, 9999);

// Mevcut tarih ve saat bilgileri
$current_date = current_time('Y-m-d');
$current_month = current_time('n');
$current_year = current_time('Y');

// Saat dilimleri (yalnızca iki zaman aralığı)
$time_slots = [
    '10:00 - 12:00' => '10:00 - 12:00',
    '14:00 - 16:00' => '14:00 - 16:00'
];

// İl listesi (Location Data sınıfından alınacak)
$provinces = SchoolForm_LocationData::get_provinces();
?>

<div class="appointment-form-container" id="<?php echo esc_attr($form_id); ?>-container">
    <?php if ($show_title): ?>
        <h3 class="appointment-form-title"><?php echo esc_html($form_title); ?></h3>
    <?php endif; ?>

    <div class="appointment-form-description">
        <p>Okulunuzun ziyaret talebi ve genel tanıtım sunumu için uygun bir tarih ve saat seçiniz. Randevular sadece <strong>Salı</strong> ve <strong>Perşembe</strong> günleri verilmektedir. Saat aralıkları: <strong>10:00 - 12:00</strong> ve <strong>14:00 - 16:00</strong>.</p>
    </div>

    <div class="appointment-layout">
        <div class="layout-left">
            <!-- Takvim Bölümü -->
            <div id="appointment-calendar" class="appointment-calendar">
                <!-- Takvim JavaScript ile oluşturulacak -->
            </div>
            <!-- Takvim Bilgilendirme Notu -->
            <div class="calendar-legend">
                <div class="legend-item"><span class="legend-dot approved"></span> Onaylı randevu: Kırmızı</div>
                <div class="legend-item"><span class="legend-dot pending"></span> Onay bekliyor: Sarı</div>
                <div class="legend-item"><span class="legend-dot selectable"></span> Açık gün: Mavi</div>
                <div class="legend-item"><span class="legend-dot closed"></span> Randevuya kapalı: Gri (çizgili)</div>
            </div>

            <!-- Saat Seçimi -->
            <div class="time-selection" id="time-selection" style="display: none;">
                <h4>Saat Aralığı Seçin</h4>
                <div class="selected-date-display" id="selected-date-display"></div>
                <div class="time-slots" id="time-slots">
                    <?php foreach ($time_slots as $time => $label): ?>
                        <button type="button" class="time-slot" data-time="<?php echo esc_attr($time); ?>">
                            <?php echo esc_html($label); ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="layout-right">
            <!-- Ana Form -->
            <form class="<?php echo esc_attr($form_class); ?>" id="<?php echo esc_attr($form_id); ?>" method="post" novalidate>
                <?php wp_nonce_field('appointment_form_submit', 'appointment_form_nonce'); ?>

                <!-- Gizli alanlar - seçilen tarih ve saat -->
                <input type="hidden" id="selected_date" name="visit_date" value="">
                <input type="hidden" id="selected_time" name="visit_time" value="">

                <!-- Okul Bilgileri -->
                <div class="form-section">
                    <h4>Okul Bilgileri</h4>

                    <div class="form-row">
                        <div class="form-field">
                            <label for="<?php echo esc_attr($form_id); ?>_school_name">
                                Okul Adı <span class="required">*</span>
                            </label>
                            <input
                                type="text"
                                id="<?php echo esc_attr($form_id); ?>_school_name"
                                name="school_name"
                                class="form-control"
                                required
                                maxlength="100"
                                placeholder="Okul adınızı yazın"
                                aria-describedby="<?php echo esc_attr($form_id); ?>_school_name_help"
                            >
                            <div class="field-help" id="<?php echo esc_attr($form_id); ?>_school_name_help">
                                Okulunuzun tam adını yazın (en az 3 karakter)
                            </div>
                        </div>

                        <div class="form-field">
                            <label for="<?php echo esc_attr($form_id); ?>_principal_name">
                                Okul Müdürü <span class="required">*</span>
                            </label>
                            <input
                                type="text"
                                id="<?php echo esc_attr($form_id); ?>_principal_name"
                                name="principal_name"
                                class="form-control"
                                required
                                maxlength="100"
                                placeholder="Okul müdürünün adı soyadı"
                            >
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-field">
                            <label for="<?php echo esc_attr($form_id); ?>_province">
                                İl <span class="required">*</span>
                            </label>
                            <select
                                id="<?php echo esc_attr($form_id); ?>_province"
                                name="province"
                                class="form-control province-select"
                                required
                            >
                                <option value="">İl seçin</option>
                                <?php foreach ($provinces as $code => $name): ?>
                                    <option value="<?php echo esc_attr($code); ?>"><?php echo esc_html($name); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-field">
                            <label for="<?php echo esc_attr($form_id); ?>_district">
                                İlçe <span class="required">*</span>
                            </label>
                            <select
                                id="<?php echo esc_attr($form_id); ?>_district"
                                name="district"
                                class="form-control district-select"
                                required
                                disabled
                            >
                                <option value="">Önce il seçin</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- İletişim Bilgileri -->
                <div class="form-section">
                    <h4>İletişim Bilgileri</h4>

                    <div class="form-row">
                        <div class="form-field">
                            <label for="<?php echo esc_attr($form_id); ?>_contact_teacher">
                                Öğretmen Adı Soyadı <span class="required">*</span>
                            </label>
                            <input
                                type="text"
                                id="<?php echo esc_attr($form_id); ?>_contact_teacher"
                                name="contact_teacher"
                                class="form-control"
                                required
                                maxlength="100"
                                placeholder="Öğretmenin adı soyadı"
                            >
                        </div>

                        <div class="form-field">
                            <label for="<?php echo esc_attr($form_id); ?>_contact_phone">
                                Okul Telefonu <span class="required">*</span>
                            </label>
                            <input
                                type="tel"
                                id="<?php echo esc_attr($form_id); ?>_contact_phone"
                                name="contact_phone"
                                class="form-control"
                                required
                                pattern="[0-9\\s\\-\\+\\(\\)]+"
                                placeholder="0XXX XXX XX XX"
                            >
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-field">
                            <label for="<?php echo esc_attr($form_id); ?>_contact_email">
                                Okul E-Posta <span class="required">*</span>
                            </label>
                            <input
                                type="email"
                                id="<?php echo esc_attr($form_id); ?>_contact_email"
                                name="contact_email"
                                class="form-control"
                                required
                                placeholder="okul@example.com"
                            >
                        </div>

                        <div class="form-field">
                            <label for="<?php echo esc_attr($form_id); ?>_teacher_phone">
                                Öğretmen GSM <span class="required">*</span>
                            </label>
                            <input
                                type="tel"
                                id="<?php echo esc_attr($form_id); ?>_teacher_phone"
                                name="teacher_phone"
                                class="form-control"
                                required
                                pattern="[0-9\\s\\-\\+\\(\\)]+"
                                placeholder="05XX XXX XX XX"
                            >
                        </div>
                    </div>

                    <div class="form-field full-width">
                        <label for="<?php echo esc_attr($form_id); ?>_teacher_email">
                            Öğretmen E-Posta <span class="required">*</span>
                        </label>
                        <input
                            type="email"
                            id="<?php echo esc_attr($form_id); ?>_teacher_email"
                            name="teacher_email"
                            class="form-control"
                            required
                            placeholder="ogretmen@example.com"
                        >
                    </div>
                </div>

                <!-- Ziyaret Detayları -->
                <div class="form-section">
                    <h4>Ziyaret Detayları</h4>

                    <div class="form-row">
                        <div class="form-field">
                            <label for="<?php echo esc_attr($form_id); ?>_student_count">
                                Öğrenci Sayısı <span class="required">*</span>
                            </label>
                            <input
                                type="number"
                                id="<?php echo esc_attr($form_id); ?>_student_count"
                                name="student_count"
                                class="form-control"
                                min="1"
                                step="1"
                                required
                                placeholder="Örn. 30"
                            />
                        </div>

                        <div class="form-field">
                            <label for="<?php echo esc_attr($form_id); ?>_grade_level">
                                Öğrenci Sınıf Grubu <span class="required">*</span>
                            </label>
                            <select
                                id="<?php echo esc_attr($form_id); ?>_grade_level"
                                name="grade_level"
                                class="form-control"
                                required
                            >
                                <option value="">Sınıf grubu seçin</option>
                                <option value="10">10. Sınıf</option>
                                <option value="11">11. Sınıf</option>
                                <option value="12">12. Sınıf</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-field full-width">
                        <label for="<?php echo esc_attr($form_id); ?>_special_requests">
                            Notlar
                        </label>
                        <textarea
                            id="<?php echo esc_attr($form_id); ?>_special_requests"
                            name="special_requests"
                            class="form-control"
                            rows="4"
                            maxlength="500"
                            placeholder="Ziyaret ile ilgili notlarınızı yazabilirsiniz..."
                        ></textarea>
                        <div class="field-help">
                            Maksimum 500 karakter
                        </div>
                    </div>
                </div>

                <!-- KVKK Onayı -->
                <div class="form-section">
                    <div class="form-field full-width">
                        <label class="checkbox-label">
                            <input
                                type="checkbox"
                                id="<?php echo esc_attr($form_id); ?>_kvkk_consent"
                                name="kvkk_consent"
                                required
                                value="1"
                            >
                            <span class="checkmark"></span>
                            Kişisel verilerimin işlenmesine ve randevu sürecinde kullanılmasına onay veriyorum. <span class="required">*</span>
                        </label>
                        <div class="field-help">
                            Verileriniz sadece randevu sürecinde kullanılacak ve güvenli bir şekilde saklanacaktır.
                        </div>
                    </div>
                </div>

                <!-- Gönder Butonu -->
                <div class="form-submit-wrapper">
                    <button type="submit" class="appointment-form-submit" disabled>
                        <span class="submit-text"><?php echo esc_html($submit_text); ?></span>
                        <span class="submit-loading" style="display: none;">
                            <span class="spinner"></span> Gönderiliyor...
                        </span>
                    </button>
                    <div class="submit-help">
                        Önce tarih ve saat seçmelisiniz
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Başarı/Hata Mesajları -->
    <div class="form-messages" id="<?php echo esc_attr($form_id); ?>-messages" style="display: none;">
        <!-- JavaScript ile doldurulacak -->
    </div>
</div>

<style>
/* Form bölümleri */
.form-section {
    margin-bottom: 30px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 8px;
    border-left: 4px solid #007cba;
}

.form-section h4 {
    margin: 0 0 20px 0;
    color: #333;
    font-size: 18px;
    font-weight: 600;
}

/* Checkbox stili */
.checkbox-label {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    cursor: pointer;
    font-size: 14px;
    line-height: 1.5;
}

.checkbox-label input[type="checkbox"] {
    width: 18px;
    height: 18px;
    margin: 0;
    flex-shrink: 0;
}

/* Submit butonu */
.form-submit-wrapper {
    text-align: center;
    margin-top: 30px;
}

.appointment-form-submit {
    background: #007cba;
    color: white;
    border: none;
    padding: 15px 40px;
    border-radius: 6px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
    min-width: 200px;
}

.appointment-form-submit:hover:not(:disabled) {
    background: #005a87;
    transform: translateY(-1px);
}

.appointment-form-submit:disabled {
    background: #ccc;
    cursor: not-allowed;
    transform: none;
}

.submit-help {
    margin-top: 10px;
    font-size: 14px;
    color: #666;
}

/* Spinner animasyonu */
.spinner {
    display: inline-block;
    width: 16px;
    height: 16px;
    border: 2px solid #ffffff40;
    border-top: 2px solid #ffffff;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Mesaj alanları */
.form-messages {
    margin-top: 20px;
    padding: 15px;
    border-radius: 6px;
    font-weight: 500;
}

.form-messages.success {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.form-messages.error {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

/* Field help metinleri */
.field-help {
    font-size: 12px;
    color: #6b7280;
    margin-top: 6px;
    padding: 0;
    background: transparent;
    border-radius: 0;
    border-left: none;
}

/* Mobil ve tabletlerde form alanını daha ferah ve geniş göster */
@media (max-width: 1024px) {
    .appointment-layout {
        grid-template-columns: 1fr;
        gap: 16px;
    }
    .form-section {
        border-left: none; /* Dar görünümü artıran sol şeridi kaldır */
        padding: 16px;     /* İç boşluğu mobil uyumlu hale getir */
    }
}
</style>
