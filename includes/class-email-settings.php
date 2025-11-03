<?php
/**
 * E-posta Ayarları Sınıfı
 * 
 * @package SchoolFormPlugin
 */

// Doğrudan erişimi engelle
if (!defined('ABSPATH')) {
    exit;
}

class SchoolForm_Email_Settings {
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->init_hooks();
    }
    
    /**
     * Hookları başlat
     */
    private function init_hooks() {
        add_action('admin_menu', array($this, 'add_settings_page'), 20);
        add_action('admin_init', array($this, 'register_settings'));
        add_action('wp_ajax_test_email', array($this, 'test_email'));
    }
    
    /**
     * Ayarlar sayfasını ekle
     */
    public function add_settings_page() {
        add_submenu_page(
            'school-forms',
            __('E-posta Ayarları', 'school-form-plugin'),
            __('E-posta Ayarları', 'school-form-plugin'),
            'manage_options',
            'school-email-settings',
            array($this, 'settings_page')
        );
    }
    
    /**
     * Ayarları kaydet
     */
    public function register_settings() {
        register_setting('school_email_settings', 'school_email_notifications_enabled');
        register_setting('school_email_settings', 'school_email_admin_notifications');
        register_setting('school_email_settings', 'school_email_reminder_enabled');
        register_setting('school_email_settings', 'school_email_from_name');
        register_setting('school_email_settings', 'school_email_from_email');
        register_setting('school_email_settings', 'school_email_admin_email');
    }
    
    /**
     * Ayarlar sayfası
     */
    public function settings_page() {
        if (isset($_POST['submit'])) {
            $this->save_settings();
        }
        
        $notifications_enabled = get_option('school_email_notifications_enabled', '1');
        $admin_notifications = get_option('school_email_admin_notifications', '1');
        $reminder_enabled = get_option('school_email_reminder_enabled', '1');
        $from_name = get_option('school_email_from_name', get_bloginfo('name'));
        $from_email = get_option('school_email_from_email', get_option('admin_email'));
        $admin_email = get_option('school_email_admin_email', get_option('admin_email'));
        ?>
        <div class="wrap">
            <h1><?php _e('E-posta Ayarları', 'school-form-plugin'); ?></h1>
            
            <?php if (isset($_GET['updated'])): ?>
                <div class="notice notice-success is-dismissible">
                    <p><?php _e('Ayarlar kaydedildi.', 'school-form-plugin'); ?></p>
                </div>
            <?php endif; ?>
            
            <form method="post" action="">
                <?php wp_nonce_field('school_email_settings'); ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php _e('E-posta Bildirimleri', 'school-form-plugin'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="school_email_notifications_enabled" value="1" <?php checked($notifications_enabled, '1'); ?>>
                                <?php _e('Durum değişikliği e-postalarını etkinleştir', 'school-form-plugin'); ?>
                            </label>
                            <p class="description"><?php _e('Randevu onaylandığında veya reddedildiğinde okullara e-posta gönderir.', 'school-form-plugin'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><?php _e('Admin Bildirimleri', 'school-form-plugin'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="school_email_admin_notifications" value="1" <?php checked($admin_notifications, '1'); ?>>
                                <?php _e('Yeni randevu taleplerinde admin\'e e-posta gönder', 'school-form-plugin'); ?>
                            </label>
                            <p class="description"><?php _e('Yeni randevu talebi geldiğinde yöneticiye bildirim e-postası gönderir.', 'school-form-plugin'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><?php _e('Hatırlatma E-postaları', 'school-form-plugin'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="school_email_reminder_enabled" value="1" <?php checked($reminder_enabled, '1'); ?>>
                                <?php _e('Randevu hatırlatma e-postalarını etkinleştir', 'school-form-plugin'); ?>
                            </label>
                            <p class="description"><?php _e('Randevu tarihinden önce okullara hatırlatma e-postası gönderir.', 'school-form-plugin'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><?php _e('Gönderen Adı', 'school-form-plugin'); ?></th>
                        <td>
                            <input type="text" name="school_email_from_name" value="<?php echo esc_attr($from_name); ?>" class="regular-text">
                            <p class="description"><?php _e('E-postaların gönderen adı olarak görünecek isim.', 'school-form-plugin'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><?php _e('Gönderen E-posta', 'school-form-plugin'); ?></th>
                        <td>
                            <input type="email" name="school_email_from_email" value="<?php echo esc_attr($from_email); ?>" class="regular-text">
                            <p class="description"><?php _e('E-postaların gönderen adresi olarak kullanılacak e-posta.', 'school-form-plugin'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><?php _e('Admin E-posta', 'school-form-plugin'); ?></th>
                        <td>
                            <input type="email" name="school_email_admin_email" value="<?php echo esc_attr($admin_email); ?>" class="regular-text">
                            <p class="description"><?php _e('Yeni randevu bildirimlerinin gönderileceği e-posta adresi.', 'school-form-plugin'); ?></p>
                        </td>
                    </tr>
                </table>
                
                <div style="margin-top: 20px;">
                    <h3><?php _e('E-posta Testi', 'school-form-plugin'); ?></h3>
                    <p><?php _e('E-posta ayarlarınızın çalışıp çalışmadığını test etmek için aşağıdaki butona tıklayın.', 'school-form-plugin'); ?></p>
                    <button type="button" id="test-email-btn" class="button button-secondary">
                        <?php _e('Test E-postası Gönder', 'school-form-plugin'); ?>
                    </button>
                    <div id="test-email-result" style="margin-top: 10px;"></div>
                </div>
                
                <?php submit_button(__('Ayarları Kaydet', 'school-form-plugin')); ?>
            </form>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            $('#test-email-btn').on('click', function() {
                var button = $(this);
                var result = $('#test-email-result');
                
                button.prop('disabled', true).text('<?php _e('Gönderiliyor...', 'school-form-plugin'); ?>');
                result.html('');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'test_email',
                        nonce: '<?php echo wp_create_nonce('test_email'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            result.html('<div class="notice notice-success"><p>' + response.data + '</p></div>');
                        } else {
                            result.html('<div class="notice notice-error"><p>' + response.data + '</p></div>');
                        }
                    },
                    error: function() {
                        result.html('<div class="notice notice-error"><p><?php _e('Test e-postası gönderilirken hata oluştu.', 'school-form-plugin'); ?></p></div>');
                    },
                    complete: function() {
                        button.prop('disabled', false).text('<?php _e('Test E-postası Gönder', 'school-form-plugin'); ?>');
                    }
                });
            });
        });
        </script>
        <?php
    }
    
    /**
     * Ayarları kaydet
     */
    private function save_settings() {
        if (!wp_verify_nonce($_POST['_wpnonce'], 'school_email_settings')) {
            wp_die(__('Güvenlik kontrolü başarısız.', 'school-form-plugin'));
        }
        
        update_option('school_email_notifications_enabled', isset($_POST['school_email_notifications_enabled']) ? '1' : '0');
        update_option('school_email_admin_notifications', isset($_POST['school_email_admin_notifications']) ? '1' : '0');
        update_option('school_email_reminder_enabled', isset($_POST['school_email_reminder_enabled']) ? '1' : '0');
        update_option('school_email_from_name', sanitize_text_field($_POST['school_email_from_name']));
        update_option('school_email_from_email', sanitize_email($_POST['school_email_from_email']));
        update_option('school_email_admin_email', sanitize_email($_POST['school_email_admin_email']));
        
        wp_redirect(add_query_arg('updated', '1', admin_url('admin.php?page=school-email-settings')));
        exit;
    }
    
    /**
     * Test e-postası gönder
     */
    public function test_email() {
        if (!wp_verify_nonce($_POST['nonce'], 'test_email')) {
            wp_send_json_error(__('Güvenlik kontrolü başarısız.', 'school-form-plugin'));
        }
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Yetkiniz bulunmuyor.', 'school-form-plugin'));
        }
        
        $admin_email = get_option('school_email_admin_email', get_option('admin_email'));
        $from_name = get_option('school_email_from_name', get_bloginfo('name'));
        $from_email = get_option('school_email_from_email', get_option('admin_email'));
        
        $subject = __('Test E-postası - Randevu Sistemi', 'school-form-plugin');
        $message = __('Bu bir test e-postasıdır. E-posta sisteminiz düzgün çalışıyor.', 'school-form-plugin') . '<br><br>';
        $message .= __('Gönderilme Zamanı:', 'school-form-plugin') . ' ' . date('d.m.Y H:i:s') . '<br>';
        $message .= __('Gönderen:', 'school-form-plugin') . ' ' . $from_name . ' (' . $from_email . ')';
        
        $headers = array();
        $headers[] = 'Content-Type: text/html; charset=UTF-8';
        $headers[] = 'From: ' . $from_name . ' <' . $from_email . '>';
        
        $result = wp_mail($admin_email, $subject, $message, $headers);
        
        if ($result) {
            wp_send_json_success(__('Test e-postası başarıyla gönderildi: ', 'school-form-plugin') . $admin_email);
        } else {
            wp_send_json_error(__('Test e-postası gönderilemedi. Lütfen e-posta ayarlarınızı kontrol edin.', 'school-form-plugin'));
        }
    }
}