<script>
    (function(window, document) {
        const defaultLocale = {
            format: 'DD/MM/YYYY',
            separator: ' - ',
            applyLabel: 'Terapkan',
            cancelLabel: 'Batal',
            customRangeLabel: 'Rentang Khusus',
            daysOfWeek: ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'],
            monthNames: [
                'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
            ],
            firstDay: 0
        };

        function buildOptions(options) {
            const pickerOptions = Object.assign({
                showDropdowns: true,
                linkedCalendars: false
            }, options || {});

            pickerOptions.locale = Object.assign(
                {},
                defaultLocale,
                (options && options.locale) || {}
            );

            return pickerOptions;
        }

        window.initSiguruDatePicker = function(element, options) {
            if (
                !window.jQuery ||
                typeof window.jQuery.fn.daterangepicker !== 'function' ||
                typeof window.moment !== 'function'
            ) {
                console.error('Date Range Picker atau Moment.js gagal dimuat.');
                return null;
            }

            const input = window.jQuery(element);

            if (!input.length) {
                return null;
            }

            const existingPicker = input.data('daterangepicker');

            if (existingPicker) {
                return existingPicker;
            }

            const pickerOptions = buildOptions(options);

            if (pickerOptions.singleDatePicker && !pickerOptions.startDate && input.val()) {
                const selectedDate = window.moment(
                    input.val(),
                    pickerOptions.locale.format,
                    true
                );

                if (selectedDate.isValid()) {
                    pickerOptions.startDate = selectedDate;
                }
            }

            input.daterangepicker(pickerOptions);

            const picker = input.data('daterangepicker');
            const filterMenu = input.closest('.dropdown-menu');
            const applyButton = picker?.container.find('button.applyBtn');
            const rangeSummary = picker?.container.find('.drp-selected');
            const originalMinDate = picker?.minDate ? picker.minDate.clone() : null;
            const alignPickerToPage = function() {
                if (!picker || !picker.isShowing || !picker.container.length) {
                    return;
                }

                const container = picker.container[0];
                const bounds = container.getBoundingClientRect();
                const padding = 16;
                const viewportWidth = document.documentElement.clientWidth;
                const viewportHeight = window.innerHeight;
                const left = Math.max(
                    padding,
                    Math.min(bounds.left, viewportWidth - bounds.width - padding)
                );
                const top = Math.max(
                    padding,
                    Math.min(bounds.top, viewportHeight - bounds.height - padding)
                );

                container.style.left = `${window.scrollX + left}px`;
                container.style.right = 'auto';
                container.style.top = `${window.scrollY + top}px`;
            };

            const schedulePickerAlignment = function() {
                window.requestAnimationFrame(alignPickerToPage);
            };

            const setApplyEnabled = function(enabled) {
                applyButton?.prop('disabled', !enabled)
                    .attr('aria-disabled', String(!enabled));
            };

            if (filterMenu.length && picker && picker.container.length) {
                picker.container[0].addEventListener('click', function(event) {
                    event.stopPropagation();
                });
            }

            if (picker && picker.container.length && !picker.singleDatePicker) {
                input.on('show.daterangepicker', function() {
                    picker.minDate = originalMinDate ? originalMinDate.clone() : null;
                    picker.updateView();
                    setApplyEnabled(false);
                    rangeSummary.text('Pilih tanggal mulai');
                    schedulePickerAlignment();
                    window.addEventListener('resize', schedulePickerAlignment);
                });

                input.on('hide.daterangepicker', function() {
                    window.removeEventListener('resize', schedulePickerAlignment);
                });

                picker.container.on('mousedown.siguruDateRangeSelection', '.drp-calendar td.available', function() {
                    window.setTimeout(function() {
                        if (!picker.endDate) {
                            picker.minDate = picker.startDate.clone().startOf('day');
                            picker.updateView();
                            setApplyEnabled(false);
                            rangeSummary.text('Pilih tanggal akhir');
                            return;
                        }

                        picker.minDate = originalMinDate ? originalMinDate.clone() : null;
                        picker.updateView();
                        picker.leftCalendar.month = picker.endDate.clone().date(2);
                        picker.renderCalendar('left');
                        setApplyEnabled(true);
                        rangeSummary.text(
                            picker.startDate.format(picker.locale.format)
                            + picker.locale.separator
                            + picker.endDate.format(picker.locale.format)
                        );
                    }, 0);
                });
            }

            return picker;
        };

        document.addEventListener('DOMContentLoaded', function() {
            if (!window.jQuery || !window.jQuery('[data-date-picker="single"]').length) {
                return;
            }

            window.jQuery('[data-date-picker="single"]').each(function() {
                window.initSiguruDatePicker(this, {
                    singleDatePicker: true,
                    autoApply: true,
                    locale: {
                        format: 'YYYY-MM-DD',
                        applyLabel: 'Pilih'
                    }
                });
            });
        });
    })(window, document);
</script>
