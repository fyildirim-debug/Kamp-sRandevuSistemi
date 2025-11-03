<?php
/**
 * Plugin Name: Üniversite Kampüs Ziyaret Randevusu
 * Plugin URI: https://example.com/universite-kampus-ziyaret-randevusu
 * Description: Üniversite kampüs ziyaret taleplerini toplayan randevu eklentisi. Yöneticiler başvuruları yönetebilir, takvim üzerinden randevu planlayabilir ve e-posta bildirimleri gönderebilir.
 * Version: 2.0.0
 * Author: Furkan YILDIRIM
 * Author URI: https://furkanyildirim.com
 * Text Domain: school-form-plugin
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 6.4
 * Requires PHP: 7.4
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

// Doğrudan erişimi engelle
if (!defined('ABSPATH')) {
    exit;
}

// Yeni init dosyasını yükle
require_once plugin_dir_path(__FILE__) . 'school-form-init.php';