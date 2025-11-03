<?php
/**
 * Admin List Template
 * 
 * Bu şablon admin panelinde form verilerini listelemek için kullanılır.
 * 
 * @package SchoolFormPlugin
 * @var array $results Form verileri
 * @var int $total_items Toplam kayıt sayısı
 * @var int $total_pages Toplam sayfa sayısı
 * @var int $current_page Mevcut sayfa
 * @var string $search Arama sorgusu
 */

// Doğrudan erişimi engelle
if (!defined('ABSPATH')) {
    exit;
}

// Güvenlik kontrolü
if (!current_user_can('manage_options')) {
    wp_die(__('Bu sayfaya erişim yetkiniz bulunmuyor.', 'school-form-plugin'));
}
?>

<div class="wrap school-forms-admin">
    <h1 class="wp-heading-inline">
        <?php _e('Okul Form Verileri', 'school-form-plugin'); ?>
        <span class="title-count">(<?php echo number_format_i18n($total_items); ?>)</span>
    </h1>
    <?php if (isset($db_ready) && !$db_ready): ?>
        <div class="notice notice-warning">
            <p><?php _e('Veritabanı tablosu bulunamadı. Lütfen tabloyu oluşturun.', 'school-form-plugin'); ?></p>
            <p>
                <button type="button" id="create-table-btn" class="button button-primary">
                    <?php _e('Veritabanı Tablosunu Oluştur', 'school-form-plugin'); ?>
                </button>
            </p>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_GET['deleted']) && $_GET['deleted'] === '1'): ?>
        <div class="notice notice-success is-dismissible">
            <p><?php _e('Kayıt başarıyla silindi.', 'school-form-plugin'); ?></p>
        </div>
    <?php endif; ?>
    
    <hr class="wp-header-end">
    
    <!-- Arama ve Filtreler -->
    <div class="search-filter-section">
        <form method="get" class="search-form">
            <input type="hidden" name="page" value="school-forms">
            
            <div class="search-box">
                <label class="screen-reader-text" for="post-search-input">
                    <?php _e('Form verilerinde ara:', 'school-form-plugin'); ?>
                </label>
                <input 
                    type="search" 
                    id="post-search-input" 
                    name="s" 
                    value="<?php echo esc_attr($search); ?>" 
                    placeholder="<?php esc_attr_e('Okul adı veya sınıf numarası ara...', 'school-form-plugin'); ?>"
                >
                <input 
                    type="submit" 
                    id="search-submit" 
                    class="button" 
                    value="<?php esc_attr_e('Ara', 'school-form-plugin'); ?>"
                >
                
                <?php if (!empty($search)): ?>
                    <a href="<?php echo admin_url('admin.php?page=school-forms'); ?>" class="button">
                        <?php _e('Temizle', 'school-form-plugin'); ?>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
    
    <!-- Üst Eylem Çubuğu -->
    <div class="tablenav top">
        <div class="alignleft actions bulkactions">
            <label for="bulk-action-selector-top" class="screen-reader-text">
                <?php _e('Toplu eylem seç', 'school-form-plugin'); ?>
            </label>
            <select name="action" id="bulk-action-selector-top">
                <option value="-1"><?php _e('Toplu Eylemler', 'school-form-plugin'); ?></option>
                <option value="delete"><?php _e('Sil', 'school-form-plugin'); ?></option>
                <option value="export"><?php _e('Dışa Aktar', 'school-form-plugin'); ?></option>
            </select>
            <input type="submit" id="doaction" class="button action" value="<?php esc_attr_e('Uygula', 'school-form-plugin'); ?>">
            
            <div class="alignleft actions">
                <?php if (!empty($search)): ?>
                    <p class="search-results-info">
                        <strong>
                            <?php printf(
                                _n(
                                    '"%2$s" için %1$s sonuç bulundu',
                                    '"%2$s" için %1$s sonuç bulundu',
                                    $total_items,
                                    'school-form-plugin'
                                ),
                                number_format_i18n($total_items),
                                esc_html($search)
                            ); ?>
                        </strong>
                    </p>
                <?php else: ?>
                    <p class="total-items-info">
                        <?php printf(
                            _n(
                                'Toplam %s kayıt',
                                'Toplam %s kayıt',
                                $total_items,
                                'school-form-plugin'
                            ),
                            number_format_i18n($total_items)
                        ); ?>
                    </p>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="alignright actions">
            <button type="button" id="export-data" class="button button-secondary">
                <span class="dashicons dashicons-download" style="vertical-align: middle;"></span>
                <?php _e('CSV Olarak Dışa Aktar', 'school-form-plugin'); ?>
            </button>
            
            <button type="button" id="refresh-data" class="button button-secondary" onclick="location.reload();">
                <span class="dashicons dashicons-update" style="vertical-align: middle;"></span>
                <?php _e('Yenile', 'school-form-plugin'); ?>
            </button>
        </div>
        
        <?php if ($total_pages > 1): ?>
            <div class="tablenav-pages">
                <span class="displaying-num">
                    <?php printf(
                        _n(
                            '%s öğe',
                            '%s öğe',
                            $total_items,
                            'school-form-plugin'
                        ),
                        number_format_i18n($total_items)
                    ); ?>
                </span>
                
                <?php
                $page_links = paginate_links(array(
                    'base' => add_query_arg('paged', '%#%'),
                    'format' => '',
                    'prev_text' => '&lsaquo;',
                    'next_text' => '&rsaquo;',
                    'total' => $total_pages,
                    'current' => $current_page,
                    'show_all' => false,
                    'end_size' => 1,
                    'mid_size' => 2,
                    'type' => 'plain'
                ));
                
                if ($page_links) {
                    echo '<span class="pagination-links">' . $page_links . '</span>';
                }
                ?>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Ana Tablo -->
    <table class="wp-list-table widefat fixed striped table-view-list">
        <thead>
            <tr>
                <td id="cb" class="manage-column column-cb check-column">
                    <label class="screen-reader-text" for="cb-select-all-1">
                        <?php _e('Tümünü seç', 'school-form-plugin'); ?>
                    </label>
                    <input id="cb-select-all-1" type="checkbox">
                </td>
                <th scope="col" id="id" class="manage-column column-id column-primary sortable">
                    <a href="<?php echo esc_url(add_query_arg(array('orderby' => 'id', 'order' => 'desc'))); ?>">
                        <span><?php _e('ID', 'school-form-plugin'); ?></span>
                        <span class="sorting-indicator"></span>
                    </a>
                </th>
                <th scope="col" id="school" class="manage-column column-school sortable">
                    <a href="<?php echo esc_url(add_query_arg(array('orderby' => 'school_name', 'order' => 'asc'))); ?>">
                        <span><?php _e('Okul Adı', 'school-form-plugin'); ?></span>
                        <span class="sorting-indicator"></span>
                    </a>
                </th>
                <th scope="col" id="class" class="manage-column column-class sortable">
                    <a href="<?php echo esc_url(add_query_arg(array('orderby' => 'class_number', 'order' => 'asc'))); ?>">
                        <span><?php _e('Sınıf', 'school-form-plugin'); ?></span>
                        <span class="sorting-indicator"></span>
                    </a>
                </th>
                <th scope="col" id="date" class="manage-column column-date sortable">
                    <a href="<?php echo esc_url(add_query_arg(array('orderby' => 'submission_date', 'order' => 'desc'))); ?>">
                        <span><?php _e('Gönderim Tarihi', 'school-form-plugin'); ?></span>
                        <span class="sorting-indicator"></span>
                    </a>
                </th>
                <th scope="col" id="ip" class="manage-column column-ip">
                    <?php _e('IP Adresi', 'school-form-plugin'); ?>
                </th>
                <th scope="col" id="actions" class="manage-column column-actions">
                    <?php _e('İşlemler', 'school-form-plugin'); ?>
                </th>
            </tr>
        </thead>
        
        <tbody id="the-list">
            <?php if (!empty($results)): ?>
                <?php foreach ($results as $row): ?>
                    <tr id="post-<?php echo esc_attr($row->id); ?>" class="iedit author-self level-0 post-<?php echo esc_attr($row->id); ?> type-post status-publish format-standard hentry">
                        <th scope="row" class="check-column">
                            <label class="screen-reader-text" for="cb-select-<?php echo esc_attr($row->id); ?>">
                                <?php printf(__('"%s" seç', 'school-form-plugin'), esc_html($row->school_name)); ?>
                            </label>
                            <input id="cb-select-<?php echo esc_attr($row->id); ?>" type="checkbox" name="post[]" value="<?php echo esc_attr($row->id); ?>">
                            <div class="locked-indicator">
                                <span class="locked-indicator-icon" aria-hidden="true"></span>
                                <span class="screen-reader-text"><?php _e('Kilitli', 'school-form-plugin'); ?></span>
                            </div>
                        </th>
                        
                        <td class="id column-id column-primary" data-colname="<?php esc_attr_e('ID', 'school-form-plugin'); ?>">
                            <strong>#<?php echo esc_html($row->id); ?></strong>
                            
                            <div class="row-actions">
                                <span class="view">
                                    <a href="#" class="view-details" data-id="<?php echo esc_attr($row->id); ?>" aria-label="<?php printf(__('"%s" detaylarını görüntüle', 'school-form-plugin'), esc_attr($row->school_name)); ?>">
                                        <?php _e('Detaylar', 'school-form-plugin'); ?>
                                    </a> |
                                </span>
                                <span class="trash">
                                    <a href="<?php echo wp_nonce_url(
                                        admin_url('admin.php?page=school-forms&action=delete&id=' . $row->id),
                                        'delete_entry_' . $row->id
                                    ); ?>" 
                                    class="submitdelete" 
                                    aria-label="<?php printf(__('"%s" kaydını sil', 'school-form-plugin'), esc_attr($row->school_name)); ?>"
                                    onclick="return confirm('<?php esc_attr_e('Bu kaydı silmek istediğinizden emin misiniz?', 'school-form-plugin'); ?>')">
                                        <?php _e('Sil', 'school-form-plugin'); ?>
                                    </a>
                                </span>
                            </div>
                            
                            <button type="button" class="toggle-row">
                                <span class="screen-reader-text"><?php _e('Daha fazla detay göster', 'school-form-plugin'); ?></span>
                            </button>
                        </td>
                        
                        <td class="school column-school" data-colname="<?php esc_attr_e('Okul Adı', 'school-form-plugin'); ?>">
                            <strong class="school-name">
                                <?php echo esc_html($row->school_name); ?>
                            </strong>
                            
                            <?php if (strlen($row->school_name) > 50): ?>
                                <div class="school-name-full" style="display: none;">
                                    <?php echo esc_html($row->school_name); ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        
                        <td class="class column-class" data-colname="<?php esc_attr_e('Sınıf', 'school-form-plugin'); ?>">
                            <span class="class-number">
                                <?php echo esc_html($row->class_number); ?>. Sınıf
                            </span>
                        </td>
                        
                        <td class="date column-date" data-colname="<?php esc_attr_e('Gönderim Tarihi', 'school-form-plugin'); ?>">
                            <abbr title="<?php echo esc_attr(mysql2date('c', $row->submission_date)); ?>">
                                <?php echo esc_html(mysql2date('d.m.Y H:i', $row->submission_date)); ?>
                            </abbr>
                            
                            <div class="date-relative">
                                <?php
                                $time_diff = human_time_diff(strtotime($row->submission_date), current_time('timestamp'));
                                printf(__('%s önce', 'school-form-plugin'), $time_diff);
                                ?>
                            </div>
                        </td>
                        
                        <td class="ip column-ip" data-colname="<?php esc_attr_e('IP Adresi', 'school-form-plugin'); ?>">
                            <code class="ip-address"><?php echo esc_html($row->ip_address); ?></code>
                        </td>
                        
                        <td class="actions column-actions" data-colname="<?php esc_attr_e('İşlemler', 'school-form-plugin'); ?>">
                            <div class="action-buttons">
                                <button type="button" class="button button-small view-details" data-id="<?php echo esc_attr($row->id); ?>">
                                    <span class="dashicons dashicons-visibility"></span>
                                    <span class="screen-reader-text"><?php _e('Detayları görüntüle', 'school-form-plugin'); ?></span>
                                </button>
                                
                                <a href="<?php echo wp_nonce_url(
                                    admin_url('admin.php?page=school-forms&action=delete&id=' . $row->id),
                                    'delete_entry_' . $row->id
                                ); ?>" 
                                class="button button-small button-link-delete"
                                onclick="return confirm('<?php esc_attr_e('Bu kaydı silmek istediğinizden emin misiniz?', 'school-form-plugin'); ?>')">
                                    <span class="dashicons dashicons-trash"></span>
                                    <span class="screen-reader-text"><?php _e('Sil', 'school-form-plugin'); ?></span>
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr class="no-items">
                    <td class="colspanchange" colspan="7">
                        <div class="no-items-message">
                            <?php if (!empty($search)): ?>
                                <p><?php printf(__('"%s" araması için sonuç bulunamadı.', 'school-form-plugin'), esc_html($search)); ?></p>
                                <p>
                                    <a href="<?php echo admin_url('admin.php?page=school-forms'); ?>" class="button">
                                        <?php _e('Tüm kayıtları görüntüle', 'school-form-plugin'); ?>
                                    </a>
                                </p>
                            <?php else: ?>
                                <p><?php _e('Henüz form verisi bulunmuyor.', 'school-form-plugin'); ?></p>
                                <p><?php _e('Form gönderildiğinde veriler burada görünecektir.', 'school-form-plugin'); ?></p>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
        
        <tfoot>
            <tr>
                <td class="manage-column column-cb check-column">
                    <label class="screen-reader-text" for="cb-select-all-2">
                        <?php _e('Tümünü seç', 'school-form-plugin'); ?>
                    </label>
                    <input id="cb-select-all-2" type="checkbox">
                </td>
                <th scope="col" class="manage-column column-id column-primary">
                    <?php _e('ID', 'school-form-plugin'); ?>
                </th>
                <th scope="col" class="manage-column column-school">
                    <?php _e('Okul Adı', 'school-form-plugin'); ?>
                </th>
                <th scope="col" class="manage-column column-class">
                    <?php _e('Sınıf', 'school-form-plugin'); ?>
                </th>
                <th scope="col" class="manage-column column-date">
                    <?php _e('Gönderim Tarihi', 'school-form-plugin'); ?>
                </th>
                <th scope="col" class="manage-column column-ip">
                    <?php _e('IP Adresi', 'school-form-plugin'); ?>
                </th>
                <th scope="col" class="manage-column column-actions">
                    <?php _e('İşlemler', 'school-form-plugin'); ?>
                </th>
            </tr>
        </tfoot>
    </table>
    
    <!-- Alt Eylem Çubuğu -->
    <div class="tablenav bottom">
        <div class="alignleft actions bulkactions">
            <label for="bulk-action-selector-bottom" class="screen-reader-text">
                <?php _e('Toplu eylem seç', 'school-form-plugin'); ?>
            </label>
            <select name="action2" id="bulk-action-selector-bottom">
                <option value="-1"><?php _e('Toplu Eylemler', 'school-form-plugin'); ?></option>
                <option value="delete"><?php _e('Sil', 'school-form-plugin'); ?></option>
                <option value="export"><?php _e('Dışa Aktar', 'school-form-plugin'); ?></option>
            </select>
            <input type="submit" id="doaction2" class="button action" value="<?php esc_attr_e('Uygula', 'school-form-plugin'); ?>">
        </div>
        
        <?php if ($total_pages > 1): ?>
            <div class="tablenav-pages">
                <span class="displaying-num">
                    <?php printf(
                        _n(
                            '%s öğe',
                            '%s öğe',
                            $total_items,
                            'school-form-plugin'
                        ),
                        number_format_i18n($total_items)
                    ); ?>
                </span>
                
                <?php
                $page_links = paginate_links(array(
                    'base' => add_query_arg('paged', '%#%'),
                    'format' => '',
                    'prev_text' => '&lsaquo;',
                    'next_text' => '&rsaquo;',
                    'total' => $total_pages,
                    'current' => $current_page,
                    'show_all' => false,
                    'end_size' => 1,
                    'mid_size' => 2,
                    'type' => 'plain'
                ));
                
                if ($page_links) {
                    echo '<span class="pagination-links">' . $page_links . '</span>';
                }
                ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Detay Modal -->
<div id="entry-details-modal" class="entry-modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h2><?php _e('Kayıt Detayları', 'school-form-plugin'); ?></h2>
            <button type="button" class="modal-close">&times;</button>
        </div>
        <div class="modal-body">
            <!-- AJAX ile doldurulacak -->
        </div>
    </div>
</div>

<style>
/* Modal Styles */
.entry-modal {
    position: fixed;
    z-index: 100000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
}

.modal-content {
    background-color: #fefefe;
    margin: 5% auto;
    padding: 0;
    border: 1px solid #888;
    width: 80%;
    max-width: 600px;
    border-radius: 4px;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
}

.modal-header {
    padding: 20px;
    background-color: #f1f1f1;
    border-bottom: 1px solid #ddd;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-header h2 {
    margin: 0;
}

.modal-close {
    background: none;
    border: none;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
    color: #aaa;
}

.modal-close:hover {
    color: #000;
}

.modal-body {
    padding: 20px;
}
</style>
