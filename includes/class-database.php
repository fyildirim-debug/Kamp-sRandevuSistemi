<?php
/**
 * Randevu Sistemi Veritabanı İşlemleri Sınıfı
 * 
 * @package SchoolFormPlugin
 */

// Doğrudan erişimi engelle
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Randevu Sistemi Veritabanı İşlemleri Sınıfı
 */
class SchoolForm_Database {
    
    /**
     * Veritabanı tablo adı
     */
    private $table_name;
    
    /**
     * Eski tablo adı (migrasyon için)
     */
    private $old_table_name;
    
    /**
     * WordPress veritabanı nesnesi
     */
    private $wpdb;
    
    /**
     * Constructor
     */
    public function __construct() {
        global $wpdb;
        $this->wpdb = $wpdb;
        $this->table_name = $wpdb->prefix . 'appointment_requests';
        $this->old_table_name = $wpdb->prefix . 'school_forms'; // Eski tablo
    }
    
    /**
     * Tablo var mı?
     *
     * @return bool
     */
    public function table_exists() {
        // wpdb->get_var ile SHOW TABLES LIKE kullanıyoruz
        $table = $this->wpdb->get_var("SHOW TABLES LIKE '{$this->table_name}'");
        return $table === $this->table_name;
    }
    
    /**
     * Gerekirse tabloyu oluştur
     */
    private function maybe_create_table() {
        if (!$this->table_exists()) {
            $this->create_table();
        }
    }
    
    /**
     * Yeni randevu sistemi veritabanı tablosunu oluştur
     */
    public function create_table() {
        $charset_collate = $this->wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE {$this->table_name} (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            
            -- Randevu Bilgileri
            appointment_date DATE NOT NULL,
            appointment_time VARCHAR(20) NOT NULL,
            status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
            
            -- Okul Bilgileri
            school_name VARCHAR(200) NOT NULL,
            school_principal VARCHAR(100) NOT NULL,
            school_phone VARCHAR(20) NOT NULL,
            school_email VARCHAR(100) NOT NULL,
            
            -- Öğretmen İletişim
            teacher_name VARCHAR(100) NOT NULL,
            teacher_phone VARCHAR(20) NOT NULL,
            teacher_email VARCHAR(100) NOT NULL,
            
            -- Öğrenci Bilgileri
            student_count INT(5) NOT NULL,
            student_grade VARCHAR(20) NOT NULL,
            
            -- Kullanıcı notları
            special_requests TEXT NULL,
            
            -- Lokasyon
            province VARCHAR(50) NOT NULL,
            district VARCHAR(50) NOT NULL,
            
            -- Sistem Bilgileri
            submission_date DATETIME DEFAULT CURRENT_TIMESTAMP,
            approval_date DATETIME NULL,
            ip_address VARCHAR(45) NOT NULL,
            user_agent TEXT,
            
            -- Admin Notları
            admin_notes TEXT NULL,
            rejection_reason TEXT NULL,
            
            PRIMARY KEY (id),
            KEY appointment_date (appointment_date),
            KEY status (status),
            KEY province (province),
            KEY district (district),
            KEY submission_date (submission_date)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
        
        // Eski tablodan veri migrasyonu (varsa)
        $this->migrate_old_data();
    }
    
    /**
     * Eski tablodan veri migrasyonu
     */
    private function migrate_old_data() {
        // Eski tablo var mı kontrol et
        $old_table_exists = $this->wpdb->get_var("SHOW TABLES LIKE '{$this->old_table_name}'") == $this->old_table_name;
        
        if ($old_table_exists) {
            // Eski verileri al
            $old_data = $this->wpdb->get_results("SELECT * FROM {$this->old_table_name}");
            
            // Eski verileri yeni tabloya aktar (demo veriler olarak)
            foreach ($old_data as $row) {
                $this->save_appointment_data(array(
                    'appointment_date' => date('Y-m-d', strtotime('+7 days')), // Gelecek hafta
                    'appointment_time' => '10:00 - 12:00',
                    'school_name' => $row->school_name,
                    'school_principal' => 'Migrated Data',
                    'school_phone' => '0000000000',
                    'school_email' => 'migrated@example.com',
                    'teacher_name' => 'Migrated Teacher',
                    'teacher_phone' => '0000000000',
                    'teacher_email' => 'teacher@example.com',
                    'student_count' => 25,
                    'student_grade' => $row->class_number,
                    'province' => 'İstanbul',
                    'district' => 'Kadıköy',
                    'status' => 'pending'
                ));
            }
        }
    }
    
    /**
     * Randevu verilerini kaydet
     */
    public function save_appointment_data($data) {
        // Tablo yoksa önce oluşturmayı dene
        $this->maybe_create_table();
        $result = $this->wpdb->insert(
            $this->table_name,
            array(
                'appointment_date' => sanitize_text_field($data['appointment_date']),
                'appointment_time' => sanitize_text_field($data['appointment_time']),
                'school_name' => sanitize_text_field($data['school_name']),
                'school_principal' => sanitize_text_field($data['school_principal']),
                'school_phone' => sanitize_text_field($data['school_phone']),
                'school_email' => sanitize_email($data['school_email']),
                'teacher_name' => sanitize_text_field($data['teacher_name']),
                'teacher_phone' => sanitize_text_field($data['teacher_phone']),
                'teacher_email' => sanitize_email($data['teacher_email']),
                'student_count' => intval($data['student_count']),
                'student_grade' => sanitize_text_field($data['student_grade']),
                'province' => sanitize_text_field($data['province']),
                'district' => sanitize_text_field($data['district']),
                'status' => isset($data['status']) ? sanitize_text_field($data['status']) : 'pending',
                'ip_address' => $_SERVER['REMOTE_ADDR'],
                'user_agent' => $_SERVER['HTTP_USER_AGENT']
            ),
            array('%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s')
        );
        
        return $result !== false ? $this->wpdb->insert_id : false;
    }
    
    /**
     * Form verisini kaydet (geriye uyumluluk için)
     */
    public function insert_form_data($school_name, $class_number, $ip_address = '') {
        return $this->save_appointment_data(array(
            'appointment_date' => date('Y-m-d', strtotime('+7 days')),
            'appointment_time' => '10:00 - 12:00',
            'school_name' => $school_name,
            'school_principal' => 'Legacy Data',
            'school_phone' => '0000000000',
            'school_email' => 'legacy@example.com',
            'teacher_name' => 'Legacy Teacher',
            'teacher_phone' => '0000000000',
            'teacher_email' => 'teacher@example.com',
            'student_count' => 25,
            'student_grade' => $class_number,
            'province' => 'İstanbul',
            'district' => 'Kadıköy'
        ));
    }
    
    /**
     * Tüm randevu verilerini getir
     */
    public function get_all_appointments($status = null, $limit = null) {
        if (!$this->table_exists()) {
            return array();
        }
        $where = '';
        if ($status) {
            $where = $this->wpdb->prepare(" WHERE status = %s", $status);
        }
        
        $limit_clause = '';
        if ($limit) {
            $limit_clause = $this->wpdb->prepare(" LIMIT %d", $limit);
        }
        
        // Alanları beklenen isimlerle alias’layarak döndür
        $sql = "SELECT 
                    id,
                    appointment_date,
                    appointment_time,
                    status,
                    school_name,
                    school_principal AS principal_name,
                    school_phone AS contact_phone,
                    school_email AS contact_email,
                    teacher_name AS contact_teacher,
                    teacher_phone,
                    teacher_email,
                    student_count,
                    student_grade AS grade_level,
                    province,
                    district,
                    special_requests,
                    submission_date AS created_at,
                    approval_date,
                    ip_address,
                    user_agent,
                    admin_notes,
                    rejection_reason
                FROM {$this->table_name}
                {$where}
                ORDER BY submission_date DESC
                {$limit_clause}";
        
        return $this->wpdb->get_results($sql);
    }

    /**
     * Yaklaşan randevuları getir
     */
    public function get_upcoming_appointments($limit = 5) {
        if (!$this->table_exists()) {
            return array();
        }

        $limit = intval($limit);
        if ($limit <= 0) {
            $limit = 5;
        }

        $sql = $this->wpdb->prepare(
            "SELECT 
                id,
                appointment_date,
                appointment_time,
                status,
                school_name,
                school_principal AS principal_name,
                province,
                district,
                student_count,
                submission_date AS created_at
            FROM {$this->table_name}
            WHERE appointment_date >= CURDATE()
            ORDER BY appointment_date ASC, appointment_time ASC
            LIMIT %d",
            $limit
        );

        return $this->wpdb->get_results($sql);
    }

    /**
     * Son onaylanan randevuları getir
     */
    public function get_recent_approved_appointments($limit = 5) {
        if (!$this->table_exists()) {
            return array();
        }

        $limit = intval($limit);
        if ($limit <= 0) {
            $limit = 5;
        }

        $sql = $this->wpdb->prepare(
            "SELECT 
                id,
                appointment_date,
                appointment_time,
                school_name,
                school_principal AS principal_name,
                student_count,
                approval_date,
                school_phone AS contact_phone,
                school_email AS contact_email
            FROM {$this->table_name}
            WHERE status = 'approved'
            ORDER BY COALESCE(approval_date, submission_date) DESC
            LIMIT %d",
            $limit
        );

        return $this->wpdb->get_results($sql);
    }

    /**
     * En çok başvuru yapılan ilk iller
     */
    public function get_top_provinces($limit = 5) {
        if (!$this->table_exists()) {
            return array();
        }

        $limit = intval($limit);
        if ($limit <= 0) {
            $limit = 5;
        }

        $sql = $this->wpdb->prepare(
            "SELECT province, COUNT(*) AS total
             FROM {$this->table_name}
             WHERE province IS NOT NULL AND province <> ''
             GROUP BY province
             ORDER BY total DESC
             LIMIT %d",
            $limit
        );

        return $this->wpdb->get_results($sql);
    }
    
    /**
     * Tüm form verilerini getir (sayfalama ile) - geriye uyumluluk için
     */
    public function get_form_data($per_page = 20, $offset = 0, $orderby = 'submission_date', $order = 'DESC') {
        if (!$this->table_exists()) {
            return array();
        }
        $allowed_orderby = array('id', 'school_name', 'class_number', 'submission_date');
        $allowed_order = array('ASC', 'DESC');
        
        if (!in_array($orderby, $allowed_orderby)) {
            $orderby = 'submission_date';
        }
        
        if (!in_array($order, $allowed_order)) {
            $order = 'DESC';
        }
        
        // ORDER BY için alias'ı gerçek kolona çevir
        if ($orderby === 'class_number') {
            $orderby = 'student_grade';
        }

        $query = $this->wpdb->prepare(
            "SELECT 
                id,
                school_name,
                student_grade,
                student_grade AS class_number,
                student_count,
                appointment_date,
                appointment_time,
                status,
                school_principal,
                school_phone,
                school_email,
                teacher_name,
                teacher_phone,
                teacher_email,
                province,
                district,
                special_requests,
                submission_date,
                ip_address
            FROM {$this->table_name}
            ORDER BY {$orderby} {$order}
            LIMIT %d OFFSET %d",
            $per_page,
            $offset
        );

        return $this->wpdb->get_results($query);
    }
    
    /**
     * Toplam kayıt sayısını getir
     * 
     * @return int Toplam kayıt sayısı
     */
    public function get_total_count() {
        if (!$this->table_exists()) {
            return 0;
        }
        return (int) $this->wpdb->get_var("SELECT COUNT(*) FROM {$this->table_name}");
    }
    
    /**
     * Belirli bir randevuyu getir
     */
    public function get_appointment($id) {
        if (!$this->table_exists()) {
            return null;
        }
        return $this->wpdb->get_row(
            $this->wpdb->prepare(
                "SELECT * FROM {$this->table_name} WHERE id = %d",
                $id
            )
        );
    }
    
    /**
     * Belirli bir kaydı getir (geriye uyumluluk için)
     */
    public function get_form_data_by_id($id) {
        if (!$this->table_exists()) {
            return null;
        }

        return $this->wpdb->get_row(
            $this->wpdb->prepare(
                "SELECT 
                    id,
                    school_name,
                    student_grade,
                    student_grade AS class_number,
                    student_count,
                    appointment_date,
                    appointment_time,
                    status,
                    school_principal,
                    school_phone,
                    school_email,
                    teacher_name,
                    teacher_phone,
                    teacher_email,
                    province,
                    district,
                    special_requests,
                    submission_date,
                    ip_address
                FROM {$this->table_name}
                WHERE id = %d",
                $id
            )
        );
    }
    
    /**
     * Randevu durumunu güncelle
     */
    public function update_appointment_status($id, $status, $admin_notes = '', $rejection_reason = '') {
        if (!$this->table_exists()) {
            return false;
        }
        // Status validation
        if (!in_array($status, ['pending', 'approved', 'rejected'])) {
            return false;
        }
        
        $update_data = array(
            'status' => $status
        );
        
        if ($status === 'approved') {
            $update_data['approval_date'] = current_time('mysql');
        }
        
        if (!empty($admin_notes)) {
            $update_data['admin_notes'] = $admin_notes;
        }
        
        if (!empty($rejection_reason)) {
            $update_data['rejection_reason'] = $rejection_reason;
        }
        
        $result = $this->wpdb->update(
            $this->table_name,
            $update_data,
            array('id' => $id),
            array('%s', '%s', '%s', '%s'),
            array('%d')
        );
        
        return $result !== false;
    }
    
    /**
     * Randevu sil
     */
    public function delete_appointment($id) {
        if (!$this->table_exists()) {
            return false;
        }
        return $this->wpdb->delete(
            $this->table_name,
            array('id' => $id),
            array('%d')
        );
    }
    
    /**
     * Kayıt sil (geriye uyumluluk için)
     */
    public function delete_form_data($id) {
        return $this->delete_appointment($id);
    }
    

    
    /**
     * İstatistikler getir
     */
    public function get_statistics() {
        if (!$this->table_exists()) {
            return array(
                'total' => 0,
                'pending' => 0,
                'approved' => 0,
                'rejected' => 0,
                'today' => 0,
                'this_week' => 0,
            );
        }
        return array(
            'total' => $this->wpdb->get_var("SELECT COUNT(*) FROM {$this->table_name}"),
            'pending' => $this->wpdb->get_var("SELECT COUNT(*) FROM {$this->table_name} WHERE status = 'pending'"),
            'approved' => $this->wpdb->get_var("SELECT COUNT(*) FROM {$this->table_name} WHERE status = 'approved'"),
            'rejected' => $this->wpdb->get_var("SELECT COUNT(*) FROM {$this->table_name} WHERE status = 'rejected'"),
            'today' => $this->wpdb->get_var("SELECT COUNT(*) FROM {$this->table_name} WHERE DATE(submission_date) = CURDATE()"),
            'this_week' => $this->wpdb->get_var("SELECT COUNT(*) FROM {$this->table_name} WHERE WEEK(submission_date) = WEEK(NOW())")
        );
    }
    
    /**
     * Arama yap (geriye uyumluluk için)
     */
    public function search_form_data($search_term, $per_page = 20, $offset = 0) {
        if (!$this->table_exists()) {
            return array();
        }
        $search_term = '%' . $this->wpdb->esc_like($search_term) . '%';
        
        return $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT * FROM {$this->table_name} 
                WHERE school_name LIKE %s OR student_grade LIKE %s 
                ORDER BY submission_date DESC 
                LIMIT %d OFFSET %d",
                $search_term,
                $search_term,
                $per_page,
                $offset
            )
        );
    }
    
    /**
     * Arama sonuç sayısını getir (geriye uyumluluk için)
     */
    public function get_search_count($search_term) {
        if (!$this->table_exists()) {
            return 0;
        }
        $search_term = '%' . $this->wpdb->esc_like($search_term) . '%';
        
        return (int) $this->wpdb->get_var(
            $this->wpdb->prepare(
                "SELECT COUNT(*) FROM {$this->table_name} 
                WHERE school_name LIKE %s OR student_grade LIKE %s",
                $search_term,
                $search_term
            )
        );
    }
    
    /**
     * Tabloyu sil
     */
    public function drop_table() {
        $this->wpdb->query("DROP TABLE IF EXISTS {$this->table_name}");
    }
    
    /**
     * Tablo adını getir
     */
    public function get_table_name() {
        return $this->table_name;
    }
    
    /**
     * Eski form verilerini getir (geriye uyumluluk için)
     */
    public function get_all_forms() {
        return $this->get_all_appointments();
    }
    
    /**
     * Eski form silme (geriye uyumluluk için)
     */
    public function delete_form($id) {
        return $this->delete_appointment($id);
    }
    
    /**
     * Randevuları getir (filtreleme ve sayfalama ile)
     */
    public function get_appointments($per_page = 20, $offset = 0, $status_filter = '', $date_filter = '', $search = '') {
        if (!$this->table_exists()) {
            return array();
        }
        $where_conditions = array();
        $where_values = array();
        
        // Durum filtresi
        if (!empty($status_filter)) {
            $where_conditions[] = "status = %s";
            $where_values[] = $status_filter;
        }
        
        // Tarih filtresi
        if (!empty($date_filter)) {
            $where_conditions[] = "appointment_date = %s";
            $where_values[] = $date_filter;
        }
        
        // Arama filtresi
        if (!empty($search)) {
            $search_term = '%' . $this->wpdb->esc_like($search) . '%';
            // Gerçek tablo alanlarına göre arama yap
            $where_conditions[] = "(school_name LIKE %s OR school_principal LIKE %s OR teacher_name LIKE %s)";
            $where_values[] = $search_term;
            $where_values[] = $search_term;
            $where_values[] = $search_term;
        }
        
        // WHERE koşullarını birleştir
        $where_clause = '';
        if (!empty($where_conditions)) {
            $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
        }
        
        // Beklenen alan adlarıyla alias’lı seçim ve doğru sıralama
        $query = "SELECT 
                        id,
                        appointment_date,
                        appointment_time,
                        status,
                        school_name,
                        school_principal AS principal_name,
                        school_phone AS contact_phone,
                        school_email AS contact_email,
                        teacher_name AS contact_teacher,
                        teacher_phone,
                        teacher_email,
                        student_count,
                        student_grade AS grade_level,
                        province,
                        district,
                        special_requests,
                        submission_date AS created_at,
                        approval_date,
                        ip_address,
                        user_agent,
                        admin_notes,
                        rejection_reason
                    FROM {$this->table_name}
                    {$where_clause}
                    ORDER BY submission_date DESC
                    LIMIT %d OFFSET %d";
        $where_values[] = $per_page;
        $where_values[] = $offset;
        
        if (!empty($where_values)) {
            return $this->wpdb->get_results(
                $this->wpdb->prepare($query, $where_values)
            );
        } else {
            return $this->wpdb->get_results($query);
        }
    }
    
    /**
     * Randevu sayısını getir (filtreleme ile)
     */
    public function get_appointments_count($status_filter = '', $date_filter = '', $search = '') {
        if (!$this->table_exists()) {
            return 0;
        }
        $where_conditions = array();
        $where_values = array();
        
        // Durum filtresi
        if (!empty($status_filter)) {
            $where_conditions[] = "status = %s";
            $where_values[] = $status_filter;
        }
        
        // Tarih filtresi
        if (!empty($date_filter)) {
            $where_conditions[] = "appointment_date = %s";
            $where_values[] = $date_filter;
        }
        
        // Arama filtresi
        if (!empty($search)) {
            $search_term = '%' . $this->wpdb->esc_like($search) . '%';
            $where_conditions[] = "(school_name LIKE %s OR school_principal LIKE %s OR teacher_name LIKE %s)";
            $where_values[] = $search_term;
            $where_values[] = $search_term;
            $where_values[] = $search_term;
        }
        
        // WHERE koşullarını birleştir
        $where_clause = '';
        if (!empty($where_conditions)) {
            $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
        }
        
        // Sorguyu hazırla
        $query = "SELECT COUNT(*) FROM {$this->table_name} {$where_clause}";
        
        if (!empty($where_values)) {
            return (int) $this->wpdb->get_var(
                $this->wpdb->prepare($query, $where_values)
            );
        } else {
            return (int) $this->wpdb->get_var($query);
        }
    }
    

    
    /**
     * Belirli bir tarih ve saatte randevu var mı kontrol et
     */
    public function check_appointment_availability($date, $time) {
        if (!$this->table_exists()) {
            // Tablo yoksa, çakışma olmadığını varsay ve form akışını engelleme
            return true;
        }
        if ($this->is_day_closed($date)) {
            return false;
        }
        $count = $this->wpdb->get_var(
            $this->wpdb->prepare(
                "SELECT COUNT(*) FROM {$this->table_name} 
                WHERE appointment_date = %s AND appointment_time = %s AND status != 'rejected'",
                $date,
                $time
            )
        );
        
        return (int) $count === 0;
    }
    
    /**
     * Belirli bir tarihte kaç randevu var
     */
    public function get_appointments_count_by_date($date) {
        if (!$this->table_exists()) {
            return 0;
        }
        return (int) $this->wpdb->get_var(
            $this->wpdb->prepare(
                "SELECT COUNT(*) FROM {$this->table_name} 
                WHERE appointment_date = %s AND status != 'rejected'",
                $date
            )
        );
    }
    
    /**
     * Belirli bir tarihte dolu olan saatleri getir
     */
    public function get_booked_times_by_date($date) {
        if (!$this->table_exists()) {
            return array();
        }
        return $this->wpdb->get_col(
            $this->wpdb->prepare(
                "SELECT appointment_time FROM {$this->table_name} 
                WHERE appointment_date = %s AND status != 'rejected'",
                $date
            )
        );
    }
    
    /**
     * Yaklaşan randevuları getir (e-posta bildirimleri için)
     */
    public function get_upcoming_appointments_for_notifications($days_ahead = 7) {
        if (!$this->table_exists()) {
            return array();
        }
        $start_date = date('Y-m-d');
        $end_date = date('Y-m-d', strtotime("+{$days_ahead} days"));
        
        return $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT * FROM {$this->table_name} 
                WHERE appointment_date BETWEEN %s AND %s 
                AND status = 'approved' 
                ORDER BY appointment_date ASC, appointment_time ASC",
                $start_date,
                $end_date
            )
        );
    }
    
    /**
     * Durum bazında randevu istatistikleri
     */
    public function get_appointment_statistics() {
        if (!$this->table_exists()) {
            return array(
                'total' => 0,
                'pending' => 0,
                'approved' => 0,
                'rejected' => 0,
                'this_month' => 0,
            );
        }
        $stats = array();
        
        // Toplam randevu sayısı
        $stats['total'] = (int) $this->wpdb->get_var("SELECT COUNT(*) FROM {$this->table_name}");
        
        // Durum bazında sayılar
        $status_counts = $this->wpdb->get_results(
            "SELECT status, COUNT(*) as count FROM {$this->table_name} GROUP BY status"
        );
        
        foreach ($status_counts as $status_count) {
            $stats[$status_count->status] = (int) $status_count->count;
        }
        
        // Bu ay randevu sayısı
        $stats['this_month'] = (int) $this->wpdb->get_var(
            $this->wpdb->prepare(
                "SELECT COUNT(*) FROM {$this->table_name} 
                WHERE YEAR(submission_date) = %d AND MONTH(submission_date) = %d",
                date('Y'),
                date('n')
            )
        );
        
        return $stats;
    }
    
    /**
     * Randevu detaylarını getir (modal için)
     */
    public function get_appointment_details($appointment_id) {
        if (!$this->table_exists()) {
            return null;
        }
        // Alias’lı alan adlarıyla tek bir kayıt döndür
        $sql = $this->wpdb->prepare(
            "SELECT 
                id,
                appointment_date,
                appointment_time,
                status,
                school_name,
                school_principal AS principal_name,
                school_phone AS contact_phone,
                school_email AS contact_email,
                teacher_name AS contact_teacher,
                teacher_phone,
                teacher_email,
                student_count,
                student_grade AS grade_level,
                province,
                district,
                special_requests,
                submission_date AS created_at,
                approval_date,
                ip_address,
                user_agent,
                admin_notes,
                rejection_reason
            FROM {$this->table_name}
            WHERE id = %d",
            $appointment_id
        );
        return $this->wpdb->get_row($sql);
    }

    /**
     * Yeni randevu talebini kaydet (frontend formundan gelen veri)
     */
    public function save_appointment_request($data) {
        // Tablo yoksa önce oluşturmayı dene
        $this->maybe_create_table();
        // İl kodunu ada çevir (gerekirse)
        $province = isset($data['province']) ? $data['province'] : '';
        if (is_numeric($province) || (is_string($province) && ctype_digit($province))) {
            if (class_exists('SchoolForm_LocationData')) {
                $province_name = SchoolForm_LocationData::get_province_name($province);
                if (!empty($province_name)) {
                    $province = $province_name;
                }
            }
        }

        $insert_data = array(
            'appointment_date' => sanitize_text_field($data['visit_date'] ?? ''),
            'appointment_time' => sanitize_text_field($data['visit_time'] ?? ''),
            'status' => sanitize_text_field($data['status'] ?? 'pending'),
            'school_name' => sanitize_text_field($data['school_name'] ?? ''),
            'school_principal' => sanitize_text_field($data['principal_name'] ?? ''),
            'school_phone' => sanitize_text_field($data['contact_phone'] ?? ''),
            'school_email' => sanitize_email($data['contact_email'] ?? ''),
            'teacher_name' => sanitize_text_field($data['contact_teacher'] ?? ''),
            'teacher_phone' => sanitize_text_field($data['teacher_phone'] ?? ''),
            'teacher_email' => sanitize_email($data['teacher_email'] ?? ''),
            'student_count' => intval($data['student_count'] ?? 0),
            'student_grade' => sanitize_text_field($data['grade_level'] ?? ''),
            'province' => sanitize_text_field($province),
            'district' => sanitize_text_field($data['district'] ?? ''),
            'special_requests' => isset($data['special_requests']) ? sanitize_textarea_field($data['special_requests']) : null,
            'ip_address' => isset($data['ip_address']) ? sanitize_text_field($data['ip_address']) : (isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : ''),
            'user_agent' => isset($data['user_agent']) ? sanitize_text_field($data['user_agent']) : (isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : ''),
        );

        // submission_date manuel sağlandıysa ekle
        if (!empty($data['submission_date'])) {
            $insert_data['submission_date'] = sanitize_text_field($data['submission_date']);
        }

        $formats = array(
            '%s','%s','%s',
            '%s','%s','%s','%s',
            '%s','%s','%s',
            '%d','%s','%s','%s','%s','%s','%s','%s'
        );

        $result = $this->wpdb->insert($this->table_name, $insert_data, $formats);
        return $result !== false ? $this->wpdb->insert_id : false;
    }
    
    /**
     * Belirli bir tarihteki randevuları getir
     */
    public function get_appointments_by_date($date) {
        if (!$this->table_exists()) {
            return array();
        }
        return $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT * FROM {$this->table_name} WHERE appointment_date = %s ORDER BY appointment_time ASC",
                $date
            )
        );
    }

    /**
     * Belirli bir ay için takvim durumlarını (pending/approved sayıları) getir
     *
     * @param int $year Yıl
     * @param int $month Ay (1-12)
     * @return array [ 'Y-m-d' => ['pending' => int, 'approved' => int] ]
     */
    public function get_calendar_statuses_by_month($year, $month) {
        if (!$this->table_exists()) {
            return array();
        }
        $sql = $this->wpdb->prepare(
            "SELECT appointment_date, status, COUNT(*) as cnt
             FROM {$this->table_name}
             WHERE YEAR(appointment_date) = %d AND MONTH(appointment_date) = %d
             AND status IN ('pending','approved')
             GROUP BY appointment_date, status",
            $year,
            $month
        );
        $rows = $this->wpdb->get_results($sql);
        $result = array();
        foreach ($rows as $row) {
            $date = $row->appointment_date;
            if (!isset($result[$date])) {
                $result[$date] = array('pending' => 0, 'approved' => 0);
            }
            if ($row->status === 'pending' || $row->status === 'approved') {
                $result[$date][$row->status] = (int) $row->cnt;
            }
        }
        return $result;
    }
    
    public function get_closed_days() {
        $days = get_option('school_form_closed_days', array());
        return is_array($days) ? $days : array();
    }
    
    public function is_day_closed($date) {
        $days = $this->get_closed_days();
        return in_array($date, $days, true);
    }
    
    public function toggle_day_closed($date) {
        $days = $this->get_closed_days();
        if (in_array($date, $days, true)) {
            $days = array_values(array_diff($days, array($date)));
            update_option('school_form_closed_days', $days);
            return false;
        }
        $days[] = $date;
        $days = array_values(array_unique($days));
        update_option('school_form_closed_days', $days);
        return true;
    }
    
    public function get_closed_days_by_month($year, $month) {
        $days = $this->get_closed_days();
        $filtered = array();
        foreach ($days as $d) {
            $ts = strtotime($d);
            if ($ts && intval(date('Y', $ts)) === intval($year) && intval(date('n', $ts)) === intval($month)) {
                $filtered[] = $d;
            }
        }
        return $filtered;
    }
    
    /**
     * Belirli bir tarihteki onaylı toplantı detaylarını getir
     */
    public function get_approved_appointment_by_date($date) {
        if (!$this->table_exists()) {
            return null;
        }
        
        return $this->wpdb->get_row(
            $this->wpdb->prepare(
                "SELECT 
                    id,
                    appointment_date,
                    appointment_time,
                    school_name,
                    school_principal AS visitor_name,
                    school_phone AS phone,
                    school_email AS email,
                    teacher_name,
                    teacher_phone,
                    teacher_email,
                    student_count,
                    student_grade,
                    province,
                    district,
                    special_requests AS purpose
                FROM {$this->table_name} 
                WHERE appointment_date = %s AND status = 'approved'
                LIMIT 1",
                $date
            )
        );
    }
}