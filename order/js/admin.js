$(document).ready(function() {

    /*
     * 種類
     */
    $('select[name=kind]').on('change', function() {
        if ($(this).val() == 'digital') {
            $('.for-digital').show();
        } else {
            $('.for-digital').hide();
        }
    });
    if ($('select[name=kind]').val() == 'digital') {
        $('.for-digital').show();
    } else {
        $('.for-digital').hide();
    }

    /*
     * 提供方法
     */
    $('select[name=provide]').on('change', function() {
        if ($(this).val() == 'delivery') {
            $('.for-delivery').show();
        } else {
            $('.for-delivery').hide();
        }
        if ($(this).val() == 'direct') {
            $('.for-email, .for-not_direct').hide();
        } else {
            $('.for-email, .for-not_direct').show();
        }
    });
    if ($('select[name=provide]').val() == 'delivery') {
        $('.for-delivery').show();
    } else {
        $('.for-delivery').hide();
    }
    if ($('select[name=provide]').val() == 'direct') {
        $('.for-email, .for-not_direct').hide();
    } else {
        $('.for-email, .for-not_direct').show();
    }

    /*
     * 配送日
     */
    $('input[name=shipping_date]').datetimepicker({
        format: 'Y-m-d',
        timepicker: false
    });

    /*
     * 送料（上乗せ） - 地方ごとにまとめて入力
     */
    $('.surcharge_region_fill').on('click', function() {
        var region = $(this).closest('.surcharge_region');

        region.find('.surcharge_value').val(region.find('.surcharge_region_value').val()).trigger('input');
    });
    $('.surcharge_region_value').on('keydown', function(e) {
        // Enterでフォームを送信せず、まとめて入力する
        if (e.key === 'Enter') {
            e.preventDefault();
            $(this).closest('.surcharge_region').find('.surcharge_region_fill').trigger('click');
        }
    });

    /*
     * 注文 - ダウンロード案内の送信（送り先を示して確認する）
     */
    $('form.download').on('submit', function() {
        if (window.confirm($(this).data('confirm'))) {
            return true;
        } else {
            $(this).find(':submit').removeAttr('disabled');

            return false;
        }
    });

    /*
     * 注文 - 送料を計算（入力中の内容を送り、公開側の注文と同じ計算をサーバーで行う）
     */
    $('#order_delivery_cost_calculate').on('click', function() {
        var button = $(this);
        var form   = button.closest('form');
        var result = $('#order_delivery_cost_result');

        button.prop('disabled', true);
        result.text('');

        $.ajax({
            type: 'post',
            url: button.data('url'),
            data: form.serialize() + '&_type=json',
            dataType: 'json'
        }).done(function(response) {
            if (response.status == 'OK') {
                form.find('input[name=delivery_cost]').val(response.values.delivery_cost).trigger('input');
                result.text('商品合計 ' + Number(response.values.subtotal).toLocaleString() + '円・' + response.values.quantity + '点で計算しました。');
            } else {
                var messages = [];
                for (var key in response.messages) {
                    messages.push(response.messages[key]);
                }
                if (typeof response.message === 'string') {
                    messages.push(response.message);
                }
                window.alert(messages.join('\n'));
            }
        }).fail(function() {
            window.alert('送料を計算できませんでした。');
        }).always(function() {
            button.prop('disabled', false);
        });
    });

    /*
     * 商品行 - 直接入力
     */
    function toggleOrderRecordItemRow(row) {
        if (row.find('select[name="spec_id[]"]').val() == '__custom__') {
            row.find('.order_record_item_name, .order_record_item_price').show();
        } else {
            row.find('.order_record_item_name, .order_record_item_price').hide();
        }
    }
    $(document).on('change', '#order_record_item_rows select[name="spec_id[]"]', function() {
        toggleOrderRecordItemRow($(this).closest('.order_record_item_row'));
    });
    $('#order_record_item_rows .order_record_item_row').each(function() {
        toggleOrderRecordItemRow($(this));
    });

    /*
     * 商品行の追加
     */
    $('#order_record_item_add').on('click', function() {
        var row = $('#order_record_item_rows .order_record_item_row').first().clone();
        row.find('select').val('');
        row.find('input[name="quantity[]"]').val('1');
        row.find('.order_record_item_name, .order_record_item_price').val('').hide();
        $('#order_record_item_rows').append(row);
    });

});
