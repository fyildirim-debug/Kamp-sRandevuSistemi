/**
 * School Form Plugin - Frontend JavaScript
 * Modern Takvim ve Form İşlevselliği
 */

(function($) {
    'use strict';

    // Global değişkenler
    let currentMonth = new Date().getMonth();
    let currentYear = new Date().getFullYear();
    let selectedDate = null;
    let selectedTime = null;

    // DOM hazır olduğunda çalıştır
    $(document).ready(function() {
        // Randevu formu varsa başlat
        if ($('.appointment-form').length > 0) {
            initAppointmentForm();
        }
        
        // Okul formu varsa başlat
        if ($('.school-form').length > 0) {
            initSchoolForm();
        }
    });

    /**
     * Randevu formu başlatma
     */
    function initAppointmentForm() {
        const $form = $('.appointment-form');
        
        if ($form.length === 0) {
            return;
        }

        // Başlangıç değerleri
        if (typeof window.appointmentFormData !== 'undefined') {
            currentMonth = (appointmentFormData.currentMonth - 1) || new Date().getMonth();
            currentYear = appointmentFormData.currentYear || new Date().getFullYear();
        }
        
        // Takvimi başlat
        initCalendar();
        
        // İl-İlçe seçimini başlat
        initProvinceDistrictSelection($form);
        
        // Form gönderme
        $form.on('submit', handleAppointmentFormSubmit);
        
        // Form validasyonu
        setupAppointmentFormValidation();
    }

    /**
     * İl-İlçe seçim sistemi başlatma
     */
    function initProvinceDistrictSelection($form) {
        const $provinceSelect = $form.find('.province-select');
        const $districtSelect = $form.find('.district-select');
        
        if ($provinceSelect.length === 0 || $districtSelect.length === 0) {
            return;
        }
        
        // İl seçimi değiştiğinde ilçeleri getir
        $provinceSelect.on('change', function() {
            const selectedProvince = $(this).val();
            
            // İlçe seçimini sıfırla
            $districtSelect.html('<option value="">İlçe seçin</option>').prop('disabled', true);
            
            if (!selectedProvince) {
                return;
            }
            
            // Yükleme göstergesi
            $districtSelect.html('<option value="">Yükleniyor...</option>');
            
            // AJAX ile ilçeleri getir
            $.ajax({
                url: typeof window.appointmentFormData !== 'undefined' ? 
                     appointmentFormData.ajaxUrl : '/wp-admin/admin-ajax.php',
                type: 'POST',
                data: {
                    action: 'get_districts',
                    province: selectedProvince,
                    nonce: typeof window.appointmentFormData !== 'undefined' ? 
                           appointmentFormData.nonce : ''
                },
                success: function(response) {
                    if (response.success && response.data) {
                        let options = '<option value="">İlçe seçin</option>';
                        
                        // İlçeleri ekle
                        response.data.forEach(function(district) {
                            options += '<option value="' + district + '">' + district + '</option>';
                        });
                        
                        $districtSelect.html(options).prop('disabled', false);
                    } else {
                        $districtSelect.html('<option value="">İlçe bulunamadı</option>');
                        console.error('İlçeler getirilemedi:', response.data);
                    }
                },
                error: function(xhr, status, error) {
                    $districtSelect.html('<option value="">Hata oluştu</option>');
                    console.error('AJAX hatası:', error);
                }
            });
        });
        
        // Sayfa yüklendiğinde mevcut seçimi kontrol et
        if ($provinceSelect.val()) {
            $provinceSelect.trigger('change');
        }
    }

    /**
     * Takvim başlatma
     */
    function initCalendar() {
        const $calendar = $('#appointment-calendar');
        
        if ($calendar.length === 0) {
            return;
        }
        
        // Takvimi oluştur
        generateCalendar();
        // Mevcut ay için durumları getir ve uygula
        fetchAndApplyCalendarStatuses();
        
        // Event listener'ları ekle
        setupCalendarEvents();
    }

    /**
     * Takvim oluşturma
     */
    function generateCalendar() {
        const $calendar = $('#appointment-calendar');
        
        const monthNames = [
            'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran',
            'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'
        ];
        
        const dayNames = ['Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt', 'Paz'];
        
        // Takvim HTML'i oluştur
        let calendarHTML = '';
        
        // Başlık
        calendarHTML += '<div class="calendar-header">';
        calendarHTML += '<button type="button" class="calendar-nav prev-month">&lt;</button>';
        calendarHTML += '<h3 class="calendar-title">' + monthNames[currentMonth] + ' ' + currentYear + '</h3>';
        calendarHTML += '<button type="button" class="calendar-nav next-month">&gt;</button>';
        calendarHTML += '</div>';
        
        // Gün başlıkları
        calendarHTML += '<div class="calendar-days-header">';
        for (let i = 0; i < 7; i++) {
            calendarHTML += '<div class="calendar-day-header">' + dayNames[i] + '</div>';
        }
        calendarHTML += '</div>';
        
        // Takvim günleri
        calendarHTML += '<div class="calendar-days">';
        calendarHTML += generateCalendarDays();
        calendarHTML += '</div>';
        
        $calendar.html(calendarHTML);
        normalizeCalendarDayClasses();
    }

    /**
     * Takvim günlerini oluştur
     */
    function generateCalendarDays() {
        const firstDay = new Date(currentYear, currentMonth, 1);
        const lastDay = new Date(currentYear, currentMonth + 1, 0);
        const daysInMonth = lastDay.getDate();
        const startingDayOfWeek = (firstDay.getDay() + 6) % 7; // Pazartesi = 0
        
        const today = getTodayReference();
        const currentDate = today.getDate();
        const todayMonth = today.getMonth();
        const todayYear = today.getFullYear();
        
        let daysHTML = '';
        
        // Önceki ayın boş günleri
        for (let i = 0; i < startingDayOfWeek; i++) {
            daysHTML += '<div class="calendar-day empty"></div>';
        }
        
        // Bu ayın günleri
        for (let day = 1; day <= daysInMonth; day++) {
            const date = new Date(currentYear, currentMonth, day);
            const dayOfWeek = date.getDay();
            const dateString = currentYear + '-' + 
                String(currentMonth + 1).padStart(2, '0') + '-' + 
                String(day).padStart(2, '0');
            
            let dayClass = 'calendar-day';
            
            const isPast = (currentYear < todayYear) ||
                (currentYear === todayYear && currentMonth < todayMonth) ||
                (currentYear === todayYear && currentMonth === todayMonth && day < currentDate);
            const isToday = (currentYear === todayYear && currentMonth === todayMonth && day === currentDate);
            const isAppointmentDay = (dayOfWeek === 2 || dayOfWeek === 4); // Salı = 2, Perşembe = 4

            if (isPast) {
                dayClass += ' past';
            }
            if (isToday) {
                dayClass += ' today';
            }
            if (!isPast && isAppointmentDay) {
                dayClass += ' selectable';
            } else if (!isPast && !isAppointmentDay) {
                // Randevu verilmeyen günleri görsel olarak gri göster
                dayClass += ' unavailable';
            }
            
            daysHTML += '<div class="' + dayClass + '" data-date="' + dateString + '">' + day + '</div>';
        }
        
        return daysHTML;
    }

    function normalizeCalendarDayClasses() {
        $('#appointment-calendar .calendar-day').each(function() {
            const $day = $(this);
            const dateStr = $day.data('date');
            if (!dateStr) return;

            const dayDate = parseLocalISODate(String(dateStr));
            if (!dayDate) return;

            const dayOfWeek = dayDate.getDay();
            const isPast = isPastDate(dateStr);
            const isAppointmentDay = (dayOfWeek === 2 || dayOfWeek === 4);

            $day.removeClass('selectable unavailable past');

            if (isPast) {
                $day.addClass('past');
            } else if (isAppointmentDay) {
                $day.addClass('selectable');
            } else {
                $day.addClass('unavailable');
            }
        });
    }

    /**
     * Takvim event listener'ları
     */
    function setupCalendarEvents() {
        // Ay değiştirme butonları
        $(document).on('click', '.prev-month', function() {
            currentMonth--;
            if (currentMonth < 0) {
                currentMonth = 11;
                currentYear--;
            }
            generateCalendar();
            fetchAndApplyCalendarStatuses();
        });
        
        $(document).on('click', '.next-month', function() {
            currentMonth++;
            if (currentMonth > 11) {
                currentMonth = 0;
                currentYear++;
            }
            generateCalendar();
            fetchAndApplyCalendarStatuses();
        });
        
        // Tarih seçimi
        $(document).on('click', '.calendar-day.selectable:not(.closed)', function() {
            // Kapalı günleri engelle
            if ($(this).hasClass('closed')) {
                showMessage('error', 'Bu gün randevuya kapalıdır. Lütfen başka bir gün seçin.');
                return;
            }
            
            // Onaylı toplantı varsa detayları göster, normal seçim yapma
            if ($(this).hasClass('approved')) {
                showApprovedAppointmentDetails($(this).data('date'));
                return;
            }
            
            // Güvenlik: Geçmiş tarih seçimini engelle
            const dateStr = $(this).data('date');
            if (isPastDate(dateStr)) {
                showMessage('error', 'Geçmiş tarih seçilemez. Lütfen bugünden sonraki Salı/Perşembe günlerini seçin.');
                return;
            }
            $('.calendar-day').removeClass('selected');
            $(this).addClass('selected');
            
            selectedDate = dateStr;
            // Gizli alanı doğru ID ile güncelle
            $('#selected_date').val(selectedDate);
            
            // Saat seçenekleri bölümünü görünür yap
            showTimeSelection();

            // Seçilen tarih için dolu saatleri getir ve işaretle
            fetchBookedTimes(selectedDate);
            
            // Seçilen tarihi göster
            updateSelectedInfo();
        });
        
        // Saat seçimi
        $(document).on('click', '.time-slot:not(.unavailable)', function() {
            $('.time-slot').removeClass('selected');
            $(this).addClass('selected');
            
            selectedTime = $(this).data('time');
            // Gizli alanı doğru ID ile güncelle
            $('#selected_time').val(selectedTime);
            
            // Seçilen saati göster
            updateSelectedInfo();
        });
    }

    // Yardımcı: ISO (YYYY-MM-DD) tarihini yerel Date nesnesine çevir
    function parseLocalISODate(iso) {
        if (!iso || typeof iso !== 'string') return null;
        const parts = iso.split('-');
        const y = parseInt(parts[0], 10);
        const m = parseInt(parts[1], 10) - 1;
        const d = parseInt(parts[2], 10);
        const dt = new Date(y, m, d);
        dt.setHours(0,0,0,0);
        return dt;
    }

    function getTodayReference() {
        let today = null;
        if (typeof window.appointmentFormData !== 'undefined' && appointmentFormData.currentDate) {
            today = parseLocalISODate(appointmentFormData.currentDate);
        }
        if (!today) {
            today = new Date();
        }
        today.setHours(0,0,0,0);
        return today;
    }

    // Yardımcı: Geçmiş tarih mi?
    function isPastDate(iso) {
        const dt = parseLocalISODate(iso);
        if (!dt) return false;
        const today = getTodayReference();
        return dt.getTime() < today.getTime();
    }

    /**
     * Mevcut ay için takvim durumlarını getir ve günlere uygula
     */
    function fetchAndApplyCalendarStatuses() {
        if (typeof window.appointmentFormData === 'undefined') return;
        $.ajax({
            url: appointmentFormData.ajaxUrl,
            type: 'POST',
            data: {
                action: 'get_calendar_statuses',
                nonce: appointmentFormData.nonce,
                year: currentYear,
                month: currentMonth + 1
            },
            success: function(response) {
                if (response.success && response.data) {
                    const statuses = response.data.statuses || {};
                    const closedDays = response.data.closed_days || [];
                    
                    // Önce mevcut durum sınıflarını temizle
                    $('.calendar-day').removeClass('approved pending closed');
                    
                    // Kapalı günleri işaretle
                    closedDays.forEach(function(date) {
                        const $day = $(".calendar-day[data-date='" + date + "']");
                        if ($day.length) {
                            $day.removeClass('selectable approved pending').addClass('closed');
                        }
                    });
                    
                    // Randevu durumlarını uygula
                    Object.keys(statuses).forEach(function(date) {
                        const info = statuses[date] || {};
                        const $day = $(".calendar-day[data-date='" + date + "']");
                        if ($day.length && !$day.hasClass('closed')) {
                            if ((info.approved || 0) > 0) {
                                $day.addClass('approved');
                            } else if ((info.pending || 0) > 0) {
                                $day.addClass('pending');
                            }
                        }
                    });
                    normalizeCalendarDayClasses();
                }
            },
            error: function(xhr, status, err) {
                console.error('Takvim durumları alınamadı:', err);
            }
        });
    }

    /**
     * Seçilen tarihte dolu saatleri getir ve zaman dilimlerini işaretle
     */
    function fetchBookedTimes(date) {
        if (typeof window.appointmentFormData === 'undefined') return;
        $.ajax({
            url: appointmentFormData.ajaxUrl,
            type: 'POST',
            data: {
                action: 'get_booked_times',
                nonce: appointmentFormData.nonce,
                date: date
            },
            success: function(response) {
                if (response.success && Array.isArray(response.data)) {
                    const booked = response.data;
                    // Önce tüm saatleri etkin hale getir
                    $('.time-slot').each(function() {
                        $(this).removeClass('unavailable').prop('disabled', false);
                    });
                    // Dolu saatleri devre dışı bırak
                    $('.time-slot').each(function() {
                        const t = $(this).data('time');
                        if (booked.includes(t)) {
                            $(this).addClass('unavailable').prop('disabled', true);
                        }
                    });
                }
            },
            error: function(xhr, status, err) {
                console.error('Dolu saatler alınamadı:', err);
            }
        });
    }

    /**
     * Saat seçimi göster
     */
    function showTimeSelection() {
        // Şablonda zaten bulunan saat seçimi bölümünü göster
        const $timeSelection = $('#time-selection');
        if ($timeSelection.length) {
            $timeSelection.show();
        }
    }

    /**
     * Seçim bilgilerini güncelle
     */
    function updateSelectedInfo() {
        // Seçilen tarihi göster
        const $dateDisplay = $('#selected-date-display');
        if ($dateDisplay.length && selectedDate) {
            const dateObj = new Date(selectedDate);
            const options = { 
                weekday: 'long', 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric' 
            };
            const formattedDate = dateObj.toLocaleDateString('tr-TR', options);
            $dateDisplay.text(formattedDate);
        }

        // Submit butonunu kontrol et
        const $submitBtn = $('.appointment-form-submit');
        const $submitHelp = $('.submit-help');
        if ($submitBtn.length) {
            const canSubmit = !!(selectedDate && selectedTime);
            $submitBtn.prop('disabled', !canSubmit);
            if ($submitHelp.length) {
                $submitHelp.toggle(!canSubmit);
            }
        }
    }

    /**
     * Form gönderme işlemi
     */
    function handleAppointmentFormSubmit(e) {
        e.preventDefault();

        const $form = $(this);
        const $submitBtn = $form.find('.appointment-form-submit');
        const $submitText = $submitBtn.find('.submit-text');
        const $submitLoading = $submitBtn.find('.submit-loading');

        // Validasyon
        if (!validateAppointmentForm($form)) {
            return false;
        }

        if (!$submitBtn.data('original-text')) {
            $submitBtn.data('original-text', $submitText.text());
        }

        // Buton durumunu değiştir
        $submitBtn.prop('disabled', true);
        $submitText.hide();
        $submitLoading.show();

        // Form verilerini hazırla
        const formData = new FormData($form[0]);
        formData.append('action', 'submit_appointment_form');
        formData.append('visit_date', selectedDate);
        formData.append('visit_time', selectedTime);

        if (typeof window.appointmentFormData !== 'undefined') {
            formData.append('nonce', appointmentFormData.nonce);
        }

        // AJAX gönderimi
        $.ajax({
            url: typeof window.appointmentFormData !== 'undefined' ?
                 appointmentFormData.ajaxUrl : '/wp-admin/admin-ajax.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    showMessage('success', 'Randevu talebiniz başarıyla gönderildi!');
                    $form[0].reset();
                    resetCalendarSelection();
                    // Takvimde ilgili günün durumunu güncelle (bekleyen - sarı)
                    fetchAndApplyCalendarStatuses();
                } else {
                    showMessage('error', response.data || 'Bir hata oluştu. Lütfen tekrar deneyin.');
                }
            },
            error: function() {
                showMessage('error', 'Bir hata oluştu. Lütfen tekrar deneyin.');
            },
            complete: function() {
                $submitBtn.prop('disabled', false);
                $submitLoading.hide();
                $submitText.text($submitBtn.data('original-text')).show();
            }
        });
    }

    /**
     * Form validasyonu
     */
    function validateAppointmentForm($form) {
        let isValid = true;
        
        // Tarih ve saat kontrolü
        if (!selectedDate || !selectedTime) {
            showMessage('error', 'Lütfen Salı veya Perşembe günlerinden bir tarih ve bir saat dilimi seçin.');
            isValid = false;
        }
        // Geçmiş tarih kontrolü
        if (selectedDate && isPastDate(selectedDate)) {
            showMessage('error', 'Geçmiş tarih seçilemez. Lütfen bugünden sonraki bir tarih seçin.');
            isValid = false;
        }
        
        // KVKK onayı kontrolü
        const $kvkk = $form.find('input[name="kvkk_consent"]');
        if ($kvkk.length && !$kvkk.is(':checked')) {
            showMessage('error', 'KVKK aydınlatma metnini okuyup onaylamalısınız.');
            isValid = false;
        }

        // Zorunlu alanlar
        $form.find('input[required], select[required], textarea[required]').each(function() {
            if (!$(this).val().trim()) {
                $(this).addClass('error');
                isValid = false;
            } else {
                $(this).removeClass('error');
            }
        });
        
        if (!isValid) {
            showMessage('error', 'Lütfen tüm zorunlu alanları eksiksiz doldurun.');
        }
        
        return isValid;
    }

    /**
     * Form validasyon ayarları
     */
    function setupAppointmentFormValidation() {
        // Gerçek zamanlı validasyon
        $('.appointment-form input, .appointment-form select, .appointment-form textarea').on('blur', function() {
            if ($(this).prop('required') && !$(this).val().trim()) {
                $(this).addClass('error');
            } else {
                $(this).removeClass('error');
            }
        });
    }

    /**
     * Takvim seçimini sıfırla
     */
    function resetCalendarSelection() {
        selectedDate = null;
        selectedTime = null;
        $('.calendar-day').removeClass('selected');
        $('.time-slot').removeClass('selected');
        $('#time-selection').hide();
        $('#selected-date-display').text('');
        $('#selected_date').val('');
        $('#selected_time').val('');
        const $submitBtn = $('.appointment-form-submit');
        const $submitHelp = $('.submit-help');
        if ($submitBtn.length) {
            $submitBtn.prop('disabled', true);
        }
        if ($submitHelp.length) {
            $submitHelp.show();
        }
    }

    /**
     * Mesaj göster
     */
    function showMessage(type, message) {
        // Modal tabanlı mesaj gösterimi
        showModal({
            type: type,
            title: type === 'success' ? 'İşlem Başarılı' : (type === 'error' ? 'Uyarı' : 'Bilgi'),
            message: message,
            autoClose: type === 'success' ? 4000 : 0
        });
    }

    // Basit modal oluşturucu
    function ensureModalExists() {
        if ($('#sf-modal-overlay').length) return;
        const modalHTML = `
            <div id="sf-modal-overlay" class="sf-modal-overlay" role="dialog" aria-modal="true" style="display:none;">
                <div class="sf-modal" role="document">
                    <button type="button" class="sf-modal-close" aria-label="Kapat">×</button>
                    <div class="sf-modal-header">
                        <span class="sf-modal-icon"></span>
                        <h3 class="sf-modal-title"></h3>
                    </div>
                    <div class="sf-modal-body"></div>
                    <div class="sf-modal-footer">
                        <button type="button" class="sf-modal-ok button">Tamam</button>
                    </div>
                </div>
            </div>`;
        $('body').append(modalHTML);

        // Kapatma davranışları
        $(document).on('click', '.sf-modal-close, .sf-modal-ok', function() {
            hideModal();
        });
        $(document).on('click', '#sf-modal-overlay', function(e) {
            if (e.target.id === 'sf-modal-overlay') {
                hideModal();
            }
        });
        $(document).on('keydown', function(e) {
            if (e.key === 'Escape') hideModal();
        });
    }

    function showModal(options) {
        ensureModalExists();
        const { type = 'info', title = 'Bilgi', message = '', autoClose = 0 } = options || {};
        const $overlay = $('#sf-modal-overlay');
        const $modal = $overlay.find('.sf-modal');
        const $icon = $overlay.find('.sf-modal-icon');
        const $title = $overlay.find('.sf-modal-title');
        const $body = $overlay.find('.sf-modal-body');

        // Tür sınıfları
        $modal.removeClass('sf-success sf-error sf-info');
        if (type === 'success') $modal.addClass('sf-success');
        else if (type === 'error') $modal.addClass('sf-error');
        else $modal.addClass('sf-info');

        // Başlık ve içerik
        $title.text(title);
        $body.html('<p>' + message + '</p>');

        // İkon
        $icon.removeClass('icon-success icon-error icon-info');
        $icon.addClass(type === 'success' ? 'icon-success' : (type === 'error' ? 'icon-error' : 'icon-info'));

        $overlay.fadeIn(150);

        if (autoClose && autoClose > 0) {
            setTimeout(function() { hideModal(); }, autoClose);
        }
    }

    function hideModal() {
        $('#sf-modal-overlay').fadeOut(150);
    }

     function hideModal() {
         $('#sf-modal-overlay').fadeOut(150);
     }

     /**
      * Onaylı toplantı detaylarını göster
      */
     function showApprovedAppointmentDetails(date) {
         if (typeof window.appointmentFormData === 'undefined') return;
         
         // AJAX ile onaylı toplantı detaylarını getir
         $.ajax({
             url: appointmentFormData.ajaxUrl,
             type: 'POST',
             data: {
                 action: 'get_approved_appointment_details',
                 nonce: appointmentFormData.nonce,
                 date: date
             },
             success: function(response) {
                 if (response.success && response.data) {
                     const appointment = response.data;
                     
                     // Tarih formatını düzenle
                     const dateObj = new Date(date);
                     const formattedDate = dateObj.toLocaleDateString('tr-TR', {
                         weekday: 'long',
                         year: 'numeric',
                         month: 'long',
                         day: 'numeric'
                     });
                     
                     // Modal içeriğini hazırla
                     let modalContent = '<div class="approved-appointment-details">';
                     modalContent += '<div class="appointment-date"><strong>Tarih:</strong> ' + formattedDate + '</div>';
                     modalContent += '<div class="appointment-time"><strong>Saat:</strong> ' + appointment.visit_time + '</div>';
                     modalContent += '<div class="appointment-visitor"><strong>Ziyaretçi:</strong> ' + appointment.visitor_name + '</div>';
                     
                     if (appointment.visitor_phone) {
                         modalContent += '<div class="appointment-phone"><strong>Telefon:</strong> ' + appointment.visitor_phone + '</div>';
                     }
                     
                     if (appointment.visitor_email) {
                         modalContent += '<div class="appointment-email"><strong>E-posta:</strong> ' + appointment.visitor_email + '</div>';
                     }
                     
                     if (appointment.visit_purpose) {
                         modalContent += '<div class="appointment-purpose"><strong>Ziyaret Amacı:</strong> ' + appointment.visit_purpose + '</div>';
                     }
                     
                     modalContent += '</div>';
                     
                     // Modal göster
                     showModal({
                         type: 'info',
                         title: 'Onaylı Toplantı Detayları',
                         message: modalContent,
                         autoClose: 0
                     });
                 } else {
                     showMessage('error', 'Toplantı detayları alınamadı.');
                 }
             },
             error: function(xhr, status, err) {
                 console.error('Onaylı toplantı detayları alınamadı:', err);
                 showMessage('error', 'Toplantı detayları alınırken bir hata oluştu.');
             }
         });
     }

    /**
     * Okul formu başlatma
     */
    function initSchoolForm() {
        const $form = $('.school-form');
        
        if ($form.length === 0) {
            return;
        }
        
        // Form gönderme
        $form.on('submit', handleSchoolFormSubmit);
        
        // Validasyon
        setupSchoolFormValidation();
    }

    /**
     * Okul formu gönderme
     */
    function handleSchoolFormSubmit(e) {
        e.preventDefault();
        
        const $form = $(this);
        const $submitBtn = $form.find('.submit-btn');
        
        // Validasyon
        if (!validateSchoolForm($form)) {
            return false;
        }
        
        // Buton durumunu değiştir
        $submitBtn.prop('disabled', true);
        $submitBtn.html('<span class="loading"></span> Gönderiliyor...');
        
        // Form verilerini hazırla
        const formData = new FormData($form[0]);
        formData.append('action', 'submit_school_form');
        
        if (typeof window.schoolFormData !== 'undefined') {
            formData.append('nonce', schoolFormData.nonce);
        }
        
        // AJAX gönderimi
        $.ajax({
            url: typeof window.schoolFormData !== 'undefined' ? 
                 schoolFormData.ajaxUrl : '/wp-admin/admin-ajax.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    showSchoolMessage('success', 'Başvurunuz başarıyla gönderildi!');
                    $form[0].reset();
                } else {
                    showSchoolMessage('error', response.data || 'Bir hata oluştu. Lütfen tekrar deneyin.');
                }
            },
            error: function() {
                showSchoolMessage('error', 'Bir hata oluştu. Lütfen tekrar deneyin.');
            },
            complete: function() {
                $submitBtn.prop('disabled', false);
                $submitBtn.html('Başvuru Gönder');
            }
        });
    }

    /**
     * Okul formu validasyonu
     */
    function validateSchoolForm($form) {
        let isValid = true;
        
        // Zorunlu alanlar
        $form.find('input[required], select[required], textarea[required]').each(function() {
            if (!$(this).val().trim()) {
                $(this).addClass('error');
                isValid = false;
            } else {
                $(this).removeClass('error');
            }
        });
        
        if (!isValid) {
            showSchoolMessage('error', 'Lütfen tüm zorunlu alanları doldurun.');
        }
        
        return isValid;
    }

    /**
     * Okul formu validasyon ayarları
     */
    function setupSchoolFormValidation() {
        // Gerçek zamanlı validasyon
        $('.school-form input, .school-form select, .school-form textarea').on('blur', function() {
            if ($(this).prop('required') && !$(this).val().trim()) {
                $(this).addClass('error');
            } else {
                $(this).removeClass('error');
            }
        });
    }

    /**
     * Okul formu mesaj göster
     */
    function showSchoolMessage(type, message) {
        const messageHTML = '<div class="form-message ' + type + '">' + message + '</div>';
        
        // Mevcut mesajları kaldır
        $('.form-message').remove();
        
        // Yeni mesajı ekle
        $('.school-form').prepend(messageHTML);
        
        // Mesajı otomatik kaldır
        setTimeout(function() {
            $('.form-message').fadeOut(function() {
                $(this).remove();
            });
        }, 5000);
    }

})(jQuery);