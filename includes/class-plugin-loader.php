<?php
/**
 * Plugin Loader Sınıfı
 * Tüm sınıfları yükler ve koordine eder
 * 
 * @package SchoolFormPlugin
 */

// Doğrudan erişimi engelle
if (!defined('ABSPATH')) {
    exit;
}

class SchoolForm_Plugin_Loader {
    
    /**
     * Sınıf örnekleri
     */
    private $database;
    private $frontend;
    private $admin;
    private $email;
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->load_dependencies();
        $this->init_classes();
        $this->init_hooks();
    }
    
    /**
     * Bağımlılıkları yükle
     */
    private function load_dependencies() {
        require_once SCHOOL_FORM_PATH . 'includes/class-database.php';
        require_once SCHOOL_FORM_PATH . 'includes/class-frontend.php';
        require_once SCHOOL_FORM_PATH . 'includes/class-admin.php';
        require_once SCHOOL_FORM_PATH . 'includes/class-email.php';
        require_once SCHOOL_FORM_PATH . 'includes/class-email-settings.php';
        require_once SCHOOL_FORM_PATH . 'includes/class-location-data.php';
    }
    
    /**
     * Sınıfları başlat
     */
    private function init_classes() {
        $this->database = new SchoolForm_Database();
        $this->frontend = new SchoolForm_Frontend();
        $this->admin = new SchoolForm_Admin();
        $this->email = new SchoolForm_Email();
        
        // E-posta ayarları sınıfını başlat
        new SchoolForm_Email_Settings();
    }
    
    /**
     * Hookları başlat
     */
    private function init_hooks() {
        // Randevu durumu değiştiğinde e-posta gönder
        add_action('school_form_appointment_status_changed', array($this, 'trigger_status_email'), 10, 3);
        
        // Yeni randevu oluşturulduğunda admin'e bildir
        add_action('school_form_new_appointment', array($this, 'trigger_admin_notification'), 10, 1);
    }
    
    /**
     * Durum değişikliği e-postasını tetikle
     */
    public function trigger_status_email($appointment_id, $old_status, $new_status) {
        if ($this->email) {
            $this->email->send_status_notification($appointment_id, $old_status, $new_status);
        }
    }
    
    /**
     * Admin bildirimini tetikle
     */
    public function trigger_admin_notification($appointment_id) {
        if ($this->email) {
            $this->email->send_admin_notification($appointment_id);
        }
    }
    
    /**
     * Database sınıfını getir
     */
    public function get_database() {
        return $this->database;
    }
    
    /**
     * Frontend sınıfını getir
     */
    public function get_frontend() {
        return $this->frontend;
    }
    
    /**
     * Admin sınıfını getir
     */
    public function get_admin() {
        return $this->admin;
    }
    
    /**
     * Email sınıfını getir
     */
    public function get_email() {
        return $this->email;
    }
}