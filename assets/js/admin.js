/**
 * School Form Plugin - Admin JavaScript
 * 
 * @package SchoolFormPlugin
 */

(function($) {
    'use strict';
    
    // DOM hazır olduğunda çalıştır
    $(document).ready(function() {
        initAdminFunctions();
    });
    
    /**
     * Admin işlevlerini başlat
     */
    function initAdminFunctions() {
        setupDeleteConfirmation();
        setupBulkActions();
        setupExportFunction();
        setupEntryDetailsModal();
        setupAppointmentsExport();
        setupAppointmentStatusAjax();
        setupSearchEnhancements();
        setupTableEnhancements();
        setupSettingsValidation();
    }
    
    /**
     * Silme onayı ayarla
     */
    function setupDeleteConfirmation() {
        $(document).on('click', '.button-link-delete', function(e) {
            const confirmed = confirm('Bu kaydı silmek istediğinizden emin misiniz?\n\nBu işlem geri alınamaz.');
            
            if (!confirmed) {
                e.preventDefault();
                return false;
            }
            
            // Loading durumu ekle
            const $button = $(this);
            $button.text('Siliniyor...');
            $button.prop('disabled', true);
        });
    }
    
    /**
     * Toplu işlemler ayarla
     */
    function setupBulkActions() {
        // Tümünü seç/seçme
        $(document).on('change', '#cb-select-all-1, #cb-select-all-2', function() {
            const isChecked = $(this).prop('checked');
            $('.wp-list-table tbody input[type="checkbox"]').prop('checked', isChecked);
            updateBulkActionButtons();
        });
        
        // Tekil checkbox değişiklikleri
        $(document).on('change', '.wp-list-table tbody input[type="checkbox"]', function() {
            updateBulkActionButtons();
            updateSelectAllCheckboxes();
        });
        
        // Toplu silme butonu
        if ($('#bulk-delete-btn').length === 0) {
            $('.tablenav .alignleft.actions').append(
                '<button type="button" id="bulk-delete-btn" class="button" style="display:none; margin-left: 10px;">Seçilenleri Sil</button>'
            );
        }
        
        $(document).on('click', '#bulk-delete-btn', function() {
            handleBulkDelete();
        });
    }
    
    /**
     * Toplu işlem butonlarını güncelle
     */
    function updateBulkActionButtons() {
        const checkedCount = $('.wp-list-table tbody input[type="checkbox"]:checked').length;
        const $bulkBtn = $('#bulk-delete-btn');
        
        if (checkedCount > 0) {
            $bulkBtn.show().text(`Seçilenleri Sil (${checkedCount})`);
        } else {
            $bulkBtn.hide();
        }
    }
    
    /**
     * Tümünü seç checkbox'larını güncelle
     */
    function updateSelectAllCheckboxes() {
        const totalCheckboxes = $('.wp-list-table tbody input[type="checkbox"]').length;
        const checkedCheckboxes = $('.wp-list-table tbody input[type="checkbox"]:checked').length;
        
        const $selectAllCheckboxes = $('#cb-select-all-1, #cb-select-all-2');
        
        if (checkedCheckboxes === 0) {
            $selectAllCheckboxes.prop('checked', false).prop('indeterminate', false);
        } else if (checkedCheckboxes === totalCheckboxes) {
            $selectAllCheckboxes.prop('checked', true).prop('indeterminate', false);
        } else {
            $selectAllCheckboxes.prop('checked', false).prop('indeterminate', true);
        }
    }
    
    /**
     * Toplu silme işlemi
     */
    function handleBulkDelete() {
        const $checkedBoxes = $('.wp-list-table tbody input[type="checkbox"]:checked');
        const selectedIds = [];
        
        $checkedBoxes.each(function() {
            selectedIds.push($(this).val());
        });
        
        if (selectedIds.length === 0) {
            alert('Lütfen silmek istediğiniz kayıtları seçin.');
            return;
        }
        
        const confirmed = confirm(
            `${selectedIds.length} kayıt silinecek.\n\nBu işlem geri alınamaz. Devam etmek istediğinizden emin misiniz?`
        );
        
        if (!confirmed) {
            return;
        }
        
        // Loading durumu
        const $bulkBtn = $('#bulk-delete-btn');
        const originalText = $bulkBtn.text();
        $bulkBtn.text('Siliniyor...').prop('disabled', true);
        
        // AJAX ile toplu silme
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'bulk_delete_school_forms',
                nonce: schoolFormAdmin.nonce,
                ids: selectedIds
            },
            success: function(response) {
                if (response.success) {
                    // Başarılı silme - sayfayı yenile
                    showAdminNotice('Seçilen kayıtlar başarıyla silindi.', 'success');
                    setTimeout(function() {
                        location.reload();
                    }, 1500);
                } else {
                    showAdminNotice(response.data.message || 'Silme işlemi başarısız.', 'error');
                    $bulkBtn.text(originalText).prop('disabled', false);
                }
            },
            error: function() {
                showAdminNotice('Bir hata oluştu. Lütfen tekrar deneyin.', 'error');
                $bulkBtn.text(originalText).prop('disabled', false);
            }
        });
    }
    
    /**
     * Export işlevini ayarla
     */
    function setupExportFunction() {
        $(document).on('click', '#export-data', function(e) {
            e.preventDefault();
            
            const $button = $(this);
            const originalText = $button.text();
            
            // Loading durumu
            $button.text('Dışa aktarılıyor...').prop('disabled', true);
            
            // Form oluştur ve gönder
            const $form = $('<form>', {
                method: 'POST',
                action: ajaxurl,
                style: 'display: none;'
            });
            
            $form.append($('<input>', {
                type: 'hidden',
                name: 'action',
                value: 'export_school_forms'
            }));
            
            $form.append($('<input>', {
                type: 'hidden',
                name: 'nonce',
                value: schoolFormAdmin.nonce
            }));
            
            // Arama filtresi varsa ekle
            const searchParam = new URLSearchParams(window.location.search).get('s');
            if (searchParam) {
                $form.append($('<input>', {
                    type: 'hidden',
                    name: 'search',
                    value: searchParam
                }));
            }
            
            $('body').append($form);
            $form.submit();
            $form.remove();
            
            // Button durumunu geri al
            setTimeout(function() {
                $button.text(originalText).prop('disabled', false);
            }, 2000);
        });
    }

    /**
     * Kayıt detay modali işlemleri
     */
    function setupEntryDetailsModal() {
        // Form kayıtları için modal
        const $entryModal = $('#entry-details-modal');
        if ($entryModal.length > 0) {
            const $modalBody = $entryModal.find('.modal-body');
            const $closeBtn = $entryModal.find('.modal-close');

            function openEntryModal(content) {
                $modalBody.html(content);
                $entryModal.show();
            }

            function closeEntryModal() {
                $entryModal.hide();
                $modalBody.empty();
            }

            $closeBtn.on('click', function(e) {
                e.preventDefault();
                closeEntryModal();
            });

            $entryModal.on('click', function(e) {
                if (e.target === this) {
                    closeEntryModal();
                }
            });

            $(document).on('keyup', function(e) {
                if (e.key === 'Escape' && $entryModal.is(':visible')) {
                    closeEntryModal();
                }
            });
        }

        // Randevular için modal
        const $appointmentModal = $('#appointment-details-modal');
        if ($appointmentModal.length > 0) {
            const $appointmentContent = $('#appointment-details-content');
            const $appointmentClose = $appointmentModal.find('.close');

            function openAppointmentModal(content) {
                $appointmentContent.html(content);
                $appointmentModal.show();
            }

            function closeAppointmentModal() {
                $appointmentModal.hide();
                $appointmentContent.empty();
            }

            $appointmentClose.on('click', function(e) {
                e.preventDefault();
                closeAppointmentModal();
            });

            $appointmentModal.on('click', function(e) {
                if (e.target === $appointmentModal[0]) {
                    closeAppointmentModal();
                }
            });

            $(document).on('keyup', function(e) {
                if (e.key === 'Escape' && $appointmentModal.is(':visible')) {
                    closeAppointmentModal();
                }
            });
        }

        // Detaylar butonuna tıklama - hem form hem randevu için
        $(document).on('click', '.view-details', function(e) {
            e.preventDefault();

            const $trigger = $(this);
            const entryId = $trigger.data('id');

            if (!entryId) {
                showAdminNotice('Detaylar yüklenemedi: Geçersiz kayıt kimliği.', 'error');
                return;
            }

            // Hangi sayfada olduğumuzu kontrol et
            const isAppointmentPage = window.location.href.indexOf('school-appointments') > -1;
            const action = isAppointmentPage ? 'get_appointment_details' : 'get_entry_details';
            const $targetModal = isAppointmentPage ? $('#appointment-details-content') : $('#entry-details-modal .modal-body');

            if (isAppointmentPage) {
                $('#appointment-details-content').html('<p>Detaylar yükleniyor...</p>');
                $('#appointment-details-modal').show();
            } else {
                $('#entry-details-modal .modal-body').html('<p>Detaylar yükleniyor...</p>');
                $('#entry-details-modal').show();
            }

            $.ajax({
                url: (window.schoolFormAdmin && schoolFormAdmin.ajaxUrl) ? schoolFormAdmin.ajaxUrl : (typeof ajaxurl !== 'undefined' ? ajaxurl : ''),
                type: 'POST',
                dataType: 'json',
                data: {
                    action: action,
                    id: entryId,
                    nonce: (window.schoolFormAdmin ? schoolFormAdmin.nonce : '')
                },
                success: function(response) {
                    if (response && response.success) {
                        $targetModal.html(response.data);
                    } else {
                        const message = (response && response.data) ? response.data : 'Detaylar alınamadı.';
                        $targetModal.html('<p>' + message + '</p>');
                        showAdminNotice(message, 'error');
                    }
                },
                error: function() {
                    const message = 'Detaylar alınırken bir hata oluştu.';
                    $targetModal.html('<p>' + message + '</p>');
                    showAdminNotice(message, 'error');
                }
            });
        });
    }

    /**
     * Randevular için export (CSV)
     */
    function setupAppointmentsExport() {
        $(document).on('click', '#export-appointments', function(e) {
            e.preventDefault();

            const $button = $(this);
            const originalText = $button.text();
            $button.text('Dışa aktarılıyor...').prop('disabled', true);

            const $form = $('<form>', {
                method: 'POST',
                action: ajaxurl,
                style: 'display: none;'
            });

            $form.append($('<input>', { type: 'hidden', name: 'action', value: 'export_appointments' }));
            $form.append($('<input>', { type: 'hidden', name: 'nonce', value: (window.schoolFormAdmin ? schoolFormAdmin.nonce : '') }));

            $('body').append($form);
            $form.submit();
            $form.remove();

            setTimeout(function() {
                $button.text(originalText).prop('disabled', false);
            }, 2000);
        });
    }

    /**
     * Randevu durumunu AJAX ile güncelle
     */
    function setupAppointmentStatusAjax() {
        $(document).on('click', 'a[href*="action=update_status"]', function(e) {
            e.preventDefault();

            const $btn = $(this);
            const href = $btn.attr('href');
            const query = href.split('?')[1] || '';
            const params = new URLSearchParams(query);
            const id = params.get('id');
            const status = params.get('status');

            if (!id || !status) {
                showAdminNotice('Geçersiz istek.', 'error');
                return;
            }

            const originalText = $btn.text();
            $btn.prop('disabled', true).text('Güncelleniyor...');

            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'update_appointment_status',
                    id: id,
                    status: status,
                    nonce: (window.schoolFormAdmin ? schoolFormAdmin.nonce : '')
                },
                success: function(response) {
                    if (response && response.success) {
                        showAdminNotice('Randevu durumu güncellendi.', 'success');

                        // Satır UI güncelle
                        const $row = $btn.closest('tr');
                        const $badge = $row.find('.status-badge');
                        $badge.removeClass('status-pending status-approved status-rejected');
                        if (status === 'approved') {
                            $badge.addClass('status-approved').text('Onaylandı');
                        } else {
                            $badge.addClass('status-rejected').text('Reddedildi');
                        }

                        // Onayla/Reddet linklerini kaldır
                        $row.find('a[href*="action=update_status"]').remove();
                    } else {
                        const msg = (response && response.data) ? response.data : 'Durum güncellenirken hata oluştu.';
                        showAdminNotice(msg, 'error');
                        $btn.prop('disabled', false).text(originalText);
                    }
                },
                error: function() {
                    showAdminNotice('Bir hata oluştu. Lütfen tekrar deneyin.', 'error');
                    $btn.prop('disabled', false).text(originalText);
                }
            });
        });
    }
    
    /**
     * Arama geliştirmeleri
     */
    function setupSearchEnhancements() {
        const $searchInput = $('input[name="s"]');
        
        if ($searchInput.length === 0) {
            return;
        }
        
        // Arama inputu için placeholder
        $searchInput.attr('placeholder', 'Okul adı veya sınıf numarası ara...');
        
        // Gerçek zamanlı arama önerisi (debounced)
        let searchTimeout;
        $searchInput.on('input', function() {
            clearTimeout(searchTimeout);
            const query = $(this).val().trim();
            
            if (query.length >= 2) {
                searchTimeout = setTimeout(function() {
                    // Burada arama önerileri gösterilebilir
                    console.log('Arama sorgusu:', query);
                }, 500);
            }
        });
        
        // Enter tuşu ile arama
        $searchInput.on('keypress', function(e) {
            if (e.which === 13) {
                $(this).closest('form').submit();
            }
        });
        
        // Arama temizleme butonu
        if ($searchInput.val().length > 0) {
            const $clearBtn = $('<button type="button" class="button" style="margin-left: 5px;">Temizle</button>');
            $searchInput.after($clearBtn);
            
            $clearBtn.on('click', function() {
                $searchInput.val('');
                $(this).closest('form').submit();
            });
        }
    }
    
    /**
     * Tablo geliştirmeleri
     */
    function setupTableEnhancements() {
        // Satır hover efekti
        $('.wp-list-table tbody tr').hover(
            function() {
                $(this).addClass('hover');
            },
            function() {
                $(this).removeClass('hover');
            }
        );
        
        // Sıralama göstergeleri
        $('.wp-list-table th.sortable').each(function() {
            const $th = $(this);
            if (!$th.find('.sort-indicator').length) {
                $th.append('<span class="sort-indicator"></span>');
            }
        });
        
        // Responsive tablo
        makeTableResponsive();
    }
    
    /**
     * Tabloyu responsive yap
     */
    function makeTableResponsive() {
        const $table = $('.wp-list-table');
        
        if ($table.length === 0) {
            return;
        }
        
        // Mobil görünümde sütun başlıklarını gizle
        function handleResponsiveTable() {
            if ($(window).width() < 782) {
                $table.addClass('mobile-view');
                
                // Her satır için veri etiketleri ekle
                $table.find('tbody tr').each(function() {
                    const $row = $(this);
                    $row.find('td').each(function(index) {
                        const $cell = $(this);
                        const $header = $table.find('thead th').eq(index);
                        const headerText = $header.text().trim();
                        
                        if (headerText && !$cell.attr('data-label')) {
                            $cell.attr('data-label', headerText);
                        }
                    });
                });
            } else {
                $table.removeClass('mobile-view');
            }
        }
        
        handleResponsiveTable();
        $(window).on('resize', debounce(handleResponsiveTable, 250));
    }
    
    /**
     * Ayarlar sayfası validasyonu
     */
    function setupSettingsValidation() {
        const $settingsForm = $('.school-forms-settings form');
        
        if ($settingsForm.length === 0) {
            return;
        }
        
        $settingsForm.on('submit', function(e) {
            let isValid = true;
            
            // Form başlığı validasyonu
            const $titleField = $settingsForm.find('input[name="form_title"]');
            if ($titleField.val().trim().length === 0) {
                showFieldError($titleField, 'Form başlığı gereklidir.');
                isValid = false;
            }
            
            // Gönder butonu metni validasyonu
            const $submitField = $settingsForm.find('input[name="submit_text"]');
            if ($submitField.val().trim().length === 0) {
                showFieldError($submitField, 'Gönder butonu metni gereklidir.');
                isValid = false;
            }
            
            if (!isValid) {
                e.preventDefault();
                showAdminNotice('Lütfen tüm gerekli alanları doldurun.', 'error');
            }
        });
    }
    
    /**
     * Alan hatası göster
     */
    function showFieldError($field, message) {
        $field.addClass('error');
        
        // Mevcut hata mesajını kaldır
        $field.siblings('.error-message').remove();
        
        // Yeni hata mesajı ekle
        $field.after('<p class="error-message" style="color: #d63638; margin-top: 5px;">' + message + '</p>');
    }
    
    /**
     * Admin bildirimi göster
     */
    function showAdminNotice(message, type) {
        const $notice = $('<div class="notice notice-' + type + ' is-dismissible"><p>' + message + '</p></div>');
        
        $('.wrap h1').after($notice);
        
        // Otomatik kaldır
        setTimeout(function() {
            $notice.fadeOut();
        }, 5000);
        
        // Kapatma butonu işlevi
        $notice.on('click', '.notice-dismiss', function() {
            $notice.fadeOut();
        });
    }
    
    /**
     * Debounce fonksiyonu
     */
    function debounce(func, wait, immediate) {
        let timeout;
        return function() {
            const context = this;
            const args = arguments;
            const later = function() {
                timeout = null;
                if (!immediate) func.apply(context, args);
            };
            const callNow = immediate && !timeout;
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
            if (callNow) func.apply(context, args);
        };
    }
    
    // Keyboard shortcuts
    $(document).on('keydown', function(e) {
        // Ctrl+A ile tümünü seç
        if (e.ctrlKey && e.keyCode === 65 && $('.wp-list-table').length > 0) {
            e.preventDefault();
            $('#cb-select-all-1').prop('checked', true).trigger('change');
        }
        
        // Delete tuşu ile seçilenleri sil
        if (e.keyCode === 46 && $('.wp-list-table tbody input[type="checkbox"]:checked').length > 0) {
            e.preventDefault();
            $('#bulk-delete-btn').trigger('click');
        }
    });
    
    // Sayfa yüklendiğinde URL parametrelerini kontrol et
    $(window).on('load', function() {
        const urlParams = new URLSearchParams(window.location.search);
        
        if (urlParams.get('deleted') === '1') {
            showAdminNotice('Kayıt başarıyla silindi.', 'success');
        }
        
        if (urlParams.get('settings-updated') === 'true') {
            showAdminNotice('Ayarlar başarıyla kaydedildi.', 'success');
        }
    });

})(jQuery);
