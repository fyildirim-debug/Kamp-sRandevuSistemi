<?php
/**
 * E-posta bildirimleri sınıfı
 * 
 * @package SchoolFormPlugin
 */

// Doğrudan erişimi engelle
if (!defined('ABSPATH')) {
    exit;
}

class SchoolForm_Email {
    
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
        // Randevu durumu değiştiğinde e-posta gönder
        add_action('school_form_appointment_status_changed', array($this, 'send_status_notification'), 10, 3);
        
        // Yeni randevu oluşturulduğunda admin'e bildir
        add_action('school_form_new_appointment', array($this, 'send_admin_notification'), 10, 1);
        
        // Günlük hatırlatma e-postaları için cron job
        add_action('school_form_daily_reminders', array($this, 'send_daily_reminders'));
        
        // Cron job'u etkinleştir
        if (!wp_next_scheduled('school_form_daily_reminders')) {
            wp_schedule_event(time(), 'daily', 'school_form_daily_reminders');
        }
    }
    
    /**
     * Randevu durumu değişikliği bildirimi
     */
    public function send_status_notification($appointment_id, $old_status, $new_status) {
        // E-posta bildirimleri etkin mi kontrol et
        if (get_option('school_email_notifications_enabled', '1') !== '1') {
            return false;
        }
        
        $appointment = $this->database->get_appointment_details($appointment_id);
        
        if (!$appointment) {
            return false;
        }
        
        $to = $appointment->contact_email;
        $subject = $this->get_status_subject($new_status);
        $message = $this->get_status_message($appointment, $new_status);
        $headers = $this->get_email_headers();
        
        return wp_mail($to, $subject, $message, $headers);
    }
    
    /**
     * Yeni randevu admin bildirimi
     */
    public function send_admin_notification($appointment_id) {
        // Admin bildirimleri etkin mi kontrol et
        if (get_option('school_email_admin_notifications', '1') !== '1') {
            return false;
        }
        
        $appointment = $this->database->get_appointment_details($appointment_id);
        
        if (!$appointment) {
            return false;
        }
        
        $admin_email = get_option('school_email_admin_email', get_option('admin_email'));
        $subject = __('Yeni Randevu Talebi - ' . $appointment->school_name, 'school-form-plugin');
        $message = $this->get_admin_notification_message($appointment);
        $headers = $this->get_email_headers();
        
        return wp_mail($admin_email, $subject, $message, $headers);
    }
    
    /**
     * Günlük hatırlatma e-postaları
     */
    public function send_daily_reminders() {
        // Hatırlatma e-postaları etkin mi kontrol et
        if (get_option('school_email_reminder_enabled', '1') !== '1') {
            return false;
        }
        
        // Yarın randevusu olan okulları getir
        $tomorrow_appointments = $this->database->get_appointments_by_date(date('Y-m-d', strtotime('+1 day')));
        
        foreach ($tomorrow_appointments as $appointment) {
            if ($appointment->status === 'approved') {
                $this->send_reminder_email($appointment);
            }
        }
        
        // 3 gün sonraki randevular için de hatırlatma gönder
        $three_days_appointments = $this->database->get_appointments_by_date(date('Y-m-d', strtotime('+3 days')));
        
        foreach ($three_days_appointments as $appointment) {
            if ($appointment->status === 'approved') {
                $this->send_early_reminder_email($appointment);
            }
        }
    }
    
    /**
     * Hatırlatma e-postası gönder
     */
    private function send_reminder_email($appointment) {
        $to = $appointment->contact_email;
        $subject = __('Yarın Randevunuz Var - ' . $appointment->school_name, 'school-form-plugin');
        $message = $this->get_reminder_message($appointment, 'tomorrow');
        $headers = $this->get_email_headers();
        
        return wp_mail($to, $subject, $message, $headers);
    }
    
    /**
     * Erken hatırlatma e-postası gönder
     */
    private function send_early_reminder_email($appointment) {
        $to = $appointment->contact_email;
        $subject = __('3 Gün Sonra Randevunuz Var - ' . $appointment->school_name, 'school-form-plugin');
        $message = $this->get_reminder_message($appointment, 'three_days');
        $headers = $this->get_email_headers();
        
        return wp_mail($to, $subject, $message, $headers);
    }
    
    /**
     * Durum değişikliği e-posta konusu
     */
    private function get_status_subject($status) {
        switch ($status) {
            case 'approved':
                return __('Randevunuz Onaylandı', 'school-form-plugin');
            case 'rejected':
                return __('Randevu Talebiniz Hakkında', 'school-form-plugin');
            default:
                return __('Randevu Durumu Güncellendi', 'school-form-plugin');
        }
    }
    
    /**
     * Durum değişikliği e-posta mesajı
     */
    private function get_status_message($appointment, $status) {
        $message = '';
        
        // E-posta başlığı
        $message .= __('Sayın', 'school-form-plugin') . ' ' . $appointment->contact_teacher . ',<br><br>';
        
        switch ($status) {
            case 'approved':
                $message .= __('Randevu talebiniz onaylanmıştır.', 'school-form-plugin') . '<br><br>';
                $message .= '<strong>' . __('Randevu Detayları:', 'school-form-plugin') . '</strong><br>';
                $message .= __('Okul:', 'school-form-plugin') . ' ' . $appointment->school_name . '<br>';
                $message .= __('Tarih:', 'school-form-plugin') . ' ' . date('d.m.Y', strtotime($appointment->appointment_date)) . '<br>';
                $message .= __('Saat:', 'school-form-plugin') . ' ' . $appointment->appointment_time . '<br>';
                $message .= __('Öğrenci Sayısı:', 'school-form-plugin') . ' ' . $appointment->student_count . '<br><br>';
                $message .= __('Lütfen randevu saatinizde hazır bulunmayı unutmayınız.', 'school-form-plugin') . '<br>';
                break;
                
            case 'rejected':
                $message .= __('Maalesef randevu talebiniz onaylanamamıştır.', 'school-form-plugin') . '<br><br>';
                $message .= __('Farklı bir tarih için yeni bir randevu talebi oluşturabilirsiniz.', 'school-form-plugin') . '<br>';
                break;
        }
        
        $message .= '<br>' . __('İyi günler dileriz.', 'school-form-plugin') . '<br>';
        $message .= get_bloginfo('name');
        
        return $message;
    }
    
    /**
     * Admin bildirim mesajı
     */
    private function get_admin_notification_message($appointment) {
        $message = __('Yeni bir randevu talebi alındı:', 'school-form-plugin') . '<br><br>';
        
        $message .= '<strong>' . __('Okul Bilgileri:', 'school-form-plugin') . '</strong><br>';
        $message .= __('Okul Adı:', 'school-form-plugin') . ' ' . $appointment->school_name . '<br>';
        $message .= __('Müdür:', 'school-form-plugin') . ' ' . $appointment->principal_name . '<br>';
        $message .= __('Konum:', 'school-form-plugin') . ' ' . $appointment->province . ' / ' . $appointment->district . '<br><br>';
        
        $message .= '<strong>' . __('İletişim:', 'school-form-plugin') . '</strong><br>';
        $message .= __('İletişim Öğretmeni:', 'school-form-plugin') . ' ' . $appointment->contact_teacher . '<br>';
        $message .= __('Telefon:', 'school-form-plugin') . ' ' . $appointment->contact_phone . '<br>';
        $message .= __('E-posta:', 'school-form-plugin') . ' ' . $appointment->contact_email . '<br><br>';
        
        $message .= '<strong>' . __('Randevu Detayları:', 'school-form-plugin') . '</strong><br>';
        $message .= __('Tarih:', 'school-form-plugin') . ' ' . date('d.m.Y', strtotime($appointment->appointment_date)) . '<br>';
        $message .= __('Saat:', 'school-form-plugin') . ' ' . $appointment->appointment_time . '<br>';
        $message .= __('Öğrenci Sayısı:', 'school-form-plugin') . ' ' . $appointment->student_count . '<br>';
        $message .= __('Sınıf Seviyesi:', 'school-form-plugin') . ' ' . $appointment->grade_level . '<br><br>';
        
        if (!empty($appointment->special_requests)) {
            $message .= '<strong>' . __('Notlar:', 'school-form-plugin') . '</strong><br>';
            $message .= $appointment->special_requests . '<br><br>';
        }
        
        $admin_url = admin_url('admin.php?page=school-appointments');
        $message .= '<a href="' . $admin_url . '">' . __('Randevuları Yönet', 'school-form-plugin') . '</a>';
        
        return $message;
    }
    
    /**
     * Hatırlatma mesajı
     */
    private function get_reminder_message($appointment, $type) {
        $message = __('Sayın', 'school-form-plugin') . ' ' . $appointment->contact_teacher . ',<br><br>';
        
        if ($type === 'tomorrow') {
            $message .= __('Yarın randevunuz bulunmaktadır.', 'school-form-plugin') . '<br><br>';
        } else {
            $message .= __('3 gün sonra randevunuz bulunmaktadır.', 'school-form-plugin') . '<br><br>';
        }
        
        $message .= '<strong>' . __('Randevu Detayları:', 'school-form-plugin') . '</strong><br>';
        $message .= __('Okul:', 'school-form-plugin') . ' ' . $appointment->school_name . '<br>';
        $message .= __('Tarih:', 'school-form-plugin') . ' ' . date('d.m.Y', strtotime($appointment->appointment_date)) . '<br>';
        $message .= __('Saat:', 'school-form-plugin') . ' ' . $appointment->appointment_time . '<br>';
        $message .= __('Öğrenci Sayısı:', 'school-form-plugin') . ' ' . $appointment->student_count . '<br><br>';
        
        $message .= __('Lütfen randevu saatinizde hazır bulunmayı unutmayınız.', 'school-form-plugin') . '<br><br>';
        $message .= __('İyi günler dileriz.', 'school-form-plugin') . '<br>';
        $message .= get_bloginfo('name');
        
        return $message;
    }
    
    /**
     * E-posta başlıkları
     */
    private function get_email_headers() {
        $headers = array();
        $headers[] = 'Content-Type: text/html; charset=UTF-8';
        
        $from_name = get_option('school_email_from_name', get_bloginfo('name'));
        $from_email = get_option('school_email_from_email', get_option('admin_email'));
        
        $headers[] = 'From: ' . $from_name . ' <' . $from_email . '>';
        
        return $headers;
    }
    
    /**
     * Test e-postası gönder
     */
    public function send_test_email($to_email) {
        $subject = __('Test E-postası - Randevu Sistemi', 'school-form-plugin');
        $message = __('Bu bir test e-postasıdır. E-posta sisteminiz düzgün çalışıyor.', 'school-form-plugin');
        $headers = $this->get_email_headers();
        
        return wp_mail($to_email, $subject, $message, $headers);
    }
    
    /**
     * Cron job'u temizle (plugin deaktivasyonunda)
     */
    public function clear_scheduled_hooks() {
        wp_clear_scheduled_hook('school_form_daily_reminders');
    }
}
