<?php
/**
 * Üniversite Kampüs Ziyaret Randevusu Başlatma
 * 
 * @package UniversiteKampusZiyaret
 */

// Doğrudan erişimi engelle
if (!defined('ABSPATH')) {
    exit;
}

// Plugin sabitleri
if (!defined('SCHOOL_FORM_VERSION')) {
    define('SCHOOL_FORM_VERSION', '2.0.0');
}
if (!defined('SCHOOL_FORM_PATH')) {
    define('SCHOOL_FORM_PATH', plugin_dir_path(__FILE__));
}
if (!defined('SCHOOL_FORM_URL')) {
    define('SCHOOL_FORM_URL', plugin_dir_url(__FILE__));
}
if (!defined('SCHOOL_FORM_BASENAME')) {
    define('SCHOOL_FORM_BASENAME', plugin_basename(__FILE__));
}

/**
 * Ana eklenti başlatıcı sınıfı
 */
class SchoolForm_Init {
    
    /**
     * Singleton instance
     */
    private static $instance = null;
    
    /**
     * Plugin loader
     */
    private $loader;
    
    /**
     * Singleton pattern - tek instance döndür
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor - eklentiyi başlat
     */
    private function __construct() {
        // Eklenti yüklendiğinde çalışacak hooklar
        add_action('plugins_loaded', array($this, 'init'));
        
        // Aktivasyon ve deaktivasyon hookları
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }
    
    /**
     * Eklentiyi başlat
     */
    public function init() {
        // Dil dosyalarını yükle
        load_plugin_textdomain('school-form-plugin', false, dirname(plugin_basename(__FILE__)) . '/languages');
        
        // Plugin loader'ı başlat
        require_once SCHOOL_FORM_PATH . 'includes/class-plugin-loader.php';
        $this->loader = new SchoolForm_Plugin_Loader();
    }
    
    /**
     * Eklenti aktivasyonu
     */
    public function activate() {
        // Veritabanı tablosunu oluştur
        require_once SCHOOL_FORM_PATH . 'includes/class-database.php';
        $database = new SchoolForm_Database();
        $database->create_table();
        
        // Tablo oluşturma sonrası doğrulama ve durum kaydı
        $db_ready = $database->table_exists();
        update_option('school_form_db_ready', $db_ready ? '1' : '0');
        if (!$db_ready) {
            // İleride teşhis için kısa bir log seçeneği
            update_option('school_form_db_last_error', __('Tablo oluşturma başarısız oldu veya doğrulanamadı.', 'school-form-plugin'));
        } else {
            delete_option('school_form_db_last_error');
        }
        
        // Varsayılan seçenekleri ekle
        add_option('school_form_version', SCHOOL_FORM_VERSION);
        
        // E-posta ayarları varsayılan değerleri
        add_option('school_email_notifications_enabled', '1');
        add_option('school_email_admin_notifications', '1');
        add_option('school_email_reminder_enabled', '1');
        add_option('school_email_from_name', get_bloginfo('name'));
        add_option('school_email_from_email', get_option('admin_email'));
        add_option('school_email_admin_email', get_option('admin_email'));
        
        // Flush rewrite rules
        flush_rewrite_rules();
    }
    
    /**
     * Eklenti deaktivasyonu
     */
    public function deactivate() {
        // E-posta cron job'larını temizle
        wp_clear_scheduled_hook('school_form_daily_reminders');
        
        // Flush rewrite rules
        flush_rewrite_rules();
    }
    
    /**
     * Plugin loader'ı getir
     */
    public function get_loader() {
        return $this->loader;
    }
}

// Eklentiyi başlat
SchoolForm_Init::get_instance();

// Uninstall hook - eklenti silindiğinde çalışır
register_uninstall_hook(__FILE__, 'school_form_uninstall');

function school_form_uninstall() {
    global $wpdb;
    
    // Tabloları sil
    $table_name = $wpdb->prefix . 'school_forms';
    $appointments_table = $wpdb->prefix . 'school_appointments';
    $new_appointments_table = $wpdb->prefix . 'appointment_requests';
    
    $wpdb->query("DROP TABLE IF EXISTS $table_name");
    $wpdb->query("DROP TABLE IF EXISTS $appointments_table");
    $wpdb->query("DROP TABLE IF EXISTS $new_appointments_table");
    
    // Seçenekleri sil
    delete_option('school_form_version');
    delete_option('school_email_notifications_enabled');
    delete_option('school_email_admin_notifications');
    delete_option('school_email_reminder_enabled');
    delete_option('school_email_from_name');
    delete_option('school_email_from_email');
    delete_option('school_email_admin_email');
    delete_option('school_form_db_ready');
    delete_option('school_form_db_last_error');
    
    // Cron job'ları temizle
    wp_clear_scheduled_hook('school_form_daily_reminders');
}
