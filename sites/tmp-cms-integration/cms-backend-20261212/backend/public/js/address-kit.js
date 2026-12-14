(function (window, $) {
    'use strict';

    function setOptions($select, items, placeholder) {
        $select.empty().append($('<option>', { value: '', text: placeholder }));

        $.each(items || [], function (_, item) {
            $select.append($('<option>', {
                value: item.code,
                text: item.name,
                'data-name': item.name
            }));
        });
    }

    function setSelectedName($select, $hidden) {
        var selectedName = $select.find('option:selected').data('name') || '';
        $hidden.val(selectedName);
    }

    function init(root, options) {
        var settings = $.extend({
            provincesUrl: '/api/addresses/provinces',
            communesUrlTemplate: '/api/addresses/provinces/:provinceCode/communes',
            provincePlaceholder: 'Chon tinh/thanh',
            communePlaceholder: 'Chon xa/phuong',
            loadingText: 'Dang tai...',
            errorText: 'Khong tai duoc du lieu'
        }, options || {});

        var $root = $(root);
        var $province = $root.find('[data-addresskit-province]');
        var $provinceName = $root.find('[data-addresskit-province-name]');
        var $commune = $root.find('[data-addresskit-commune]');
        var $communeName = $root.find('[data-addresskit-commune-name]');

        if (!$province.length || !$commune.length) {
            return;
        }

        $commune.prop('disabled', true);
        setOptions($province, [], settings.loadingText);

        $.getJSON(settings.provincesUrl)
            .done(function (response) {
                setOptions($province, response.data || [], settings.provincePlaceholder);

                var currentProvince = $province.data('selected');
                if (currentProvince) {
                    $province.val(String(currentProvince)).trigger('change.addresskit');
                }
            })
            .fail(function () {
                setOptions($province, [], settings.errorText);
                $province.prop('disabled', true);
            });

        $province.off('change.addresskit').on('change.addresskit', function () {
            var provinceCode = $province.val();
            setSelectedName($province, $provinceName);
            $communeName.val('');
            setOptions($commune, [], provinceCode ? settings.loadingText : settings.communePlaceholder);
            $commune.prop('disabled', true);

            if (!provinceCode) {
                return;
            }

            $.getJSON(settings.communesUrlTemplate.replace(':provinceCode', encodeURIComponent(provinceCode)))
                .done(function (response) {
                    setOptions($commune, response.data || [], settings.communePlaceholder);
                    $commune.prop('disabled', false);

                    var currentCommune = $commune.data('selected');
                    if (currentCommune) {
                        $commune.val(String(currentCommune));
                        setSelectedName($commune, $communeName);
                    }
                })
                .fail(function () {
                    setOptions($commune, [], settings.errorText);
                    $commune.prop('disabled', true);
                });
        });

        $commune.off('change.addresskit').on('change.addresskit', function () {
            setSelectedName($commune, $communeName);
        });
    }

    window.AddressKit = {
        init: init
    };
})(window, window.jQuery);
