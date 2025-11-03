<?php
/**
 * Frontend işlemleri sınıfı
 * 
 * @package SchoolFormPlugin
 */

// Doğrudan erişimi engelle
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Frontend form işlemlerini yöneten sınıf
 */
class SchoolForm_Frontend {
    
    /**
     * Veritabanı sınıfı
     */
    private $database;
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->database = new SchoolForm_Database();
        $this->init_hooks();
    }
    
    /**
     * Hookları başlat
     */
    private function init_hooks() {
        // Shortcode kaydet
        add_shortcode('school_form', array($this, 'display_form_shortcode'));
        add_shortcode('appointment_form', array($this, 'display_appointment_form_shortcode'));
        
        // AJAX işlemleri
        add_action('wp_ajax_submit_school_form', array($this, 'handle_form_submission'));
        add_action('wp_ajax_nopriv_submit_school_form', array($this, 'handle_form_submission'));
        
        // Randevu formu AJAX işlemleri
        add_action('wp_ajax_submit_appointment_form', array($this, 'handle_appointment_submission'));
        add_action('wp_ajax_nopriv_submit_appointment_form', array($this, 'handle_appointment_submission'));
        add_action('wp_ajax_get_districts', array($this, 'get_districts_ajax'));
        add_action('wp_ajax_nopriv_get_districts', array($this, 'get_districts_ajax'));
        add_action('wp_ajax_check_availability', array($this, 'check_availability_ajax'));
        add_action('wp_ajax_nopriv_check_availability', array($this, 'check_availability_ajax'));
        // Takvim durumları ve saat müsaitlikleri
        add_action('wp_ajax_get_calendar_statuses', array($this, 'get_calendar_statuses_ajax'));
        add_action('wp_ajax_nopriv_get_calendar_statuses', array($this, 'get_calendar_statuses_ajax'));
        add_action('wp_ajax_get_booked_times', array($this, 'get_booked_times_ajax'));
        add_action('wp_ajax_nopriv_get_booked_times', array($this, 'get_booked_times_ajax'));
        // Onaylı toplantı detayları
        add_action('wp_ajax_get_approved_appointment_details', array($this, 'get_approved_appointment_details_ajax'));
        add_action('wp_ajax_nopriv_get_approved_appointment_details', array($this, 'get_approved_appointment_details_ajax'));
        
        // Scripts ve styles
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
    }
    
    /**
     * Shortcode - formu görüntüle
     * 
     * @param array $atts Shortcode özellikleri
     * @return string Form HTML'i
     */
    public function display_form_shortcode($atts) {
        // Shortcode özelliklerini parse et
        $atts = shortcode_atts(array(
            'title' => __('Ziyaretçi Bilgi Formu', 'school-form-plugin'),
            'submit_text' => __('Bilgileri Gönder', 'school-form-plugin'),
            'show_title' => 'true',
            'css_class' => ''
        ), $atts, 'school_form');
        
        // Template dosyasını yükle
        ob_start();
        $template_path = SCHOOL_FORM_PATH . 'templates/form.php';
        
        if (file_exists($template_path)) {
            include $template_path;
        } else {
            // Fallback - inline form
            $this->render_inline_form($atts);
        }
        
        return ob_get_clean();
    }
    
    /**
     * Inline form render et (template yoksa)
     * 
     * @param array $atts Form özellikleri
     */
    private function render_inline_form($atts) {
        $css_class = !empty($atts['css_class']) ? ' ' . esc_attr($atts['css_class']) : '';
        ?>
        <div id="school-form-container" class="school-form-wrapper<?php echo $css_class; ?>">
            <?php if ($atts['show_title'] === 'true'): ?>
                <h3 class="form-title"><?php echo esc_html($atts['title']); ?></h3>
            <?php endif; ?>
            
            <form id="school-form" class="school-form" method="post">
                <?php wp_nonce_field('school_form_nonce', 'school_form_nonce_field'); ?>
                
                <div class="form-group">
                    <label for="school_name"><?php _e('Kuruluş / Okul Adı', 'school-form-plugin'); ?> <span class="required">*</span></label>
                    <input type="text" id="school_name" name="school_name" required maxlength="255" 
                           placeholder="<?php esc_attr_e('Ziyaret edecek kurumun adını giriniz', 'school-form-plugin'); ?>">
                </div>
                
                <div class="form-group">
                    <label for="class_number"><?php _e('Grup / Sınıf Seviyesi', 'school-form-plugin'); ?> <span class="required">*</span></label>
                    <input type="text" id="class_number" name="class_number" required maxlength="50"
                           placeholder="<?php esc_attr_e('Öğrenci grubunun seviyesini giriniz', 'school-form-plugin'); ?>">
                </div>
                
                <div class="form-group form-submit">
                    <button type="submit" class="submit-btn">
                        <span class="btn-text"><?php echo esc_html($atts['submit_text']); ?></span>
                        <span class="btn-loading" style="display: none;"><?php _e('Gönderiliyor...', 'school-form-plugin'); ?></span>
                    </button>
                </div>
            </form>
            
            <div id="form-message" class="form-message" style="display: none;"></div>
        </div>
        <?php
    }
    
    /**
     * Randevu formu shortcode - formu görüntüle
     * 
     * @param array $atts Shortcode özellikleri
     * @return string Form HTML'i
     */
    public function display_appointment_form_shortcode($atts) {
        // Shortcode özelliklerini parse et
        $atts = shortcode_atts(array(
            'title' => __('Üniversite Kampüs Ziyareti Randevu Formu', 'school-form-plugin'),
            'submit_text' => __('Kampüs Ziyareti Talep Et', 'school-form-plugin'),
            'show_title' => 'true',
            'css_class' => ''
        ), $atts, 'appointment_form');
        
        // Plugin ayarlarını al
        $settings = get_option('school_form_settings', array());
        
        // Template dosyasını yükle
        ob_start();
        $template_path = SCHOOL_FORM_PATH . 'templates/appointment-form.php';
        
        if (file_exists($template_path)) {
            include $template_path;
        } else {
            echo '<div class="error">Randevu formu şablonu bulunamadı.</div>';
        }
        
        return ob_get_clean();
    }
    
    /**
     * Randevu formu gönderme işlemi
     */
    public function handle_appointment_submission() {
        // Nonce kontrolü
        if (!wp_verify_nonce($_POST['appointment_form_nonce'], 'appointment_form_submit')) {
            wp_send_json_error(__('Güvenlik kontrolü başarısız.', 'school-form-plugin'));
        }
        
        // Verileri al ve doğrula
        $data = array(
            'visit_date' => sanitize_text_field($_POST['visit_date'] ?? ''),
            'visit_time' => sanitize_text_field($_POST['visit_time'] ?? ''),
            'school_name' => sanitize_text_field($_POST['school_name'] ?? ''),
            'principal_name' => sanitize_text_field($_POST['principal_name'] ?? ''),
            'province' => sanitize_text_field($_POST['province'] ?? ''),
            'district' => sanitize_text_field($_POST['district'] ?? ''),
            'contact_teacher' => sanitize_text_field($_POST['contact_teacher'] ?? ''),
            'contact_phone' => sanitize_text_field($_POST['contact_phone'] ?? ''),
            'contact_email' => sanitize_email($_POST['contact_email'] ?? ''),
            'student_count' => sanitize_text_field($_POST['student_count'] ?? ''),
            'grade_level' => sanitize_text_field($_POST['grade_level'] ?? ''),
            'special_requests' => sanitize_textarea_field($_POST['special_requests'] ?? ''),
            'kvkk_consent' => isset($_POST['kvkk_consent']) ? 1 : 0
        );
        
        // Validasyon
        $errors = $this->validate_appointment_data($data);
        
        // Hata varsa döndür
        if (!empty($errors)) {
            wp_send_json_error(implode('<br>', $errors));
        }
        
        // Tarih ve saat müsaitlik kontrolü
        if (!$this->check_appointment_availability($data['visit_date'], $data['visit_time'])) {
            wp_send_json_error(__('Seçilen tarih ve saat müsait değil. Lütfen başka bir zaman seçin.', 'school-form-plugin'));
        }
        
        // IP adresini al
        $data['ip_address'] = $this->get_user_ip();
        $data['status'] = 'pending';
        $data['submission_date'] = current_time('mysql');
        
        // Veritabanına kaydet
        $result = $this->database->save_appointment_request($data);
        
        if ($result !== false) {
            // Yeni randevu hook'u - e-posta bildirimi için
            do_action('school_form_new_appointment', $result);
            
            // Başarılı kayıt hook'u
            do_action('appointment_form_submission_success', $data);
            
            wp_send_json_success(__('Randevu talebiniz başarıyla gönderildi! En kısa sürede size dönüş yapılacaktır.', 'school-form-plugin'));
        } else {
            // Hata hook'u
            do_action('appointment_form_submission_error', $data);
            
            wp_send_json_error(__('Randevu talebi gönderilirken bir hata oluştu. Lütfen tekrar deneyin.', 'school-form-plugin'));
        }
    }
    
    /**
     * Randevu verilerini doğrula
     * 
     * @param array $data Form verileri
     * @return array Hata mesajları
     */
    private function validate_appointment_data($data) {
        $errors = array();
        
        // Zorunlu alanlar
        $required_fields = array(
            'visit_date' => 'Ziyaret tarihi',
            'visit_time' => 'Ziyaret saati',
            'school_name' => 'Okul adı',
            'principal_name' => 'Okul müdürü',
            'province' => 'İl',
            'district' => 'İlçe',
            'contact_teacher' => 'İletişim kurulacak öğretmen',
            'contact_phone' => 'Telefon numarası',
            'contact_email' => 'E-posta adresi',
            'student_count' => 'Öğrenci sayısı',
            'grade_level' => 'Öğrenci sınıf grubu'
        );
        
        foreach ($required_fields as $field => $label) {
            if (empty($data[$field])) {
                $errors[] = sprintf(__('%s alanı zorunludur.', 'school-form-plugin'), $label);
            }
        }
        
        // KVKK onayı kontrolü
        if (!$data['kvkk_consent']) {
            $errors[] = __('Kişisel verilerin işlenmesi onayı zorunludur.', 'school-form-plugin');
        }
        
        // E-posta formatı kontrolü
        if (!empty($data['contact_email']) && !is_email($data['contact_email'])) {
            $errors[] = __('Geçerli bir e-posta adresi girin.', 'school-form-plugin');
        }
        
        // Tarih formatı kontrolü
        if (!empty($data['visit_date'])) {
            $date = DateTime::createFromFormat('Y-m-d', $data['visit_date']);
            if (!$date || $date->format('Y-m-d') !== $data['visit_date']) {
                $errors[] = __('Geçerli bir tarih seçin.', 'school-form-plugin');
            } else {
                // Geçmiş tarih kontrolü (sadece gün bazında karşılaştır)
                // Not: $date, Y-m-d formatından oluşturulduğu için saat 00:00:00'a ayarlanmış olur.
                // Bugünün tarihini de 00:00:00'a çekerek "bugün" seçimini engellememiş oluruz.
                // WordPress site saat dilimini dikkate al
                $today = new DateTime('now', wp_timezone());
                $today->setTime(0, 0, 0);
                if ($date < $today) {
                    $errors[] = __('Geçmiş bir tarih seçemezsiniz.', 'school-form-plugin');
                }
                
                // Salı/Perşembe kontrolü
                $day_of_week = $date->format('N'); // 1=Pazartesi, 7=Pazar
                if ($day_of_week != 2 && $day_of_week != 4) { // 2=Salı, 4=Perşembe
                    $errors[] = __('Randevular sadece Salı ve Perşembe günleri verilebilir.', 'school-form-plugin');
                }
            }
        }

        // Saat aralığı kontrolü (yalnızca 10:00 - 12:00 ve 14:00 - 16:00)
        if (!empty($data['visit_time'])) {
            $allowed_times = array('10:00 - 12:00', '14:00 - 16:00');
            if (!in_array($data['visit_time'], $allowed_times, true)) {
                $errors[] = __('Sadece 10:00 - 12:00 ve 14:00 - 16:00 saat aralıkları seçilebilir.', 'school-form-plugin');
            }
        }
        
        // Öğrenci sayısı - sayı kontrolü
        if (!empty($data['student_count'])) {
            if (!is_numeric($data['student_count']) || intval($data['student_count']) < 1) {
                $errors[] = __('Öğrenci sayısı 1 veya daha büyük bir sayı olmalıdır.', 'school-form-plugin');
            }
        }

        // Sınıf grubu kontrolü (yalnızca 10, 11, 12)
        if (!empty($data['grade_level'])) {
            $allowed_grades = array('10', '11', '12');
            if (!in_array($data['grade_level'], $allowed_grades, true)) {
                $errors[] = __('Geçerli bir sınıf grubu seçin (10, 11 veya 12).', 'school-form-plugin');
            }
        }

        // Telefon numarası formatı (basit kontrol)
        if (!empty($data['contact_phone'])) {
            $phone = preg_replace('/[^0-9]/', '', $data['contact_phone']);
            if (strlen($phone) < 10) {
                $errors[] = __('Geçerli bir telefon numarası girin.', 'school-form-plugin');
            }
        }
        
        return $errors;
    }
    
    /**
     * Randevu müsaitlik kontrolü
     * 
     * @param string $date Tarih (Y-m-d)
     * @param string $time Saat (H:i)
     * @return bool Müsait mi?
     */
    private function check_appointment_availability($date, $time) {
        return $this->database->check_appointment_availability($date, $time);
    }
    
    /**
     * İlçeleri AJAX ile getir
     */
    public function get_districts_ajax() {
        // Nonce kontrolü
        if (!wp_verify_nonce($_POST['nonce'], 'appointment_ajax_nonce')) {
            wp_send_json_error(__('Güvenlik kontrolü başarısız.', 'school-form-plugin'));
        }
        
        $province_code = sanitize_text_field($_POST['province'] ?? '');
        
        if (empty($province_code)) {
            wp_send_json_error(__('İl kodu gerekli.', 'school-form-plugin'));
        }
        
        $districts = SchoolForm_LocationData::get_districts_by_province($province_code);
        
        if ($districts) {
            wp_send_json_success($districts);
        } else {
            wp_send_json_error(__('İlçeler bulunamadı.', 'school-form-plugin'));
        }
    }
    
    /**
     * Tarih müsaitlik kontrolü AJAX
     */
    public function check_availability_ajax() {
        // Nonce kontrolü
        if (!wp_verify_nonce($_POST['nonce'], 'appointment_ajax_nonce')) {
            wp_send_json_error(__('Güvenlik kontrolü başarısız.', 'school-form-plugin'));
        }
        
        $date = sanitize_text_field($_POST['date'] ?? '');
        $time = sanitize_text_field($_POST['time'] ?? '');
        
        if (empty($date) || empty($time)) {
            wp_send_json_error(__('Tarih ve saat gerekli.', 'school-form-plugin'));
        }
        
        $available = $this->check_appointment_availability($date, $time);
        
        wp_send_json_success(array('available' => $available));
    }

    /**
     * Belirli bir ay için takvim durumlarını getir (pending/approved günler ve kapalı günler)
     */
    public function get_calendar_statuses_ajax() {
        // Nonce kontrolü
        if (!wp_verify_nonce($_POST['nonce'], 'appointment_ajax_nonce')) {
            wp_send_json_error(__('Güvenlik kontrolü başarısız.', 'school-form-plugin'));
        }

        $year = isset($_POST['year']) ? intval($_POST['year']) : 0;
        $month = isset($_POST['month']) ? intval($_POST['month']) : 0; // 1-12

        if ($year <= 0 || $month <= 0 || $month > 12) {
            wp_send_json_error(__('Geçersiz yıl/ay değeri.', 'school-form-plugin'));
        }

        $statuses = $this->database->get_calendar_statuses_by_month($year, $month);
        $closed_days = $this->database->get_closed_days_by_month($year, $month);
        wp_send_json_success(array('statuses' => $statuses, 'closed_days' => $closed_days));
    }

    /**
     * Seçilen tarihte dolu olan saatleri getir
     */
    public function get_booked_times_ajax() {
        // Nonce kontrolü
        if (!wp_verify_nonce($_POST['nonce'], 'appointment_ajax_nonce')) {
            wp_send_json_error(__('Güvenlik kontrolü başarısız.', 'school-form-plugin'));
        }

        $date = sanitize_text_field($_POST['date'] ?? '');
        if (empty($date)) {
            wp_send_json_error(__('Tarih gerekli.', 'school-form-plugin'));
        }

        $times = $this->database->get_booked_times_by_date($date);
        wp_send_json_success($times);
    }
    
    /**
     * Onaylı toplantı detaylarını getir
     */
    public function get_approved_appointment_details_ajax() {
        // Nonce kontrolü
        if (!wp_verify_nonce($_POST['nonce'], 'appointment_ajax_nonce')) {
            wp_send_json_error(__('Güvenlik kontrolü başarısız.', 'school-form-plugin'));
        }

        $date = sanitize_text_field($_POST['date'] ?? '');
        if (empty($date)) {
            wp_send_json_error(__('Tarih gerekli.', 'school-form-plugin'));
        }

        // Onaylı toplantı detaylarını getir
        $appointment = $this->database->get_approved_appointment_by_date($date);
        
        if (!$appointment) {
            wp_send_json_error(__('Bu tarihte onaylı toplantı bulunamadı.', 'school-form-plugin'));
        }

        wp_send_json_success($appointment);
    }
    
    /**
     * Form gönderme işlemi
     */
    public function handle_form_submission() {
        // Nonce kontrolü
        if (!wp_verify_nonce($_POST['school_form_nonce_field'], 'school_form_nonce')) {
            wp_send_json_error(__('Güvenlik kontrolü başarısız.', 'school-form-plugin'));
        }
        
        // Verileri al ve doğrula
        $school_name = isset($_POST['school_name']) ? trim($_POST['school_name']) : '';
        $class_number = isset($_POST['class_number']) ? trim($_POST['class_number']) : '';
        
        // Validasyon
        $errors = array();
        
        if (empty($school_name)) {
            $errors[] = __('Okul adı gereklidir.', 'school-form-plugin');
        } elseif (strlen($school_name) > 255) {
            $errors[] = __('Okul adı çok uzun.', 'school-form-plugin');
        }
        
        if (empty($class_number)) {
            $errors[] = __('Sınıf numarası gereklidir.', 'school-form-plugin');
        } elseif (strlen($class_number) > 50) {
            $errors[] = __('Sınıf numarası çok uzun.', 'school-form-plugin');
        }
        
        // Hata varsa döndür
        if (!empty($errors)) {
            wp_send_json_error(implode(' ', $errors));
        }
        
        // IP adresini al
        $ip_address = $this->get_user_ip();
        
        // Veritabanına kaydet
        $result = $this->database->insert_form_data($school_name, $class_number, $ip_address);
        
        if ($result !== false) {
            // Başarılı kayıt hook'u
            do_action('school_form_submission_success', array(
                'school_name' => $school_name,
                'class_number' => $class_number,
                'ip_address' => $ip_address
            ));
            
            wp_send_json_success(__('Form başarıyla gönderildi! Teşekkür ederiz.', 'school-form-plugin'));
        } else {
            // Hata hook'u
            do_action('school_form_submission_error', array(
                'school_name' => $school_name,
                'class_number' => $class_number,
                'error' => 'Database insert failed'
            ));
            
            wp_send_json_error(__('Form gönderilirken bir hata oluştu. Lütfen tekrar deneyin.', 'school-form-plugin'));
        }
    }
    
    /**
     * Kullanıcının IP adresini al
     * 
     * @return string IP adresi
     */
    private function get_user_ip() {
        $ip_keys = array('HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR');
        
        foreach ($ip_keys as $key) {
            if (array_key_exists($key, $_SERVER) === true) {
                foreach (explode(',', $_SERVER[$key]) as $ip) {
                    $ip = trim($ip);
                    
                    if (filter_var($ip, FILTER_VALIDATE_IP, 
                        FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                        return $ip;
                    }
                }
            }
        }
        
        return isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
    }
    
    /**
     * Frontend scriptlerini yükle
     */
    public function enqueue_scripts() {
        // CSS dosyasını yükle
        wp_enqueue_style(
            'school-form-frontend-style',
            SCHOOL_FORM_URL . 'assets/css/frontend.css',
            array(),
            SCHOOL_FORM_VERSION
        );
        // Durum renklendirme için override CSS (frontend.css'den sonra yüklenir)
        wp_enqueue_style(
            'school-form-frontend-status',
            SCHOOL_FORM_URL . 'assets/css/status-overrides.css',
            array('school-form-frontend-style'),
            SCHOOL_FORM_VERSION
        );
        
        // JavaScript dosyasını yükle
        wp_enqueue_script(
            'school-form-frontend-script',
            SCHOOL_FORM_URL . 'assets/js/frontend.js',
            array('jquery'),
            SCHOOL_FORM_VERSION,
            true
        );
        
        // AJAX URL'sini JavaScript'e aktar
        wp_localize_script('school-form-frontend-script', 'schoolFormAjax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('school_form_nonce'),
            'messages' => array(
                'loading' => __('Gönderiliyor...', 'school-form-plugin'),
                'error' => __('Bir hata oluştu.', 'school-form-plugin'),
                'required' => __('Bu alan gereklidir.', 'school-form-plugin'),
                'success' => __('Form başarıyla gönderildi!', 'school-form-plugin')
            )
        ));
        
        // Randevu formu için ek veriler
        wp_localize_script('school-form-frontend-script', 'appointmentFormData', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('appointment_ajax_nonce'),
            'currentDate' => date('Y-m-d'),
            'currentMonth' => (int) date('n'),
            'currentYear' => (int) date('Y'),
            'timeSlots' => array(
                '10:00 - 12:00' => '10:00 - 12:00',
                '14:00 - 16:00' => '14:00 - 16:00'
            ),
            'messages' => array(
                'selectDateTime' => __('Lütfen tarih ve saat seçin', 'school-form-plugin'),
                'dateSelected' => __('Seçilen tarih: ', 'school-form-plugin'),
                'timeSelected' => __('Seçilen saat: ', 'school-form-plugin'),
                'formSubmitting' => __('Form gönderiliyor...', 'school-form-plugin'),
                'formSuccess' => __('Randevu talebiniz başarıyla gönderildi!', 'school-form-plugin'),
                'formError' => __('Bir hata oluştu. Lütfen tekrar deneyin.', 'school-form-plugin'),
                'validationError' => __('Lütfen tüm zorunlu alanları doldurun.', 'school-form-plugin')
            )
        ));
    }
}