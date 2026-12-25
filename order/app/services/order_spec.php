<?php

import('app/services/log.php');

/**
 * 規格の登録
 *
 * @param array $queries
 * @param array $options
 *
 * @return resource
 */
function service_order_spec_insert($queries, $options = [])
{
    // 操作ログの記録
    service_log_record(null, 'order_specs', 'insert');

    // 規格を登録
    $resource = model('insert_order_specs', $queries, $options);
    if (!$resource) {
        error('データを登録できません。');
    }

    return $resource;
}

/**
 * 規格の編集
 *
 * @param array $queries
 * @param array $options
 *
 * @return resource
 */
function service_order_spec_update($queries, $options = [])
{
    $options = [
        'id'     => $options['id']     ?? null,
        'update' => $options['update'] ?? null,
    ];

    // 最終編集日時を確認
    if (isset($options['id']) && isset($options['update']) && (!isset($queries['set']['modified']) || $queries['set']['modified'] !== false)) {
        $order_specs = model('select_order_specs', [
            'where' => [
                'id = :id AND modified > :update',
                [
                    'id'     => $options['id'],
                    'update' => $options['update'],
                ],
            ],
        ]);
        if (!empty($order_specs)) {
            error('編集開始後にデータが更新されています。');
        }
    }

    // 操作ログの記録
    service_log_record(null, 'order_specs', 'update');

    // 規格を編集
    $resource = model('update_order_specs', $queries, $options);
    if (!$resource) {
        error('データを編集できません。');
    }

    return $resource;
}

/**
 * 規格の削除
 *
 * @param array $queries
 * @param array $options
 *
 * @return resource
 */
function service_order_spec_delete($queries, $options = [])
{
    // 操作ログの記録
    service_log_record(null, 'order_specs', 'delete');

    // 規格を削除
    $resource = model('delete_order_specs', $queries, $options);
    if (!$resource) {
        error('データを削除できません。');
    }

    return $resource;
}

/**
 * 注文がある規格のID
 *
 * 注文明細から参照されている規格は、削除できない（削除した注文の明細は数えない）
 *
 * @param array $spec_ids 規格のID
 *
 * @return array 注文がある規格のID（整数）
 */
function service_order_spec_ordered($spec_ids)
{
    $spec_ids = array_values(array_filter(array_map('intval', (array)$spec_ids)));
    if (empty($spec_ids)) {
        return [];
    }

    $order_record_items = model('select_order_record_items', [
        'select' => 'DISTINCT spec_id',
        'where'  => 'spec_id IN(' . implode(',', $spec_ids) . ') AND EXISTS(SELECT 1 FROM ' . DATABASE_PREFIX . 'order_records AS order_records WHERE order_records.id = ' . DATABASE_PREFIX . 'order_record_items.record_id AND order_records.deleted IS NULL)',
    ]);

    return array_map('intval', array_column($order_record_items, 'spec_id'));
}

/**
 * 注文がある商品のID
 *
 * 商品のどれかの規格に注文があれば、その商品は削除できない
 *
 * @param array $entry_ids 商品（エントリー）のID
 *
 * @return array 注文がある商品のID（整数）
 */
function service_order_spec_ordered_entries($entry_ids)
{
    $entry_ids = array_values(array_filter(array_map('intval', (array)$entry_ids)));
    if (empty($entry_ids)) {
        return [];
    }

    $order_specs = model('select_order_specs', [
        'select' => 'id, entry_id',
        'where'  => 'entry_id IN(' . implode(',', $entry_ids) . ')',
    ]);
    $ordered_spec_ids = service_order_spec_ordered(array_column($order_specs, 'id'));

    $ordered_entry_ids = [];
    foreach ($order_specs as $order_spec) {
        if (in_array(intval($order_spec['id']), $ordered_spec_ids, true)) {
            $ordered_entry_ids[] = intval($order_spec['entry_id']);
        }
    }

    return array_values(array_unique($ordered_entry_ids));
}

/**
 * 規格の並び順を一括変更
 *
 * @param array $data
 *
 * @return void
 */
function service_order_spec_sort($data)
{
    // 並び順を更新
    foreach ($data as $id => $sort) {
        if (!preg_match('/^[\w\-\/]+$/', $id)) {
            continue;
        }
        if (!preg_match('/^\d+$/', $sort)) {
            continue;
        }

        $resource = service_order_spec_update([
            'set'   => [
                'sort' => $sort,
            ],
            'where' => [
                'id = :id',
                [
                    'id' => $id,
                ],
            ],
        ]);
        if (!$resource) {
            error('データを編集できません。');
        }
    }

    return;
}
