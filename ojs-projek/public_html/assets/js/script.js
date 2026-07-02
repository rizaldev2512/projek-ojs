// =============================================
// FILE: assets/js/script.js
// JavaScript Global untuk website
// =============================================

$(document).ready(function() {
    
    // ===== 1. AUTO DISMISS ALERT =====
    setTimeout(function() {
        $('.alert').fadeOut('slow', function() {
            $(this).remove();
        });
    }, 5000);
    
    // ===== 2. CONFIRM DELETE =====
    $('.delete-confirm').on('click', function(e) {
        e.preventDefault();
        var message = $(this).data('message') || 'Yakin ingin menghapus data ini?';
        if (confirm(message)) {
            window.location.href = $(this).attr('href');
        }
    });
    
    // ===== 3. FORM VALIDATION =====
    $('.validate-form').on('submit', function(e) {
        var valid = true;
        $(this).find('[required]').each(function() {
            if ($(this).val().trim() === '') {
                $(this).addClass('is-invalid');
                valid = false;
            } else {
                $(this).removeClass('is-invalid');
            }
        });
        if (!valid) {
            e.preventDefault();
            alert('Harap isi semua field yang wajib diisi.');
        }
    });
    
    // ===== 4. PASSWORD STRENGTH INDICATOR =====
    $('#password, #confirm_password').on('keyup', function() {
        var password = $('#password').val();
        var confirm = $('#confirm_password').val();
        
        if (password.length > 0) {
            // Password strength
            var strength = 0;
            if (password.length >= 6) strength++;
            if (password.match(/[a-z]+/)) strength++;
            if (password.match(/[A-Z]+/)) strength++;
            if (password.match(/[0-9]+/)) strength++;
            if (password.match(/[$@#&!]+/)) strength++;
            
            var indicators = {
                0: { text: 'Sangat Lemah', class: 'danger' },
                1: { text: 'Lemah', class: 'danger' },
                2: { text: 'Sedang', class: 'warning' },
                3: { text: 'Kuat', class: 'info' },
                4: { text: 'Sangat Kuat', class: 'success' }
            };
            
            var indicator = indicators[strength] || indicators[0];
            $('#passwordStrength').removeClass('d-none');
            $('#passwordStrength .progress-bar')
                .css('width', (strength / 5 * 100) + '%')
                .removeClass('bg-danger bg-warning bg-info bg-success')
                .addClass('bg-' + indicator.class)
                .text(indicator.text);
        } else {
            $('#passwordStrength').addClass('d-none');
        }
        
        // Confirm password match
        if (confirm.length > 0 && password !== confirm) {
            $('#confirm_password').addClass('is-invalid');
            $('#passwordMatch').text('Password tidak cocok').removeClass('d-none');
        } else if (confirm.length > 0) {
            $('#confirm_password').removeClass('is-invalid');
            $('#passwordMatch').text('Password cocok ✓').removeClass('d-none text-danger').addClass('text-success');
        } else {
            $('#confirm_password').removeClass('is-invalid');
            $('#passwordMatch').addClass('d-none');
        }
    });
    
    // ===== 5. TOOLTIP =====
    $('[data-toggle="tooltip"]').tooltip();
    
    // ===== 6. POPOVER =====
    $('[data-toggle="popover"]').popover();
    
    // ===== 7. TABLE SEARCH =====
    $('#tableSearch').on('keyup', function() {
        var value = $(this).val().toLowerCase();
        $('.table tbody tr').filter(function() {
            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
        });
    });
    
    // ===== 8. SELECT ALL CHECKBOX =====
    $('#selectAll').on('change', function() {
        $('.select-item').prop('checked', $(this).prop('checked'));
    });
    
    // ===== 9. LOADING SPINNER =====
    $('.btn-submit').on('click', function() {
        var $btn = $(this);
        if ($btn.closest('form')[0] && $btn.closest('form')[0].checkValidity()) {
            $btn.prop('disabled', true);
            $btn.html('<i class="fas fa-spinner fa-spin"></i> Loading...');
            setTimeout(function() {
                $btn.prop('disabled', false);
                $btn.html($btn.data('original-text') || 'Submit');
            }, 10000);
        }
    });
    
    // ===== 10. BACK TO TOP =====
    var $backToTop = $('#backToTop');
    if ($backToTop.length) {
        $(window).scroll(function() {
            if ($(this).scrollTop() > 300) {
                $backToTop.fadeIn();
            } else {
                $backToTop.fadeOut();
            }
        });
        
        $backToTop.on('click', function(e) {
            e.preventDefault();
            $('html, body').animate({ scrollTop: 0 }, 300);
        });
    }
    
    // ===== 11. RESPONSIVE TABLE =====
    $('.table-responsive').each(function() {
        if ($(this).find('table').width() > $(this).width()) {
            $(this).css('overflow-x', 'auto');
        }
    });
    
    // ===== 12. FILE INPUT PREVIEW =====
    $('.file-input-preview').on('change', function() {
        var file = this.files[0];
        var $preview = $(this).closest('.form-group').find('.file-preview');
        
        if (file) {
            var reader = new FileReader();
            reader.onload = function(e) {
                $preview.html('<img src="' + e.target.result + '" class="img-thumbnail" style="max-height: 150px;">');
                $preview.removeClass('d-none');
            };
            reader.readAsDataURL(file);
        } else {
            $preview.addClass('d-none');
        }
    });
    
    // ===== 13. MODAL CONFIRM =====
    $('.modal-confirm').on('show.bs.modal', function(event) {
        var button = $(event.relatedTarget);
        var title = button.data('title') || 'Konfirmasi';
        var message = button.data('message') || 'Anda yakin?';
        var url = button.data('url') || '';
        var method = button.data('method') || 'POST';
        
        var modal = $(this);
        modal.find('.modal-title').text(title);
        modal.find('.modal-body p').text(message);
        modal.find('.confirm-form').attr('action', url);
        modal.find('.confirm-method').val(method);
    });
    
    // ===== 14. AUTOCOMPLETE =====
    // Untuk search autocomplete (implementasi sederhana)
    $('.autocomplete').each(function() {
        var $input = $(this);
        var dataUrl = $input.data('url');
        var minLength = $input.data('min-length') || 2;
        
        $input.on('keyup', function() {
            var value = $(this).val();
            if (value.length >= minLength && dataUrl) {
                $.get(dataUrl, { q: value }, function(data) {
                    // Handle response
                });
            }
        });
    });
    
    // ===== 15. NOTIFICATION TOAST =====
    window.showToast = function(message, type) {
        type = type || 'info';
        var colors = {
            success: '#28a745',
            error: '#dc3545',
            warning: '#ffc107',
            info: '#17a2b8'
        };
        
        var $toast = $('<div class="toast" style="position: fixed; bottom: 20px; right: 20px; z-index: 9999;">' +
            '<div class="toast-header" style="background: ' + (colors[type] || '#333') + '; color: white;">' +
            '<strong class="mr-auto">' + (type.charAt(0).toUpperCase() + type.slice(1)) + '</strong>' +
            '<button type="button" class="ml-2 mb-1 close" data-dismiss="toast">&times;</button>' +
            '</div>' +
            '<div class="toast-body">' + message + '</div>' +
            '</div>');
        
        $('body').append($toast);
        $toast.toast({ delay: 3000 });
        $toast.toast('show');
        
        setTimeout(function() {
            $toast.remove();
        }, 3500);
    };
    
    // ===== 16. COPY TO CLIPBOARD =====
    $('.copy-to-clipboard').on('click', function() {
        var text = $(this).data('copy-text') || $(this).text();
        var $temp = $('<input>');
        $('body').append($temp);
        $temp.val(text).select();
        document.execCommand('copy');
        $temp.remove();
        
        $(this).tooltip({
            title: 'Copied!',
            placement: 'top',
            trigger: 'click'
        });
        $(this).tooltip('show');
        setTimeout(function() {
            $(this).tooltip('hide');
        }, 2000);
    });
    
    // ===== 17. TINYMCE / RICH EDITOR =====
    // Uncomment jika pakai TinyMCE
    /*
    tinymce.init({
        selector: '.tinymce',
        height: 300,
        menubar: false,
        plugins: [
            'advlist autolink lists link image charmap print preview anchor',
            'searchreplace visualblocks code fullscreen',
            'insertdatetime media table paste code help wordcount'
        ],
        toolbar: 'undo redo | formatselect | bold italic backcolor | \
                  alignleft aligncenter alignright alignjustify | \
                  bullist numlist outdent indent | removeformat | help'
    });
    */
    
    // ===== 18. CALENDAR / DATEPICKER =====
    // Uncomment jika pakai datepicker
    /*
    $('.datepicker').datepicker({
        format: 'yyyy-mm-dd',
        autoclose: true,
        todayHighlight: true
    });
    */
    
    console.log('✅ OJS System loaded successfully');
});