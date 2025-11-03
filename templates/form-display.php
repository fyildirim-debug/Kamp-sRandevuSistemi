<?php
/**
 * School Form Display Template
 * 
 * Bu şablon frontend'de okul formu görüntülemek için kullanılır.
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
$form_title = $settings['form_title'] ?? 'Ziyaretçi Bilgi Formu';
$submit_text = $settings['submit_text'] ?? 'Bilgileri Gönder';
$show_title = isset($atts['title']) ? $atts['title'] !== 'false' : true;
$form_class = 'school-form';

// Ek CSS sınıfları
if (!empty($atts['class'])) {
    $form_class .= ' ' . sanitize_html_class($atts['class']);
}

// Form ID
$form_id = 'school-form-' . wp_rand(1000, 9999);
?>

<div class="school-form-container" id="<?php echo esc_attr($form_id); ?>-container">
    <?php if ($show_title): ?>
        <h3 class="school-form-title"><?php echo esc_html($form_title); ?></h3>
    <?php endif; ?>
    
    <form class="<?php echo esc_attr($form_class); ?>" id="<?php echo esc_attr($form_id); ?>" method="post" novalidate>
        <?php wp_nonce_field('school_form_submit', 'school_form_nonce'); ?>
        
        <div class="school-form-field">
            <label for="<?php echo esc_attr($form_id); ?>_school_name">
                <?php _e('Kuruluş / Okul Adı', 'school-form-plugin'); ?> <span class="required">*</span>
            </label>
            <input 
                type="text" 
                id="<?php echo esc_attr($form_id); ?>_school_name"
                name="school_name" 
                required 
                maxlength="100"
                placeholder="<?php esc_attr_e('Ziyaret edecek kurumun adını girin', 'school-form-plugin'); ?>"
                aria-describedby="<?php echo esc_attr($form_id); ?>_school_help"
                autocomplete="organization"
            >
            <div id="<?php echo esc_attr($form_id); ?>_school_help" class="field-help" style="display: none;">
                <?php _e('Ziyaret talebinde bulunan kurumun tam adını yazın (en az 2, en fazla 100 karakter)', 'school-form-plugin'); ?>
            </div>
        </div>
        
        <div class="school-form-field">
            <label for="<?php echo esc_attr($form_id); ?>_class_number">
                <?php _e('Grup / Sınıf Seviyesi', 'school-form-plugin'); ?> <span class="required">*</span>
            </label>
            <input 
                type="number" 
                id="<?php echo esc_attr($form_id); ?>_class_number"
                name="class_number" 
                required 
                min="1" 
                max="12"
                placeholder="<?php esc_attr_e('Ziyaret edecek öğrenci grubunun seviyesini girin', 'school-form-plugin'); ?>"
                aria-describedby="<?php echo esc_attr($form_id); ?>_class_help"
            >
            <div id="<?php echo esc_attr($form_id); ?>_class_help" class="field-help" style="display: none;">
                <?php _e('Öğrenci grubunun seviyesini yazın (ör. 10. sınıf)', 'school-form-plugin'); ?>
            </div>
        </div>
        
        <?php
        /**
         * Form alanları sonrası hook
         * 
         * @param array $atts Shortcode attributes
         * @param string $form_id Form ID
         */
        do_action('school_form_after_fields', $atts, $form_id);
        ?>
        
        <div class="school-form-submit-wrapper">
            <button type="submit" class="school-form-submit">
                <span class="submit-text"><?php echo esc_html($submit_text); ?></span>
                <span class="submit-loading" style="display: none;" aria-hidden="true">
                    <?php _e('Gönderiliyor...', 'school-form-plugin'); ?>
                </span>
            </button>
        </div>
        
        <?php
        /**
         * Form sonrası hook
         * 
         * @param array $atts Shortcode attributes
         * @param string $form_id Form ID
         */
        do_action('school_form_after_form', $atts, $form_id);
        ?>
    </form>
    
    <?php if (!empty($atts['show_info']) && $atts['show_info'] !== 'false'): ?>
        <div class="school-form-info">
            <p class="info-text">
                <small>
                    <?php _e('* Gerekli alanlar. Verileriniz güvenli bir şekilde saklanmaktadır.', 'school-form-plugin'); ?>
                </small>
            </p>
        </div>
    <?php endif; ?>
</div>

<style>
/* Inline critical CSS for better performance */
.school-form-container {
    position: relative;
}

.school-form-field .required {
    color: #d63638;
}

.school-form-field .field-help {
    font-size: 12px;
    color: #666;
    margin-top: 4px;
    padding: 4px 8px;
    background: #f9f9f9;
    border-radius: 3px;
    border-left: 3px solid #0073aa;
}

.school-form-submit-wrapper {
    text-align: center;
    margin-top: 20px;
}

.school-form-info {
    margin-top: 15px;
    text-align: center;
}

.school-form-info .info-text {
    margin: 0;
    color: #666;
}

/* Loading state */
.school-form-loading .submit-text {
    display: none;
}

.school-form-loading .submit-loading {
    display: inline !important;
}

/* Focus management */
.school-form input:focus + .field-help {
    display: block !important;
}

/* High contrast mode support */
@media (prefers-contrast: high) {
    .school-form-field .required {
        color: #000;
        font-weight: bold;
    }
    
    .school-form-field .field-help {
        border-left-width: 4px;
        background: #fff;
        border: 1px solid #000;
    }
}

/* Reduced motion support */
@media (prefers-reduced-motion: reduce) {
    .school-form * {
        animation-duration: 0.01ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: 0.01ms !important;
    }
}
</style>

<script>
// Inline critical JavaScript for better UX
(function() {
    'use strict';
    
    // Form ID'sini al
    const formId = '<?php echo esc_js($form_id); ?>';
    const form = document.getElementById(formId);
    
    if (!form) return;
    
    // Yardım metinlerini göster/gizle
    const inputs = form.querySelectorAll('input[type="text"], input[type="number"]');
    inputs.forEach(function(input) {
        const helpElement = document.getElementById(input.getAttribute('aria-describedby'));
        
        if (helpElement) {
            input.addEventListener('focus', function() {
                helpElement.style.display = 'block';
            });
            
            input.addEventListener('blur', function() {
                if (!input.value.trim()) {
                    helpElement.style.display = 'none';
                }
            });
        }
    });
    
    // Form gönderim durumunu yönet
    form.addEventListener('submit', function() {
        const container = form.closest('.school-form-container');
        container.classList.add('school-form-loading');
        
        const submitBtn = form.querySelector('.school-form-submit');
        if (submitBtn) {
            submitBtn.disabled = true;
        }
    });
    
    // Sayfa yüklendiğinde AJAX scriptinin yüklenmesini bekle
    document.addEventListener('DOMContentLoaded', function() {
        // jQuery ve AJAX script yüklendiyse form işlevselliğini başlat
        if (typeof jQuery !== 'undefined' && typeof schoolFormAjax !== 'undefined') {
            // AJAX script tarafından yönetilecek
            return;
        }
        
        // Fallback: AJAX yoksa normal form gönderimi
        console.log('School Form: AJAX not available, using standard form submission');
    });
})();
</script>

<?php
/**
 * Template sonrası hook
 * 
 * @param array $atts Shortcode attributes
 * @param string $form_id Form ID
 */
do_action('school_form_after_template', $atts, $form_id);
?>