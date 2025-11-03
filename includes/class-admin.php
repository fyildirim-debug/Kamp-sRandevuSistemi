<?php
/**
 * Admin paneli işlemleri sınıfı
 * 
 * @package SchoolFormPlugin
 */

// Doğrudan erişimi engelle
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Admin paneli işlemlerini yöneten sınıf
 */
class SchoolForm_Admin {
    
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
        // Admin menüsü
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_menu', array($this, 'cleanup_admin_menus'), 999);
        
        // Admin scripts ve styles
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        
        // AJAX işlemleri
        add_action('wp_ajax_delete_school_form_entry', array($this, 'delete_entry'));
        add_action('wp_ajax_export_school_forms', array($this, 'export_data'));
        add_action('wp_ajax_get_entry_details', array($this, 'get_entry_details_ajax'));
        
        // Randevu AJAX işlemleri
        add_action('wp_ajax_update_appointment_status', array($this, 'update_appointment_status'));
        add_action('wp_ajax_delete_appointment', array($this, 'delete_appointment'));
        add_action('wp_ajax_export_appointments', array($this, 'export_appointments'));
        add_action('wp_ajax_get_appointment_details', array($this, 'get_appointment_details_ajax'));
        add_action('wp_ajax_toggle_day_status', array($this, 'toggle_day_status'));
        add_action('wp_ajax_get_admin_calendar_data', array($this, 'get_admin_calendar_data'));
        add_action('wp_ajax_get_day_participants', array($this, 'get_day_participants'));
        add_action('admin_post_school_form_download_visit_doc', array($this, 'download_visit_doc'));
        
        // Veritabanı işlemleri
        add_action('wp_ajax_create_database_table', array($this, 'create_database_table'));
    }
    
    /**
     * Admin menüsü ekle
     */
    public function add_admin_menu() {
        $hook = add_menu_page(
            __('Okul Formları', 'school-form-plugin'),
            __('Okul Formları', 'school-form-plugin'),
            'manage_options',
            'school-forms',
            array($this, 'admin_page'),
            'dashicons-forms',
            30
        );
        add_action("load-$hook", array($this, 'process_admin_actions'));

        // Alt menü - Randevular
        add_submenu_page(
            'school-forms',
            __('Randevular', 'school-form-plugin'),
            __('Randevular', 'school-form-plugin'),
            'manage_options',
            'school-appointments',
            array($this, 'appointments_page')
        );

        // Alt menü - Takvim
        add_submenu_page(
            'school-forms',
            __('Takvim', 'school-form-plugin'),
            __('Takvim', 'school-form-plugin'),
            'manage_options',
            'school-calendar',
            array($this, 'calendar_page')
        );

        // Alt menü - ayarlar
        if (false) {
            add_submenu_page(
                'school-forms',
                __('Ayarlar', 'school-form-plugin'),
                __('Ayarlar', 'school-form-plugin'),
                'manage_options',
                'school-forms-settings',
                array($this, 'settings_page')
            );
        }
    }

    /**
     * Ana admin sayfası
     */
    public function admin_page() {
        wp_safe_redirect(admin_url('admin.php?page=school-appointments'));
        exit;
    }

    /**
     * Admin aksiyonlarını işle
     */
    public function process_admin_actions() {
        if (!isset($_GET['page']) || $_GET['page'] !== 'school-forms') {
            return;
        }

        if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
            $this->handle_delete_action();
        }
    }
    
    /**
     * Silme işlemini handle et
     */
    private function handle_delete_action() {
        $id = intval($_GET['id']);
        
        if (!wp_verify_nonce($_GET['_wpnonce'], 'delete_entry_' . $id)) {
            wp_die(__('Güvenlik kontrolü başarısız.', 'school-form-plugin'));
        }

        if ($this->database->delete_form_data($id)) {
            wp_safe_redirect(add_query_arg(array('deleted' => '1'), admin_url('admin.php?page=school-forms')));
            exit;
        }
    }

    /**
     * AJAX ile kayıt sil
     */
    public function delete_entry() {
        if (!wp_verify_nonce($_POST['nonce'], 'school_form_admin')) {
            wp_send_json_error(__('Güvenlik kontrolü başarısız.', 'school-form-plugin'));
        }
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Yetkiniz bulunmuyor.', 'school-form-plugin'));
        }
        
        $id = intval($_POST['id']);
        
        if ($this->database->delete_form_data($id)) {
            wp_send_json_success(__('Kayıt silindi.', 'school-form-plugin'));
        } else {
            wp_send_json_error(__('Kayıt silinemedi.', 'school-form-plugin'));
        }
    }
    
    /**
     * CSV export
     */
    public function export_data() {
        if (!wp_verify_nonce($_POST['nonce'], 'school_form_admin')) {
            wp_die(__('Güvenlik kontrolü başarısız.', 'school-form-plugin'));
        }
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Yetkiniz bulunmuyor.', 'school-form-plugin'));
        }
        
        $data = $this->database->get_form_data(999999, 0); // Tüm verileri al
        
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=okul-formlari-' . date('Y-m-d') . '.csv');
        
        $output = fopen('php://output', 'w');
        
        // UTF-8 BOM ekle
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // Başlıkları yaz
        fputcsv($output, array('ID', 'Okul Adı', 'Sınıf Numarası', 'Gönderim Tarihi', 'IP Adresi'));
        
        // Verileri yaz
        foreach ($data as $row) {
            fputcsv($output, array(
                $row->id,
                $row->school_name,
                $row->class_number,
                $row->submission_date,
                $row->ip_address
            ));
        }
        
        fclose($output);
        exit;
    }
    
    /**
     * Admin scriptlerini yükle
     */
    public function enqueue_admin_scripts($hook) {
        if (strpos($hook, 'school-forms') === false) {
            return;
        }
        
        wp_enqueue_script('jquery');

        // Admin CSS
        wp_enqueue_style(
            'school-form-admin-style',
            SCHOOL_FORM_URL . 'assets/css/admin.css',
            array(),
            SCHOOL_FORM_VERSION
        );

        // Admin JS
        wp_enqueue_script(
            'school-form-admin-script',
            SCHOOL_FORM_URL . 'assets/js/admin.js',
            array('jquery'),
            SCHOOL_FORM_VERSION,
            true
        );

        // Nonce ve AJAX URL bilgisini JS'e aktar
        wp_localize_script('school-form-admin-script', 'schoolFormAdmin', array(
            'nonce'   => wp_create_nonce('school_form_admin'),
            'ajaxUrl' => admin_url('admin-ajax.php')
        ));
        
        // Admin JavaScript
        wp_add_inline_script('jquery', '
            jQuery(document).ready(function($) {
                // CSV Export
                $("#export-data").on("click", function() {
                    var form = $("<form>", {
                        method: "POST",
                        action: ajaxurl
                    });
                    
                    form.append($("<input>", {
                        type: "hidden",
                        name: "action",
                        value: "export_school_forms"
                    }));
                    
                    form.append($("<input>", {
                        type: "hidden",
                        name: "nonce",
                        value: "' . wp_create_nonce('school_form_admin') . '"
                    }));
                    
                    $("body").append(form);
                    form.submit();
                    form.remove();
                });
                
                // Veritabanı Tablosu Oluşturma
                $("#create-table-btn").on("click", function() {
                    var button = $(this);
                    var originalText = button.text();
                    
                    button.prop("disabled", true).text("' . __('Oluşturuluyor...', 'school-form-plugin') . '");
                    
                    $.ajax({
                        url: ajaxurl,
                        type: "POST",
                        data: {
                            action: "create_database_table",
                            nonce: "' . wp_create_nonce('create_table_nonce') . '"
                        },
                        success: function(response) {
                            if (response.success) {
                                alert("' . __('Veritabanı tablosu başarıyla oluşturuldu. Sayfa yenileniyor...', 'school-form-plugin') . '");
                                location.reload();
                            } else {
                                alert("' . __('Hata:', 'school-form-plugin') . ' " + response.data);
                                button.prop("disabled", false).text(originalText);
                            }
                        },
                        error: function() {
                            alert("' . __('Bir hata oluştu. Lütfen tekrar deneyin.', 'school-form-plugin') . '");
                            button.prop("disabled", false).text(originalText);
                        }
                    });
                });
            });
        ');
    }
    
    /**
     * Randevular sayfası
     */
    public function appointments_page() {
        $db_ready = $this->database->table_exists();
        $message = isset($_GET['message']) ? sanitize_text_field(wp_unslash($_GET['message'])) : '';
        $error = isset($_GET['error']) ? sanitize_text_field(wp_unslash($_GET['error'])) : '';
        // Durum güncelleme işlemi
        if (isset($_GET['action']) && $_GET['action'] === 'update_status' && isset($_GET['id']) && isset($_GET['status'])) {
            $this->handle_status_update();
        }
        
        // Silme işlemi
        if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
            $this->handle_appointment_delete();
        }
        
        // Filtreleme parametreleri
        $status_filter = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : '';
        $date_filter = isset($_GET['date']) ? sanitize_text_field($_GET['date']) : '';
        $search = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';
        
        // Sayfalama için değişkenler
        $per_page = 20;
        $current_page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
        $offset = ($current_page - 1) * $per_page;
        
        // Veri çekme
        if ($db_ready) {
            $appointments = $this->database->get_appointments($per_page, $offset, $status_filter, $date_filter, $search);
            $total_items = $this->database->get_appointments_count($status_filter, $date_filter, $search);
        } else {
            $appointments = array();
            $total_items = 0;
        }
        $total_pages = ceil($total_items / $per_page);
        $stats = $this->database->get_statistics();
        $upcoming_appointments = $this->database->get_upcoming_appointments(5);
        $recent_approved = $this->database->get_recent_approved_appointments(5);
        $top_provinces = $this->database->get_top_provinces(5);
        
        // Template dosyasını yükle
        $template_path = SCHOOL_FORM_PATH . 'templates/admin-appointments.php';
        
        if (file_exists($template_path)) {
            // Üstte veritabanı uyarısı
            if (!$db_ready) {
                echo '<div class="notice notice-warning"><p>' . __('Veritabanı tablosu bulunamadı. Lütfen tabloyu oluşturun.', 'school-form-plugin') . '</p><p><button type="button" id="create-table-btn" class="button button-primary">' . __('Veritabanı Tablosunu Oluştur', 'school-form-plugin') . '</button></p></div>';
            }
            include $template_path;
        } else {
            // Fallback - inline appointments page
            $this->render_inline_appointments_page(
                $appointments,
                $total_items,
                $total_pages,
                $current_page,
                $status_filter,
                $date_filter,
                $search,
                $stats,
                $upcoming_appointments,
                $recent_approved,
                $top_provinces,
                $message,
                $error,
                $db_ready
            );
        }
    }
    
    /**
     * Inline randevular sayfası render et
     */
    private function render_inline_appointments_page($appointments, $total_items, $total_pages, $current_page, $status_filter, $date_filter, $search, $stats, $upcoming_appointments, $recent_approved, $top_provinces, $message = '', $error = '', $db_ready = true) {
        $stats_defaults = array(
            'total' => 0,
            'pending' => 0,
            'approved' => 0,
            'rejected' => 0,
            'today' => 0,
            'this_week' => 0,
            'this_month' => 0,
        );
        $stats = wp_parse_args($stats, $stats_defaults);
        $approved_rate = $stats['total'] > 0 ? round(($stats['approved'] / $stats['total']) * 100) : 0;
        $pending_rate = $stats['total'] > 0 ? round(($stats['pending'] / $stats['total']) * 100) : 0;
        $rejected_rate = $stats['total'] > 0 ? round(($stats['rejected'] / $stats['total']) * 100) : 0;
        ?>
        <div class="wrap school-appointments-admin">
            <div class="appointments-page-header">
                <div class="title-stack">
                    <h1 class="wp-heading-inline"><?php _e('Randevu Yönetimi', 'school-form-plugin'); ?></h1>
                    <p class="page-subtitle"><?php _e('Başvuruları durumlarına göre takip edin, yönetin ve çıktı alın.', 'school-form-plugin'); ?></p>
                </div>
                <div class="header-actions">
                    <button type="button" id="export-appointments" class="button button-primary">
                        <span class="dashicons dashicons-download"></span>
                        <?php _e('CSV Dışa Aktar', 'school-form-plugin'); ?>
                    </button>
                    <button type="button" class="button button-secondary" onclick="location.reload();">
                        <span class="dashicons dashicons-update"></span>
                        <?php _e('Yenile', 'school-form-plugin'); ?>
                    </button>
                </div>
            </div>

            <?php if (!$db_ready): ?>
                <div class="notice notice-warning">
                    <p><?php _e('Veritabanı tablosu bulunamadı. Lütfen tabloyu oluşturun.', 'school-form-plugin'); ?></p>
                    <p>
                        <button type="button" id="create-table-btn" class="button button-primary">
                            <?php _e('Veritabanı Tablosunu Oluştur', 'school-form-plugin'); ?>
                        </button>
                    </p>
                </div>
            <?php endif; ?>

            <?php if (!empty($message)): ?>
                <div class="notice notice-success is-dismissible"><p><?php echo esc_html($message); ?></p></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="notice notice-error is-dismissible"><p><?php echo esc_html($error); ?></p></div>
            <?php endif; ?>

            <section class="appointments-dashboard">
                <div class="dashboard-cards">
                    <div class="dashboard-card is-total">
                        <span class="card-label"><?php _e('Toplam Başvuru', 'school-form-plugin'); ?></span>
                        <span class="card-value"><?php echo number_format_i18n($stats['total']); ?></span>
                        <span class="card-meta"><?php printf(__('Bugün %s yeni kayıt', 'school-form-plugin'), number_format_i18n($stats['today'])); ?></span>
                    </div>
                    <div class="dashboard-card is-approved">
                        <span class="card-label"><?php _e('Onaylanan', 'school-form-plugin'); ?></span>
                        <span class="card-value"><?php echo number_format_i18n($stats['approved']); ?></span>
                        <span class="card-meta"><?php printf(__('Oran: %s%%', 'school-form-plugin'), $approved_rate); ?></span>
                    </div>
                    <div class="dashboard-card is-pending">
                        <span class="card-label"><?php _e('Beklemede', 'school-form-plugin'); ?></span>
                        <span class="card-value"><?php echo number_format_i18n($stats['pending']); ?></span>
                        <span class="card-meta"><?php printf(__('Oran: %s%%', 'school-form-plugin'), $pending_rate); ?></span>
                    </div>
                    <div class="dashboard-card is-rejected">
                        <span class="card-label"><?php _e('Reddedilen', 'school-form-plugin'); ?></span>
                        <span class="card-value"><?php echo number_format_i18n($stats['rejected']); ?></span>
                        <span class="card-meta"><?php printf(__('Oran: %s%%', 'school-form-plugin'), $rejected_rate); ?></span>
                    </div>
                    <div class="dashboard-card is-monthly">
                        <span class="card-label"><?php _e('Bu Ay', 'school-form-plugin'); ?></span>
                        <span class="card-value"><?php echo number_format_i18n($stats['this_month']); ?></span>
                        <span class="card-meta"><?php printf(__('Bu Hafta %s başvuru', 'school-form-plugin'), number_format_i18n($stats['this_week'])); ?></span>
                    </div>
                </div>
            </section>

            <div class="appointments-content-grid">
                <div class="appointments-main-panel">
                    <div class="appointments-filters">
                        <form method="get" class="appointments-filter-form">
                            <input type="hidden" name="page" value="school-appointments">
                            <div class="filter-group">
                                <label for="appointment-status-filter" class="screen-reader-text"><?php _e('Durum filtresi', 'school-form-plugin'); ?></label>
                                <select id="appointment-status-filter" name="status">
                                    <option value=""><?php _e('Tüm Durumlar', 'school-form-plugin'); ?></option>
                                    <option value="pending" <?php selected($status_filter, 'pending'); ?>><?php _e('Beklemede', 'school-form-plugin'); ?></option>
                                    <option value="approved" <?php selected($status_filter, 'approved'); ?>><?php _e('Onaylandı', 'school-form-plugin'); ?></option>
                                    <option value="rejected" <?php selected($status_filter, 'rejected'); ?>><?php _e('Reddedildi', 'school-form-plugin'); ?></option>
                                </select>
                            </div>
                            <div class="filter-group">
                                <label for="appointment-date-filter" class="screen-reader-text"><?php _e('Tarih filtresi', 'school-form-plugin'); ?></label>
                                <input id="appointment-date-filter" type="date" name="date" value="<?php echo esc_attr($date_filter); ?>">
                            </div>
                            <div class="filter-group">
                                <label for="appointment-search" class="screen-reader-text"><?php _e('Arama', 'school-form-plugin'); ?></label>
                                <input id="appointment-search" type="search" name="s" value="<?php echo esc_attr($search); ?>" placeholder="<?php esc_attr_e('Okul adı, müdür veya öğretmen ara...', 'school-form-plugin'); ?>">
                            </div>
                            <div class="filter-actions">
                                <button type="submit" class="button button-primary">
                                    <span class="dashicons dashicons-filter"></span>
                                    <?php _e('Filtrele', 'school-form-plugin'); ?>
                                </button>
                                <?php if ($status_filter || $date_filter || $search): ?>
                                    <a href="<?php echo esc_url(admin_url('admin.php?page=school-appointments')); ?>" class="button button-secondary">
                                        <span class="dashicons dashicons-image-rotate"></span>
                                        <?php _e('Temizle', 'school-form-plugin'); ?>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>

                    <table class="wp-list-table widefat fixed striped appointments-table">
                        <thead>
                            <tr>
                                <th><?php _e('ID', 'school-form-plugin'); ?></th>
                                <th><?php _e('Okul Adı', 'school-form-plugin'); ?></th>
                                <th><?php _e('Müdür', 'school-form-plugin'); ?></th>
                                <th><?php _e('İletişim', 'school-form-plugin'); ?></th>
                                <th><?php _e('Tarih/Saat', 'school-form-plugin'); ?></th>
                                <th><?php _e('Öğrenci Sayısı', 'school-form-plugin'); ?></th>
                                <th><?php _e('Durum', 'school-form-plugin'); ?></th>
                                <th><?php _e('İşlemler', 'school-form-plugin'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($appointments)): ?>
                                <tr>
                                    <td colspan="8" style="text-align: center; padding: 20px;">
                                        <?php _e('Henüz randevu bulunmuyor.', 'school-form-plugin'); ?>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($appointments as $appointment): ?>
                                    <tr>
                                        <td><?php echo esc_html($appointment->id); ?></td>
                                        <td>
                                            <strong><?php echo esc_html($appointment->school_name); ?></strong><br>
                                            <small><?php echo esc_html($appointment->province . ' / ' . $appointment->district); ?></small>
                                        </td>
                                        <td><?php echo esc_html($appointment->principal_name); ?></td>
                                        <td>
                                            <strong><?php echo esc_html($appointment->contact_teacher); ?></strong><br>
                                            <small>
                                                <?php echo esc_html($appointment->contact_phone); ?><br>
                                                <?php echo esc_html($appointment->contact_email); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <strong><?php echo esc_html(date('d.m.Y', strtotime($appointment->appointment_date))); ?></strong><br>
                                            <small><?php echo esc_html($appointment->appointment_time); ?></small>
                                        </td>
                                        <td>
                                            <?php echo esc_html($appointment->student_count); ?> öğrenci<br>
                                            <small><?php echo esc_html($appointment->grade_level); ?></small>
                                        </td>
                                        <td>
                                            <?php
                                            $status_class = '';
                                            $status_text = '';
                                            switch ($appointment->status) {
                                                case 'pending':
                                                    $status_class = 'status-pending';
                                                    $status_text = __('Beklemede', 'school-form-plugin');
                                                    break;
                                                case 'approved':
                                                    $status_class = 'status-approved';
                                                    $status_text = __('Onaylandı', 'school-form-plugin');
                                                    break;
                                                case 'rejected':
                                                    $status_class = 'status-rejected';
                                                    $status_text = __('Reddedildi', 'school-form-plugin');
                                                    break;
                                            }
                                            ?>
                                            <span class="status-badge <?php echo $status_class; ?>">
                                                <?php echo $status_text; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="row-actions">
                                                <?php if ($appointment->status === 'pending'): ?>
                                                    <a href="<?php echo wp_nonce_url(admin_url('admin.php?page=school-appointments&action=update_status&id=' . $appointment->id . '&status=approved'), 'update_appointment_status'); ?>" 
                                                       class="button button-small button-primary"><?php _e('Onayla', 'school-form-plugin'); ?></a>
                                                    <a href="<?php echo wp_nonce_url(admin_url('admin.php?page=school-appointments&action=update_status&id=' . $appointment->id . '&status=rejected'), 'update_appointment_status'); ?>" 
                                                       class="button button-small"><?php _e('Reddet', 'school-form-plugin'); ?></a>
                                                <?php endif; ?>
                                                
                                                <a href="#" class="button button-small view-details" data-id="<?php echo $appointment->id; ?>"><?php _e('Detaylar', 'school-form-plugin'); ?></a>
                                                <?php if ($appointment->status === 'approved'): ?>
                                                    <a href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=school_form_download_visit_doc&id=' . $appointment->id), 'download_visit_doc_' . $appointment->id)); ?>" class="button button-small button-secondary">
                                                        <?php _e('Dilekçe Word', 'school-form-plugin'); ?>
                                                    </a>
                                                <?php endif; ?>
                                                <a href="<?php echo wp_nonce_url(admin_url('admin.php?page=school-appointments&action=delete&id=' . $appointment->id), 'delete_appointment'); ?>" 
                                                   class="button button-small button-link-delete" 
                                                   onclick="return confirm('<?php _e('Bu randevuyu silmek istediğinizden emin misiniz?', 'school-form-plugin'); ?>')"><?php _e('Sil', 'school-form-plugin'); ?></a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    
                    <!-- Sayfalama -->
                    <?php if ($total_pages > 1): ?>
                        <div class="tablenav bottom">
                            <div class="tablenav-pages">
                                <?php
                                $page_links = paginate_links(array(
                                    'base' => add_query_arg('paged', '%#%'),
                                    'format' => '',
                                    'prev_text' => __('&laquo; Önceki'),
                                    'next_text' => __('Sonraki &raquo;'),
                                    'total' => $total_pages,
                                    'current' => $current_page
                                ));
                                
                                if ($page_links) {
                                    echo '<span class="displaying-num">' . sprintf(_n('%s öğe', '%s öğe', $total_items), number_format_i18n($total_items)) . '</span>';
                                    echo $page_links;
                                }
                                ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <aside class="appointments-side-panel">
                    <div class="side-widget">
                        <h2><?php _e('Yaklaşan Ziyaretler', 'school-form-plugin'); ?></h2>
                        <?php if (!empty($upcoming_appointments)): ?>
                            <ul class="widget-list">
                                <?php foreach ($upcoming_appointments as $upcoming): ?>
                                    <li>
                                        <span class="list-title"><?php echo esc_html($upcoming->school_name); ?></span>
                                        <span class="list-meta">
                                            <span class="dashicons dashicons-calendar"></span>
                                            <?php echo esc_html(date('d.m.Y', strtotime($upcoming->appointment_date))); ?>
                                            <span class="separator">•</span>
                                            <?php echo esc_html($upcoming->appointment_time); ?>
                                        </span>
                                        <span class="list-extra"><?php echo esc_html($upcoming->province . ' / ' . $upcoming->district); ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p class="widget-empty"><?php _e('Planlanan ziyaret bulunmuyor.', 'school-form-plugin'); ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="side-widget">
                        <h2><?php _e('Son Onaylananlar', 'school-form-plugin'); ?></h2>
                        <?php if (!empty($recent_approved)): ?>
                            <ul class="widget-list">
                                <?php foreach ($recent_approved as $approved): ?>
                                    <li>
                                        <span class="list-title"><?php echo esc_html($approved->school_name); ?></span>
                                        <span class="list-meta">
                                            <span class="dashicons dashicons-yes"></span>
                                            <?php echo esc_html(date('d.m.Y', strtotime($approved->appointment_date))); ?>
                                            <span class="separator">•</span>
                                            <?php echo esc_html($approved->student_count); ?> <?php _e('öğrenci', 'school-form-plugin'); ?>
                                        </span>
                                        <span class="list-extra"><?php echo esc_html($approved->principal_name); ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p class="widget-empty"><?php _e('Henüz onaylanan ziyaret bulunmuyor.', 'school-form-plugin'); ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="side-widget">
                        <h2><?php _e('En Aktif İller', 'school-form-plugin'); ?></h2>
                        <?php if (!empty($top_provinces)): ?>
                            <ul class="widget-list provinces">
                                <?php foreach ($top_provinces as $province): ?>
                                    <li>
                                        <span class="list-title"><?php echo esc_html($province->province); ?></span>
                                        <span class="badge badge-count"><?php echo number_format_i18n($province->total); ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p class="widget-empty"><?php _e('İstatistik için yeterli veri yok.', 'school-form-plugin'); ?></p>
                        <?php endif; ?>
                    </div>
                </aside>
            </div>
        </div>
        
        <style>
        .status-badge {
            padding: 4px 8px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .status-pending { background: #ffb900; color: #fff; }
        .status-approved { background: #00a32a; color: #fff; }
        .status-rejected { background: #d63638; color: #fff; }
        
        #appointment-details-modal {
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        .modal-content {
            background-color: #fefefe;
            margin: 5% auto;
            padding: 20px;
            border: 1px solid #888;
            width: 80%;
            max-width: 600px;
            border-radius: 5px;
        }
        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        .close:hover { color: black; }
        .appointments-dashboard {
            margin-top: 20px;
        }
        .dashboard-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        .dashboard-card {
            background: #fff;
            border: 1px solid #e2e4e7;
            border-radius: 8px;
            padding: 16px;
            box-shadow: 0 1px 2px rgba(30, 41, 59, 0.08);
        }
        .dashboard-card .card-label {
            font-size: 12px;
            text-transform: uppercase;
            color: #6b7280;
            letter-spacing: .05em;
        }
        .dashboard-card .card-value {
            display: block;
            font-size: 28px;
            font-weight: 600;
            color: #111827;
            margin: 8px 0;
        }
        .dashboard-card .card-meta {
            font-size: 12px;
            color: #6b7280;
        }
        .dashboard-card.is-total { border-left: 4px solid #2563eb; }
        .dashboard-card.is-approved { border-left: 4px solid #16a34a; }
        .dashboard-card.is-pending { border-left: 4px solid #f59e0b; }
        .dashboard-card.is-rejected { border-left: 4px solid #dc2626; }
        .dashboard-card.is-monthly { border-left: 4px solid #6366f1; }
        
        .appointments-page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        .appointments-page-header .title-stack {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .appointments-page-header .page-subtitle {
            margin: 0;
            color: #6b7280;
        }
        .appointments-page-header .header-actions {
            display: flex;
            gap: 10px;
        }
        
        .appointments-content-grid {
            display: grid;
            grid-template-columns: 3fr 1.2fr;
            gap: 20px;
        }
        .appointments-side-panel {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        .side-widget {
            background: #fff;
            border: 1px solid #e2e4e7;
            border-radius: 8px;
            padding: 16px;
            box-shadow: 0 1px 2px rgba(30, 41, 59, 0.08);
        }
        .side-widget h2 {
            margin-top: 0;
            font-size: 16px;
            margin-bottom: 12px;
        }
        .widget-list {
            list-style: none;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .widget-list li {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .widget-list .list-title {
            font-weight: 600;
            color: #111827;
        }
        .widget-list .list-meta {
            font-size: 12px;
            color: #6b7280;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .widget-list .list-extra {
            font-size: 12px;
            color: #4b5563;
        }
        .widget-list .separator {
            color: #d1d5db;
        }
        .widget-empty {
            margin: 0;
            color: #9ca3af;
            font-size: 13px;
        }
        .widget-list.provinces li {
            flex-direction: row;
            justify-content: space-between;
            align-items: center;
        }
        .badge.badge-count {
            background: #2563eb;
            color: #fff;
            border-radius: 999px;
            padding: 2px 8px;
            font-size: 12px;
            font-weight: 600;
        }
        .appointments-table td {
            vertical-align: top;
        }
        .appointments-table .row-actions {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        
        @media (max-width: 960px) {
            .appointments-content-grid {
                grid-template-columns: 1fr;
            }
        }
        </style>
        
        <script>
        jQuery(document).ready(function($) {
            // CSV Export
            $('#export-appointments').on('click', function() {
                var form = $('<form>', {
                    method: 'POST',
                    action: ajaxurl
                });
                
                form.append($('<input>', {
                    type: 'hidden',
                    name: 'action',
                    value: 'export_appointments'
                }));
                
                form.append($('<input>', {
                    type: 'hidden',
                    name: 'nonce',
                    value: '<?php echo wp_create_nonce('school_form_admin'); ?>'
                }));
                
                $('body').append(form);
                form.submit();
                form.remove();
            });
            
            // Detay modal
            $('.view-details').on('click', function(e) {
                e.preventDefault();
                var appointmentId = $(this).data('id');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'get_appointment_details',
                        id: appointmentId,
                        nonce: '<?php echo wp_create_nonce('school_form_admin'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            $('#appointment-details-content').html(response.data);
                            $('#appointment-details-modal').show();
                        }
                    }
                });
            });
            
            // Modal kapatma
            $('.close, #appointment-details-modal').on('click', function(e) {
                if (e.target === this) {
                    $('#appointment-details-modal').hide();
                }
            });
        });
        </script>
        
        <!-- Randevu Detay Modal -->
        <div id="appointment-details-modal" style="display:none;">
            <div class="modal-content">
                <span class="close">&times;</span>
                <div id="appointment-details-content"></div>
            </div>
        </div>
        <?php
    }
    
    /**
     * Onaylanan ziyaret için dilekçe Word belgesi indir
     */
    public function download_visit_doc() {
        if (!current_user_can('manage_options')) {
            wp_die(__('Bu işlem için yetkiniz yok.', 'school-form-plugin'));
        }

        $appointment_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

        if ($appointment_id <= 0) {
            wp_die(__('Geçersiz randevu kimliği.', 'school-form-plugin'));
        }

        if (!isset($_GET['_wpnonce']) || !wp_verify_nonce($_GET['_wpnonce'], 'download_visit_doc_' . $appointment_id)) {
            wp_die(__('Güvenlik kontrolü başarısız.', 'school-form-plugin'));
        }

        $appointment = $this->database->get_appointment_details($appointment_id);

        if (!$appointment) {
            wp_die(__('Randevu bulunamadı.', 'school-form-plugin'));
        }

        if ($appointment->status !== 'approved') {
            wp_die(__('Yalnızca onaylanan randevular için PDF oluşturabilirsiniz.', 'school-form-plugin'));
        }

        $doc_content = $this->generate_visit_word_document($appointment);

        $filename = sprintf('ankara-universitesi-yerleske-dilekcesi-%s-%s.doc', sanitize_title($appointment->school_name), date_i18n('Ymd', strtotime($appointment->appointment_date)));

        nocache_headers();
        header('Content-Type: application/msword');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($doc_content));

        echo $doc_content;
        exit;
    }

    /**
     * Word belgesini hazırla
     */
    private function generate_visit_word_document($appointment) {
        $school_name       = $appointment->school_name ?: __('Belirtilmedi', 'school-form-plugin');
        $principal_name    = $appointment->principal_name ?: __('Belirtilmedi', 'school-form-plugin');
        $province_line     = trim(($appointment->province ?: '') . ' / ' . ($appointment->district ?: ''), ' /');
        $province_line     = $province_line ?: __('Belirtilmedi', 'school-form-plugin');
        $contact_teacher   = $appointment->contact_teacher ?: __('Belirtilmedi', 'school-form-plugin');
        $contact_phone     = $appointment->contact_phone ?: __('Belirtilmedi', 'school-form-plugin');
        $contact_email     = $appointment->contact_email ?: __('Belirtilmedi', 'school-form-plugin');
        $student_count     = $appointment->student_count ? number_format_i18n($appointment->student_count) : __('Belirtilmedi', 'school-form-plugin');
        $grade_level       = $appointment->grade_level ?: __('Belirtilmedi', 'school-form-plugin');
        $appointment_date  = $appointment->appointment_date ? date_i18n('d F Y l', strtotime($appointment->appointment_date)) : __('Belirtilmedi', 'school-form-plugin');
        $appointment_time  = $appointment->appointment_time ?: __('Belirtilmedi', 'school-form-plugin');
        $special_requests  = $appointment->special_requests ? wp_strip_all_tags($appointment->special_requests) : '';
        $approval_date     = $appointment->approval_date ? date_i18n('d F Y', strtotime($appointment->approval_date)) : date_i18n('d F Y');
        $today_year        = date_i18n('Y');

        ob_start();
        ?>
        <html xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns:m="http://schemas.microsoft.com/office/2004/12/omml" xmlns="http://www.w3.org/TR/REC-html40">
        <head>
            <meta charset="UTF-8">
            <title><?php echo esc_html__('Ankara Üniversitesi Yerleşke Ziyareti Dilekçesi', 'school-form-plugin'); ?></title>
            <style type="text/css">
                body { font-family: "Times New Roman", serif; background-color: #f8fafc; color: #111827; margin: 0; padding: 48px 0; }
                .page { width: 760px; margin: 0 auto; background-color: #ffffff; border: 1px solid #e5e7eb; border-radius: 16px; padding: 70px 80px; box-shadow: 0 18px 40px rgba(15, 23, 42, 0.08); }
                .line { display: block; height: 1px; width: 100%; background-color: #d1d5db; margin: 18px 0; }
                .header { text-align: center; margin-bottom: 26px; }
                .header .gov { font-size: 13pt; letter-spacing: 6px; color: #1f2937; text-transform: uppercase; display: block; margin-bottom: 12px; }
                .header .institution { font-size: 18pt; font-weight: bold; color: #111827; letter-spacing: 0.8px; }
                .subject { font-size: 12.5pt; font-weight: bold; text-transform: uppercase; margin: 32px 0 26px; text-align: left; }
                .content { font-size: 12pt; line-height: 1.8; text-align: justify; color: #1f2937; }
                .content p { margin: 12px 0; }
                .info-list { margin: 24px 0 30px; }
                .info-item { font-size: 12pt; margin: 6px 0; }
                .info-item span { font-weight: bold; }
                .signature-block { margin-top: 40px; font-size: 12pt; }
                .signature-field { display: flex; justify-content: space-between; margin: 10px 0; }
                .signature-label { width: 32%; font-weight: bold; }
                .signature-line { width: 64%; border-bottom: 1px solid #1f2937; min-height: 22px; }
                .footer { margin-top: 42px; font-size: 11pt; color: #4b5563; text-align: right; }
            </style>
        </head>
        <body>
            <div class="page">
                <div class="header">
                    <span class="gov">T.C.</span>
                    <span class="institution"><?php echo esc_html__('Ankara Üniversitesi Rektörlüğüne', 'school-form-plugin'); ?></span>
                </div>
                <span class="line"></span>

                <div class="subject"><?php echo esc_html__('Konu: Üniversite Ziyareti Talebi', 'school-form-plugin'); ?></div>

                <div class="content">
                    <p>
                        <?php
                        printf(
                            esc_html__('Ben, %1$s %2$s öğrencileri adına, %3$s günü saat %4$s’da Ankara Üniversitesi yerleşkesini ziyaret etmek istiyoruz.', 'school-form-plugin'),
                            esc_html($school_name),
                            esc_html($grade_level),
                            esc_html($appointment_date),
                            esc_html($appointment_time)
                        );
                        ?>
                    </p>
                    <p><?php echo esc_html__('Ziyaretimizin amacı, üniversite ortamını tanımak, akademik birimleri yerinde görmek ve öğrencilerimizin gelecekteki eğitim hedeflerine katkı sağlamaktır.', 'school-form-plugin'); ?></p>
                    <p>
                        <?php echo esc_html__('Gerekli izin ve desteğinizi arz eder, ilginiz için teşekkür ederiz.', 'school-form-plugin'); ?>
                    </p>
                </div>

                <div class="info-list">
                    <div class="info-item"><span><?php echo esc_html__('Okul Müdürü:', 'school-form-plugin'); ?></span> <?php echo esc_html($principal_name); ?></div>
                    <div class="info-item"><span><?php echo esc_html__('Sorumlu Öğretmen:', 'school-form-plugin'); ?></span> <?php echo esc_html($contact_teacher); ?></div>
                    <div class="info-item"><span><?php echo esc_html__('Öğrenci Sayısı:', 'school-form-plugin'); ?></span> <?php echo esc_html($student_count); ?></div>
                    <div class="info-item"><span><?php echo esc_html__('İletişim Telefonu:', 'school-form-plugin'); ?></span> <?php echo esc_html($contact_phone); ?></div>
                    <div class="info-item"><span><?php echo esc_html__('İletişim E-postası:', 'school-form-plugin'); ?></span> <?php echo esc_html($contact_email); ?></div>
                    <div class="info-item"><span><?php echo esc_html__('Okul Konumu:', 'school-form-plugin'); ?></span> <?php echo esc_html($province_line); ?></div>
                    <?php if (!empty($special_requests)) : ?>
                        <div class="info-item"><span><?php echo esc_html__('Ek Not:', 'school-form-plugin'); ?></span> <?php echo esc_html($special_requests); ?></div>
                    <?php endif; ?>
                </div>

                <div class="signature-block">
                    <div class="signature-field">
                        <div class="signature-label"><?php echo esc_html__('Adı Soyadı', 'school-form-plugin'); ?></div>
                        <div class="signature-line"></div>
                    </div>
                    <div class="signature-field">
                        <div class="signature-label"><?php echo esc_html__('Okulu', 'school-form-plugin'); ?></div>
                        <div class="signature-line"></div>
                    </div>
                    <div class="signature-field">
                        <div class="signature-label"><?php echo esc_html__('Sınıf / Şube', 'school-form-plugin'); ?></div>
                        <div class="signature-line"></div>
                    </div>
                    <div class="signature-field">
                        <div class="signature-label"><?php echo esc_html__('Numarası', 'school-form-plugin'); ?></div>
                        <div class="signature-line"></div>
                    </div>
                    <div class="signature-field">
                        <div class="signature-label"><?php echo esc_html__('İmza', 'school-form-plugin'); ?></div>
                        <div class="signature-line"></div>
                    </div>
                    <div class="signature-field">
                        <div class="signature-label"><?php echo esc_html__('Tarih', 'school-form-plugin'); ?></div>
                        <div class="signature-line"></div>
                    </div>
                </div>

                <div class="footer"><?php printf(esc_html__('%s yılı ziyaret planı kapsamında hazırlanmıştır.', 'school-form-plugin'), esc_html($today_year)); ?></div>
            </div>
        </body>
        </html>
        <?php
        return ob_get_clean();
    }

    /**
     * Randevu durumu güncelleme işlemi
     */
    private function handle_status_update() {
        if (!wp_verify_nonce($_GET['_wpnonce'], 'update_appointment_status')) {
            wp_die(__('Güvenlik kontrolü başarısız.', 'school-form-plugin'));
        }
        
        $appointment_id = intval($_GET['id']);
        $new_status = sanitize_text_field($_GET['status']);
        
        if (!in_array($new_status, ['pending', 'approved', 'rejected'])) {
            wp_die(__('Geçersiz durum.', 'school-form-plugin'));
        }
        
        // Eski durumu al
        $appointment = $this->database->get_appointment_details($appointment_id);
        $old_status = $appointment ? $appointment->status : '';
        
        $result = $this->database->update_appointment_status($appointment_id, $new_status);
        
        if ($result) {
            // Durum değişikliği hook'u - e-posta bildirimi için
            if ($old_status !== $new_status) {
                do_action('school_form_appointment_status_changed', $appointment_id, $old_status, $new_status);
            }
            
            $message = __('Randevu durumu güncellendi.', 'school-form-plugin');
            $redirect_url = add_query_arg('message', urlencode($message), admin_url('admin.php?page=school-appointments'));
        } else {
            $message = __('Durum güncellenirken hata oluştu.', 'school-form-plugin');
            $redirect_url = add_query_arg('error', urlencode($message), admin_url('admin.php?page=school-appointments'));
        }
        
        wp_redirect($redirect_url);
        exit;
    }
    
    /**
     * Randevu silme işlemi
     */
    private function handle_appointment_delete() {
        if (!wp_verify_nonce($_GET['_wpnonce'], 'delete_appointment')) {
            wp_die(__('Güvenlik kontrolü başarısız.', 'school-form-plugin'));
        }
        
        $appointment_id = intval($_GET['id']);
        $result = $this->database->delete_appointment($appointment_id);
        
        if ($result) {
            $message = __('Randevu silindi.', 'school-form-plugin');
            $redirect_url = add_query_arg('message', urlencode($message), admin_url('admin.php?page=school-appointments'));
        } else {
            $message = __('Randevu silinirken hata oluştu.', 'school-form-plugin');
            $redirect_url = add_query_arg('error', urlencode($message), admin_url('admin.php?page=school-appointments'));
        }
        
        wp_redirect($redirect_url);
        exit;
    }
    
    /**
     * Randevu durumu güncelleme AJAX
     */
    public function update_appointment_status() {
        if (!wp_verify_nonce($_POST['nonce'], 'school_form_admin')) {
            wp_die(__('Güvenlik kontrolü başarısız.', 'school-form-plugin'));
        }
        
        $appointment_id = intval($_POST['id']);
        $new_status = sanitize_text_field($_POST['status']);
        
        if (!in_array($new_status, ['pending', 'approved', 'rejected'])) {
            wp_send_json_error(__('Geçersiz durum.', 'school-form-plugin'));
        }
        
        // Eski durumu al
        $appointment = $this->database->get_appointment_details($appointment_id);
        $old_status = $appointment ? $appointment->status : '';
        
        $result = $this->database->update_appointment_status($appointment_id, $new_status);
        
        if ($result) {
            // Durum değişikliği hook'u - e-posta bildirimi için
            if ($old_status !== $new_status) {
                do_action('school_form_appointment_status_changed', $appointment_id, $old_status, $new_status);
            }
            
            wp_send_json_success(__('Randevu durumu güncellendi.', 'school-form-plugin'));
        } else {
            wp_send_json_error(__('Durum güncellenirken hata oluştu.', 'school-form-plugin'));
        }
    }
    
    /**
     * Randevu silme AJAX
     */
    public function delete_appointment() {
        if (!wp_verify_nonce($_POST['nonce'], 'school_form_admin')) {
            wp_die(__('Güvenlik kontrolü başarısız.', 'school-form-plugin'));
        }
        
        $appointment_id = intval($_POST['id']);
        $result = $this->database->delete_appointment($appointment_id);
        
        if ($result) {
            wp_send_json_success(__('Randevu silindi.', 'school-form-plugin'));
        } else {
            wp_send_json_error(__('Randevu silinirken hata oluştu.', 'school-form-plugin'));
        }
    }
    
    /**
     * Randevuları CSV olarak dışa aktar
     */
    public function export_appointments() {
        if (!wp_verify_nonce($_POST['nonce'], 'school_form_admin')) {
            wp_die(__('Güvenlik kontrolü başarısız.', 'school-form-plugin'));
        }
        
        $appointments = $this->database->get_all_appointments();
        
        if (empty($appointments)) {
            wp_die(__('Dışa aktarılacak randevu bulunamadı.', 'school-form-plugin'));
        }
        
        $filename = 'randevular_' . date('Y-m-d_H-i-s') . '.csv';
        
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=' . $filename);
        header('Pragma: no-cache');
        header('Expires: 0');
        
        $output = fopen('php://output', 'w');
        
        // UTF-8 BOM ekle
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // Başlık satırı
        fputcsv($output, array(
            'ID',
            'Okul Adı',
            'Müdür Adı',
            'İl',
            'İlçe',
            'İletişim Öğretmeni',
            'Telefon',
            'E-posta',
            'Randevu Tarihi',
            'Randevu Saati',
            'Öğrenci Sayısı',
            'Sınıf Seviyesi',
            'Notlar',
            'Durum',
            'Oluşturma Tarihi'
        ), ';');
        
        // Veri satırları
        foreach ($appointments as $appointment) {
            fputcsv($output, array(
                $appointment->id,
                $appointment->school_name,
                $appointment->principal_name,
                $appointment->province,
                $appointment->district,
                $appointment->contact_teacher,
                $appointment->contact_phone,
                $appointment->contact_email,
                $appointment->appointment_date,
                $appointment->appointment_time,
                $appointment->student_count,
                $appointment->grade_level,
                $appointment->special_requests,
                $appointment->status,
                $appointment->created_at
            ), ';');
        }
        
        fclose($output);
        exit;
    }
    
    /**
     * Randevu detaylarını getir AJAX
     */
    public function get_appointment_details_ajax() {
        if (!wp_verify_nonce($_POST['nonce'], 'school_form_admin')) {
            wp_send_json_error(__('Güvenlik kontrolü başarısız.', 'school-form-plugin'));
        }
        
        $appointment_id = intval($_POST['id']);
        $appointment = $this->database->get_appointment_details($appointment_id);
        
        if (!$appointment) {
            wp_send_json_error(__('Randevu bulunamadı.', 'school-form-plugin'));
        }
        
        // Detay HTML'ini oluştur
        ob_start();
        ?>
        <div class="appointment-details">
            <h3><?php _e('Randevu Detayları', 'school-form-plugin'); ?></h3>
            
            <div class="detail-section">
                <h4><?php _e('Okul Bilgileri', 'school-form-plugin'); ?></h4>
                <p><strong><?php _e('Okul Adı:', 'school-form-plugin'); ?></strong> <?php echo esc_html($appointment->school_name); ?></p>
                <p><strong><?php _e('Müdür:', 'school-form-plugin'); ?></strong> <?php echo esc_html($appointment->principal_name); ?></p>
                <p><strong><?php _e('Konum:', 'school-form-plugin'); ?></strong> <?php echo esc_html($appointment->province . ' / ' . $appointment->district); ?></p>
            </div>
            
            <div class="detail-section">
                <h4><?php _e('İletişim Bilgileri', 'school-form-plugin'); ?></h4>
                <p><strong><?php _e('İletişim Öğretmeni:', 'school-form-plugin'); ?></strong> <?php echo esc_html($appointment->contact_teacher); ?></p>
                <p><strong><?php _e('Telefon:', 'school-form-plugin'); ?></strong> <?php echo esc_html($appointment->contact_phone); ?></p>
                <p><strong><?php _e('E-posta:', 'school-form-plugin'); ?></strong> <?php echo esc_html($appointment->contact_email); ?></p>
            </div>
            
            <div class="detail-section">
                <h4><?php _e('Randevu Bilgileri', 'school-form-plugin'); ?></h4>
                <p><strong><?php _e('Tarih:', 'school-form-plugin'); ?></strong> <?php echo esc_html(date('d.m.Y', strtotime($appointment->appointment_date))); ?></p>
                <p><strong><?php _e('Saat:', 'school-form-plugin'); ?></strong> <?php echo esc_html($appointment->appointment_time); ?></p>
                <p><strong><?php _e('Öğrenci Sayısı:', 'school-form-plugin'); ?></strong> <?php echo esc_html($appointment->student_count); ?></p>
                <p><strong><?php _e('Sınıf Seviyesi:', 'school-form-plugin'); ?></strong> <?php echo esc_html($appointment->grade_level); ?></p>
            </div>
            
            <?php if (!empty($appointment->special_requests)): ?>
            <div class="detail-section">
                <h4><?php _e('Notlar', 'school-form-plugin'); ?></h4>
                <p><?php echo esc_html($appointment->special_requests); ?></p>
            </div>
            <?php endif; ?>
            
            <div class="detail-section">
                <h4><?php _e('Durum Bilgileri', 'school-form-plugin'); ?></h4>
                <p><strong><?php _e('Mevcut Durum:', 'school-form-plugin'); ?></strong> 
                    <?php
                    switch ($appointment->status) {
                        case 'pending':
                            echo '<span style="color: #ffb900;">' . __('Beklemede', 'school-form-plugin') . '</span>';
                            break;
                        case 'approved':
                            echo '<span style="color: #00a32a;">' . __('Onaylandı', 'school-form-plugin') . '</span>';
                            break;
                        case 'rejected':
                            echo '<span style="color: #d63638;">' . __('Reddedildi', 'school-form-plugin') . '</span>';
                            break;
                    }
                    ?>
                </p>
                <p><strong><?php _e('Oluşturma Tarihi:', 'school-form-plugin'); ?></strong> <?php echo esc_html(date('d.m.Y H:i', strtotime($appointment->created_at))); ?></p>
            </div>
        </div>
        
        <style>
        .appointment-details {
            max-height: 400px;
            overflow-y: auto;
        }
        .detail-section {
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }
        .detail-section:last-child {
            border-bottom: none;
        }
        .detail-section h4 {
            margin: 0 0 10px 0;
            color: #333;
            font-size: 14px;
        }
        .detail-section p {
            margin: 5px 0;
            font-size: 13px;
        }
        </style>
        <?php
        $html = ob_get_clean();
        
        wp_send_json_success($html);
    }

    /**
     * Kayıt detaylarını getir (AJAX)
     */
    public function get_entry_details_ajax() {
        $nonce = isset($_POST['nonce']) ? $_POST['nonce'] : '';
        if (!wp_verify_nonce($nonce, 'school_form_admin')) {
            wp_send_json_error(__('Güvenlik kontrolü başarısız.', 'school-form-plugin'));
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Yetkiniz bulunmuyor.', 'school-form-plugin'));
        }

        $entry_id = isset($_POST['id']) ? intval($_POST['id']) : 0;

        if ($entry_id <= 0) {
            wp_send_json_error(__('Geçersiz kayıt kimliği.', 'school-form-plugin'));
        }

        $entry = $this->database->get_form_data_by_id($entry_id);

        if (!$entry) {
            wp_send_json_error(__('Kayıt bulunamadı.', 'school-form-plugin'));
        }

        $school_name     = isset($entry->school_name) ? $entry->school_name : '';
        $class_number    = isset($entry->class_number) ? $entry->class_number : '';
        $student_grade   = isset($entry->student_grade) ? $entry->student_grade : '';
        $student_count   = isset($entry->student_count) ? $entry->student_count : '';
        $province        = isset($entry->province) ? $entry->province : '';
        $district        = isset($entry->district) ? $entry->district : '';
        $principal_name  = isset($entry->school_principal) ? $entry->school_principal : (isset($entry->principal_name) ? $entry->principal_name : '');
        $school_phone    = isset($entry->school_phone) ? $entry->school_phone : (isset($entry->contact_phone) ? $entry->contact_phone : '');
        $school_email    = isset($entry->school_email) ? $entry->school_email : (isset($entry->contact_email) ? $entry->contact_email : '');
        $teacher_name    = isset($entry->teacher_name) ? $entry->teacher_name : (isset($entry->contact_teacher) ? $entry->contact_teacher : '');
        $teacher_phone   = isset($entry->teacher_phone) ? $entry->teacher_phone : '';
        $teacher_email   = isset($entry->teacher_email) ? $entry->teacher_email : '';
        $special_requests = isset($entry->special_requests) ? $entry->special_requests : '';
        $status          = isset($entry->status) ? $entry->status : '';
        $submission_date = isset($entry->submission_date) ? mysql2date('d.m.Y H:i', $entry->submission_date) : '';
        $ip_address      = isset($entry->ip_address) ? $entry->ip_address : '';
        $appointment_date = isset($entry->appointment_date) ? mysql2date('d.m.Y', $entry->appointment_date) : '';
        $appointment_time = isset($entry->appointment_time) ? $entry->appointment_time : '';

        $status_badge = '';
        if ($status) {
            switch ($status) {
                case 'approved':
                    $status_badge = '<span style="color:#00a32a;font-weight:600;">' . esc_html(__('Onaylandı', 'school-form-plugin')) . '</span>';
                    break;
                case 'rejected':
                    $status_badge = '<span style="color:#d63638;font-weight:600;">' . esc_html(__('Reddedildi', 'school-form-plugin')) . '</span>';
                    break;
                default:
                    $status_badge = '<span style="color:#ffb900;font-weight:600;">' . esc_html(__('Beklemede', 'school-form-plugin')) . '</span>';
                    break;
            }
        }

        ob_start();
        ?>
        <div class="entry-details">
            <h3><?php _e('Kayıt Detayları', 'school-form-plugin'); ?></h3>

            <div class="detail-section">
                <h4><?php _e('Okul Bilgileri', 'school-form-plugin'); ?></h4>
                <p><strong><?php _e('Okul Adı:', 'school-form-plugin'); ?></strong> <?php echo esc_html($school_name ?: __('Belirtilmedi', 'school-form-plugin')); ?></p>
                <?php if ($principal_name): ?>
                    <p><strong><?php _e('Okul Müdürü:', 'school-form-plugin'); ?></strong> <?php echo esc_html($principal_name); ?></p>
                <?php endif; ?>
                <?php if ($province || $district): ?>
                    <p><strong><?php _e('Konum:', 'school-form-plugin'); ?></strong> <?php echo esc_html(trim($province . ' / ' . $district, ' /')); ?></p>
                <?php endif; ?>
            </div>

            <div class="detail-section">
                <h4><?php _e('Sınıf / Öğrenci Bilgileri', 'school-form-plugin'); ?></h4>
                <?php if ($class_number || $student_grade): ?>
                    <p><strong><?php _e('Sınıf:', 'school-form-plugin'); ?></strong> <?php echo esc_html($class_number ?: $student_grade); ?></p>
                <?php endif; ?>
                <?php if ($student_count): ?>
                    <p><strong><?php _e('Öğrenci Sayısı:', 'school-form-plugin'); ?></strong> <?php echo esc_html($student_count); ?></p>
                <?php endif; ?>
                <?php if ($special_requests): ?>
                    <p><strong><?php _e('Notlar:', 'school-form-plugin'); ?></strong> <?php echo esc_html($special_requests); ?></p>
                <?php endif; ?>
            </div>

            <?php if ($teacher_name || $school_phone || $school_email || $teacher_phone || $teacher_email): ?>
            <div class="detail-section">
                <h4><?php _e('İletişim Bilgileri', 'school-form-plugin'); ?></h4>
                <?php if ($school_phone): ?>
                    <p><strong><?php _e('Okul Telefonu:', 'school-form-plugin'); ?></strong> <?php echo esc_html($school_phone); ?></p>
                <?php endif; ?>
                <?php if ($school_email): ?>
                    <p><strong><?php _e('Okul E-postası:', 'school-form-plugin'); ?></strong> <?php echo esc_html($school_email); ?></p>
                <?php endif; ?>
                <?php if ($teacher_name): ?>
                    <p><strong><?php _e('İlgili Öğretmen:', 'school-form-plugin'); ?></strong> <?php echo esc_html($teacher_name); ?></p>
                <?php endif; ?>
                <?php if ($teacher_phone): ?>
                    <p><strong><?php _e('Öğretmen Telefonu:', 'school-form-plugin'); ?></strong> <?php echo esc_html($teacher_phone); ?></p>
                <?php endif; ?>
                <?php if ($teacher_email): ?>
                    <p><strong><?php _e('Öğretmen E-postası:', 'school-form-plugin'); ?></strong> <?php echo esc_html($teacher_email); ?></p>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php if ($appointment_date || $appointment_time || $status_badge): ?>
            <div class="detail-section">
                <h4><?php _e('Randevu Bilgileri', 'school-form-plugin'); ?></h4>
                <?php if ($appointment_date): ?>
                    <p><strong><?php _e('Randevu Tarihi:', 'school-form-plugin'); ?></strong> <?php echo esc_html($appointment_date); ?></p>
                <?php endif; ?>
                <?php if ($appointment_time): ?>
                    <p><strong><?php _e('Randevu Saati:', 'school-form-plugin'); ?></strong> <?php echo esc_html($appointment_time); ?></p>
                <?php endif; ?>
                <?php if ($status_badge): ?>
                    <p><strong><?php _e('Durum:', 'school-form-plugin'); ?></strong> <?php echo $status_badge; ?></p>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <div class="detail-section">
                <h4><?php _e('Sistem Bilgileri', 'school-form-plugin'); ?></h4>
                <p><strong><?php _e('Kayıt ID:', 'school-form-plugin'); ?></strong> <?php echo esc_html($entry_id); ?></p>
                <?php if ($submission_date): ?>
                    <p><strong><?php _e('Gönderim Tarihi:', 'school-form-plugin'); ?></strong> <?php echo esc_html($submission_date); ?></p>
                <?php endif; ?>
                <?php if ($ip_address): ?>
                    <p><strong><?php _e('IP Adresi:', 'school-form-plugin'); ?></strong> <?php echo esc_html($ip_address); ?></p>
                <?php endif; ?>
            </div>
        </div>

        <style>
        .entry-details {
            max-height: 420px;
            overflow-y: auto;
        }
        .entry-details .detail-section {
            margin-bottom: 18px;
            padding-bottom: 12px;
            border-bottom: 1px solid #eee;
        }
        .entry-details .detail-section:last-child {
            border-bottom: none;
        }
        .entry-details .detail-section h4 {
            margin: 0 0 8px;
            font-size: 14px;
            color: #333;
        }
        .entry-details .detail-section p {
            margin: 4px 0;
            font-size: 13px;
        }
        </style>
        <?php
        $html = ob_get_clean();

        wp_send_json_success($html);
    }
    
    public function cleanup_admin_menus() {
        remove_submenu_page('school-forms', 'school-forms');
        remove_submenu_page('school-forms', 'school-forms-settings');
        remove_submenu_page('school-forms', 'school-email-settings');
    }

    public function calendar_page() {
        if (!current_user_can('manage_options')) {
            wp_die(__('Bu sayfayı görüntülemek için yetkiniz yok.', 'school-form-plugin'));
        }
        $year = isset($_GET['y']) ? intval($_GET['y']) : (int) date('Y');
        $month = isset($_GET['m']) ? intval($_GET['m']) : (int) date('n');
        $month = max(1, min(12, $month));
        ?>
        <div class="wrap">
            <h1><?php _e('Takvim Yönetimi', 'school-form-plugin'); ?></h1>
            <p class="description"><?php _e('Salı ve Perşembe günlerine tıklayarak günü açabilir veya kapatabilirsiniz. Kapalı günlerde randevu alınamaz.', 'school-form-plugin'); ?></p>
            <div id="sf-admin-calendar" class="sf-admin-calendar"></div>
            
            <!-- Katılımcı Modal -->
            <div id="participants-modal" style="display:none; position:fixed; z-index:10000; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.6);">
                <div style="background:#fff; margin:5% auto; padding:30px; max-width:600px; border-radius:12px; box-shadow:0 10px 40px rgba(0,0,0,0.2); position:relative;">
                    <button type="button" id="close-participants-modal" style="position:absolute; top:15px; right:15px; background:transparent; border:none; font-size:28px; cursor:pointer; color:#666;">&times;</button>
                    <h2 style="margin-top:0; color:#1f2937; font-size:22px; margin-bottom:20px;">Katılımcılar</h2>
                    <div id="participants-content" style="max-height:400px; overflow-y:auto;"></div>
                </div>
            </div>
            
            <div class="calendar-legend" style="margin-top:20px; padding:15px; background:#f9fafb; border-radius:8px;">
                <strong style="display:block; margin-bottom:10px;"><?php _e('Açıklama:', 'school-form-plugin'); ?></strong>
                <div style="display:flex; gap:20px; flex-wrap:wrap;">
                    <span><span class="legend-box" style="background:#dcfce7; border:2px solid #16a34a;"></span> <?php _e('Onaylı Randevu', 'school-form-plugin'); ?></span>
                    <span><span class="legend-box" style="background:#fef3c7; border:2px solid #f59e0b;"></span> <?php _e('Bekleyen Randevu', 'school-form-plugin'); ?></span>
                    <span><span class="legend-box" style="background:#f0f9ff; border:2px solid #3b82f6;"></span> <?php _e('Açık Gün (Salı/Perşembe)', 'school-form-plugin'); ?></span>
                    <span><span class="legend-box" style="background:#fee2e2; border:2px solid #dc2626; text-decoration:line-through;"></span> <?php _e('Kapalı Gün', 'school-form-plugin'); ?></span>
                </div>
            </div>
        </div>
        <style>
            .sf-admin-calendar { background:#fff; border:1px solid #e2e4e7; border-radius:12px; padding:20px; margin-top:20px; box-shadow:0 1px 3px rgba(0,0,0,0.1); }
            .sf-cal-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; padding-bottom:15px; border-bottom:2px solid #e5e7eb; }
            .sf-cal-title { font-size:20px; font-weight:600; color:#1f2937; }
            .sf-cal-grid { display:grid; grid-template-columns: repeat(7, 1fr); gap:8px; }
            .sf-cal-day, .sf-cal-head { text-align:center; padding:12px 8px; border-radius:8px; font-size:14px; }
            .sf-cal-head { font-weight:600; color:#6b7280; background:#f8f9fa; }
            .sf-cal-day.empty { background:transparent; border:none; }
            .sf-cal-day.cell { background:#f9fafb; border:2px solid #e5e7eb; cursor:pointer; position:relative; min-height:60px; display:flex; align-items:center; justify-content:center; transition:all 0.2s; }
            .sf-cal-day.cell:hover { transform:translateY(-2px); box-shadow:0 4px 6px rgba(0,0,0,0.1); }
            .sf-cal-day.cell.selectable { background:#f0f9ff; border-color:#3b82f6; color:#1e3a8a; font-weight:500; }
            .sf-cal-day.cell.selectable:hover { background:#dbeafe; }
            .sf-cal-day.cell.closed { background:#fee2e2; border-color:#dc2626; color:#991b1b; text-decoration:line-through; }
            .sf-cal-day.cell.closed:hover { background:#fecaca; }
            .sf-cal-day.cell.approved { background:#dcfce7; border-color:#16a34a; color:#166534; }
            .sf-cal-day.cell.pending { background:#fef3c7; border-color:#f59e0b; color:#92400e; }
            .sf-cal-day .day-number { font-size:16px; font-weight:600; }
            .sf-cal-day .status-indicator { position:absolute; top:4px; right:4px; width:8px; height:8px; border-radius:50%; }
            .sf-cal-day .status-indicator.approved { background:#16a34a; }
            .sf-cal-day .status-indicator.pending { background:#f59e0b; }
            .sf-cal-day .appointment-count { position:absolute; bottom:4px; right:4px; font-size:10px; background:#1f2937; color:#fff; padding:2px 6px; border-radius:10px; font-weight:600; }
            .sf-nav-btn { background:#fff; border:2px solid #e5e7eb; padding:8px 16px; border-radius:8px; cursor:pointer; font-size:16px; font-weight:600; transition:all 0.2s; }
            .sf-nav-btn:hover { background:#f3f4f6; border-color:#3b82f6; color:#3b82f6; }
            .legend-box { display:inline-block; width:20px; height:20px; border-radius:4px; margin-right:6px; vertical-align:middle; }
        </style>
        <script>
        (function initWhenReady(){
            if (typeof window.jQuery === 'undefined') { setTimeout(initWhenReady, 50); return; }
            jQuery(function($){
            var year = <?php echo (int) $year; ?>;
            var month = <?php echo (int) $month; ?>;
            var AJAX_URL = (window.schoolFormAdmin && schoolFormAdmin.ajaxUrl) ? schoolFormAdmin.ajaxUrl : '<?php echo admin_url('admin-ajax.php'); ?>';
            var ADMIN_NONCE = (window.schoolFormAdmin && schoolFormAdmin.nonce) ? schoolFormAdmin.nonce : '<?php echo wp_create_nonce('school_form_admin'); ?>';
            function renderCalendar(container, y, m, data){
                var monthNames = ['Ocak','Şubat','Mart','Nisan','Mayıs','Haziran','Temmuz','Ağustos','Eylül','Ekim','Kasım','Aralık'];
                var dayNames = ['Pzt','Sal','Çar','Per','Cum','Cmt','Paz'];
                var first = new Date(y, m-1, 1);
                var last = new Date(y, m, 0);
                var startOffset = (first.getDay()+6)%7;
                var daysInMonth = last.getDate();
                var today = new Date();
                today.setHours(0,0,0,0);
                var html = '';
                html += '<div class="sf-cal-header">' +
                        '<button class="sf-nav-btn prev">&laquo; Önceki</button>' +
                        '<div class="sf-cal-title">'+monthNames[m-1]+' '+y+'</div>' +
                        '<button class="sf-nav-btn next">Sonraki &raquo;</button>' +
                        '</div>';
                html += '<div class="sf-cal-grid">';
                for (var i=0;i<7;i++){ html += '<div class="sf-cal-head">'+dayNames[i]+'</div>'; }
                for (var e=0;e<startOffset;e++){ html += '<div class="sf-cal-day empty"></div>'; }
                for (var d=1; d<=daysInMonth; d++){
                    var date = new Date(y, m-1, d);
                    var dayOfWeek = date.getDay();
                    var ds = y+'-'+String(m).padStart(2,'0')+'-'+String(d).padStart(2,'0');
                    var isClosed = (data.closed_days||[]).indexOf(ds) !== -1;
                    var approved = (data.statuses && data.statuses[ds] && data.statuses[ds].approved) ? data.statuses[ds].approved : 0;
                    var pending = (data.statuses && data.statuses[ds] && data.statuses[ds].pending) ? data.statuses[ds].pending : 0;
                    var isAppointmentDay = (dayOfWeek === 2 || dayOfWeek === 4);
                    var classes = 'sf-cal-day cell';
                    if (isClosed) {
                        classes += ' closed';
                    } else if (isAppointmentDay) {
                        classes += ' selectable';
                        if (approved > 0) classes += ' approved';
                        else if (pending > 0) classes += ' pending';
                    }
                    html += '<div class="'+classes+'" data-date="'+ds+'" data-day-of-week="'+dayOfWeek+'">';
                    html += '<span class="day-number">'+d+'</span>';
                    if (approved > 0) {
                        html += '<span class="status-indicator approved"></span>';
                        html += '<span class="appointment-count">'+approved+'</span>';
                    } else if (pending > 0) {
                        html += '<span class="status-indicator pending"></span>';
                        html += '<span class="appointment-count">'+pending+'</span>';
                    }
                    html += '</div>';
                }
                html += '</div>';
                $(container).html(html);
            }
            function loadData(){
                return $.post(AJAX_URL, {
                    action: 'get_admin_calendar_data',
                    nonce: ADMIN_NONCE,
                    year: year,
                    month: month
                });
            }
            function refresh(){
                loadData().done(function(resp){
                    if (resp && resp.success){
                        renderCalendar('#sf-admin-calendar', year, month, resp.data || {});
                    }
                });
            }
            $(document).on('click', '#sf-admin-calendar .sf-nav-btn.prev', function(){ month--; if (month<1){ month=12; year--; } refresh(); });
            $(document).on('click', '#sf-admin-calendar .sf-nav-btn.next', function(){ month++; if (month>12){ month=1; year++; } refresh(); });
            $(document).on('click', '#sf-admin-calendar .sf-cal-day.cell', function(){
                var ds = $(this).data('date');
                var dayOfWeek = $(this).data('day-of-week');
                var $cell = $(this);
                
                // Eğer onaylı veya bekleyen randevu varsa katılımcıları göster
                if ($cell.hasClass('approved') || $cell.hasClass('pending')) {
                    showParticipants(ds);
                    return;
                }
                
                // Salı/Perşembe günlerinde gün kapatma/açma
                if (dayOfWeek !== 2 && dayOfWeek !== 4) {
                    alert('Yalnızca Salı ve Perşembe günleri açılıp kapatılabilir.');
                    return;
                }
                $cell.css('opacity', '0.6');
                $.post(AJAX_URL, { action: 'toggle_day_status', nonce: ADMIN_NONCE, date: ds }, function(resp){
                    if (resp && resp.success){
                        if (resp.data.closed){ 
                            $cell.removeClass('selectable approved pending').addClass('closed');
                        } else { 
                            $cell.removeClass('closed').addClass('selectable');
                        }
                    }
                    $cell.css('opacity', '1');
                });
            });
            
            function showParticipants(date) {
                $('#participants-content').html('<p style="text-align:center; padding:20px;">Yükleniyor...</p>');
                $('#participants-modal').fadeIn(200);
                
                $.post(AJAX_URL, { action: 'get_day_participants', nonce: ADMIN_NONCE, date: date }, function(resp){
                    if (resp && resp.success && resp.data) {
                        var html = '';
                        if (resp.data.length === 0) {
                            html = '<p style="text-align:center; color:#666;">Bu tarihte katılımcı bulunmuyor.</p>';
                        } else {
                            html += '<div style="display:flex; flex-direction:column; gap:15px;">';
                            resp.data.forEach(function(p, idx) {
                                var statusColor = p.status === 'approved' ? '#16a34a' : (p.status === 'pending' ? '#f59e0b' : '#dc2626');
                                var statusText = p.status === 'approved' ? 'Onaylı' : (p.status === 'pending' ? 'Beklemede' : 'Reddedildi');
                                html += '<div style="border:1px solid #e5e7eb; border-radius:8px; padding:15px; background:#f9fafb;">';
                                html += '<div style="display:flex; justify-content:space-between; align-items:start; margin-bottom:10px;">';
                                html += '<strong style="font-size:16px; color:#1f2937;">' + (idx+1) + '. ' + p.school_name + '</strong>';
                                html += '<span style="background:'+statusColor+'; color:#fff; padding:4px 10px; border-radius:4px; font-size:11px; font-weight:600;">'+statusText+'</span>';
                                html += '</div>';
                                html += '<div style="font-size:13px; color:#4b5563; line-height:1.6;">';
                                html += '<p style="margin:4px 0;"><strong>Müdür:</strong> ' + p.principal_name + '</p>';
                                html += '<p style="margin:4px 0;"><strong>İl/İlçe:</strong> ' + p.province + ' / ' + p.district + '</p>';
                                html += '<p style="margin:4px 0;"><strong>Öğretmen:</strong> ' + p.contact_teacher + '</p>';
                                html += '<p style="margin:4px 0;"><strong>Telefon:</strong> ' + p.contact_phone + '</p>';
                                html += '<p style="margin:4px 0;"><strong>Saat:</strong> ' + p.appointment_time + '</p>';
                                html += '<p style="margin:4px 0;"><strong>Öğrenci Sayısı:</strong> ' + p.student_count + '</p>';
                                html += '</div>';
                                html += '</div>';
                            });
                            html += '</div>';
                        }
                        $('#participants-content').html(html);
                    } else {
                        $('#participants-content').html('<p style="text-align:center; color:#dc2626;">Veriler yüklenemedi.</p>');
                    }
                });
            }
            
            $(document).on('click', '#close-participants-modal, #participants-modal', function(e){
                if (e.target.id === 'close-participants-modal' || e.target.id === 'participants-modal') {
                    $('#participants-modal').fadeOut(200);
                }
            });
            refresh();
            });
        })();
        </script>
        <?php
    }

    public function get_admin_calendar_data() {
        if (!wp_verify_nonce($_POST['nonce'], 'school_form_admin')) {
            wp_send_json_error(__('Güvenlik kontrolü başarısız.', 'school-form-plugin'));
        }
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Yetkiniz bulunmuyor.', 'school-form-plugin'));
        }
        $year = isset($_POST['year']) ? intval($_POST['year']) : 0;
        $month = isset($_POST['month']) ? intval($_POST['month']) : 0;
        if ($year <= 0 || $month < 1 || $month > 12) {
            wp_send_json_error(__('Geçersiz istek.', 'school-form-plugin'));
        }
        $statuses = $this->database->get_calendar_statuses_by_month($year, $month);
        $closed = $this->database->get_closed_days_by_month($year, $month);
        wp_send_json_success(array('statuses' => $statuses, 'closed_days' => $closed));
    }

    public function toggle_day_status() {
        if (!wp_verify_nonce($_POST['nonce'], 'school_form_admin')) {
            wp_send_json_error(__('Güvenlik kontrolü başarısız.', 'school-form-plugin'));
        }
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Yetkiniz bulunmuyor.', 'school-form-plugin'));
        }
        $date = isset($_POST['date']) ? sanitize_text_field($_POST['date']) : '';
        if (!$date || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            wp_send_json_error(__('Geçersiz tarih.', 'school-form-plugin'));
        }
        $closed = $this->database->toggle_day_closed($date);
        wp_send_json_success(array('closed' => (bool) $closed));
    }

    /**
     * Belirli bir tarihteki katılımcıları getir (AJAX)
     */
    public function get_day_participants() {
        if (!wp_verify_nonce($_POST['nonce'], 'school_form_admin')) {
            wp_send_json_error(__('Güvenlik kontrolü başarısız.', 'school-form-plugin'));
        }
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Yetkiniz bulunmuyor.', 'school-form-plugin'));
        }
        
        $date = isset($_POST['date']) ? sanitize_text_field($_POST['date']) : '';
        if (!$date || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            wp_send_json_error(__('Geçersiz tarih.', 'school-form-plugin'));
        }
        
        $appointments = $this->database->get_appointments_by_date($date);
        
        // Veriyi düzenle
        $participants = array();
        foreach ($appointments as $apt) {
            $participants[] = array(
                'id' => $apt->id,
                'school_name' => $apt->school_name,
                'principal_name' => $apt->school_principal,
                'province' => $apt->province,
                'district' => $apt->district,
                'contact_teacher' => $apt->teacher_name,
                'contact_phone' => $apt->school_phone,
                'appointment_time' => $apt->appointment_time,
                'student_count' => $apt->student_count,
                'status' => $apt->status
            );
        }
        
        wp_send_json_success($participants);
    }

    /**
     * Veritabanı tablosunu manuel olarak oluştur
     */
    public function create_database_table() {
        // Nonce kontrolü
        if (!wp_verify_nonce($_POST['nonce'], 'create_table_nonce')) {
            wp_send_json_error(__('Güvenlik kontrolü başarısız.', 'school-form-plugin'));
        }
        
        // Yetki kontrolü
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Bu işlem için yetkiniz yok.', 'school-form-plugin'));
        }
        
        // Tabloyu oluştur
        $this->database->create_table();
        
        wp_send_json_success(__('Veritabanı tablosu başarıyla oluşturuldu.', 'school-form-plugin'));
    }
}
