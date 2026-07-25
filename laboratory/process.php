<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/config/auth.php';$user=require_role('laboratory');$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);$q=database()->prepare('SELECT * FROM lab_orders WHERE id=:id');$q->execute(['id'=>$id]);$order=$q->fetch();if(!$order){http_response_code(404);exit('Order not found.');}$load=function()use($id){$s=database()->prepare('SELECT lab_order_items.*,lab_tests.test_name FROM lab_order_items INNER JOIN lab_tests ON lab_tests.id=lab_order_items.lab_test_id WHERE lab_order_id=:id');$s->execute(['id'=>$id]);return$s->fetchAll();};$items=$load();$errors=[];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? 'save');

    if (!in_array($action, ['collect', 'save', 'complete'], true)) {
        http_response_code(400);
        exit('Invalid laboratory action.');
    }

    if ($action === 'collect') {
        if ($order['status'] !== 'ordered' || !$items) {
            http_response_code(409);
            exit('This laboratory order cannot be collected.');
        }

        database()->beginTransaction();
        try {
            $updateOrder = database()->prepare(
                'UPDATE lab_orders
                 SET status = "collected", collected_at = NOW()
                 WHERE id = :id AND status = "ordered"'
            );
            $updateOrder->execute(['id' => $id]);
            if ($updateOrder->rowCount() !== 1) {
                throw new RuntimeException('The laboratory order was changed by another user.');
            }
            audit_log('lab_order.collected', null, ['lab_order_id' => (int) $id]);
            database()->commit();
            flash('success', 'Sample marked collected.');
            redirect('/laboratory/process.php?id=' . $id);
        } catch (Throwable $exception) {
            if (database()->inTransaction()) {
                database()->rollBack();
            }
            throw $exception;
        }
    }

    if (!in_array($order['status'], ['collected', 'in_progress'], true) || !$items) {
        http_response_code(409);
        exit('Results cannot be changed for this laboratory order.');
    }

    $submittedItems = [];
    foreach ($items as $item) {
        $itemId = (int) $item['id'];
        $value = trim((string) ($_POST['result'][$itemId] ?? ''));
        $flag = (string) ($_POST['flag'][$itemId] ?? 'normal');
        $notes = trim((string) ($_POST['notes'][$itemId] ?? ''));

        if ($action === 'complete' && $value === '') {
            $errors[] = 'Enter every test result before completion.';
        }
        if (!in_array($flag, ['normal', 'high', 'low', 'critical', 'not_applicable'], true)) {
            $errors[] = 'Select a valid result flag for every test.';
        }
        if (mb_strlen($value) > 255 || mb_strlen($notes) > 1000) {
            $errors[] = 'A result or result note exceeds the allowed length.';
        }

        $submittedItems[] = [
            'id' => $itemId,
            'value' => $value ?: null,
            'flag' => $flag,
            'notes' => $notes ?: null,
        ];
    }

    if (!$errors) {
        database()->beginTransaction();
        try {
            $updateItem = database()->prepare(
                'UPDATE lab_order_items
                 SET result_value = :value, abnormal_flag = :flag, result_notes = :notes,
                     verified_by = :verified_by,
                     verified_at = IF(:is_complete = 1, NOW(), NULL)
                 WHERE id = :id AND lab_order_id = :order_id'
            );
            foreach ($submittedItems as $submittedItem) {
                $updateItem->execute([
                    'value' => $submittedItem['value'],
                    'flag' => $submittedItem['flag'],
                    'notes' => $submittedItem['notes'],
                    'verified_by' => $action === 'complete' ? (int) $user['id'] : null,
                    'is_complete' => $action === 'complete' ? 1 : 0,
                    'id' => $submittedItem['id'],
                    'order_id' => $id,
                ]);
            }

            $status = $action === 'complete' ? 'completed' : 'in_progress';
            database()->prepare(
                'UPDATE lab_orders
                 SET status = :status,
                     completed_at = IF(:is_complete = 1, NOW(), NULL)
                 WHERE id = :id'
            )->execute([
                'status' => $status,
                'is_complete' => $action === 'complete' ? 1 : 0,
                'id' => $id,
            ]);
            audit_log('lab_order.results_saved', null, [
                'lab_order_id' => (int) $id,
                'status' => $status,
            ]);
            database()->commit();
            flash('success', $status === 'completed' ? 'Results completed.' : 'Results saved.');
            redirect('/laboratory/view.php?id=' . $id);
        } catch (Throwable $exception) {
            if (database()->inTransaction()) {
                database()->rollBack();
            }
            throw $exception;
        }
    }
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Process lab order</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="<?= escape(APP_URL) ?>/assets/css/app.css"></head><body><nav class="navbar navbar-dark bg-primary"><div class="container"><a class="navbar-brand" href="<?= escape(APP_URL) ?>/dashboard.php">PassionCore HMS</a></div></nav><main class="container py-5"><section class="form-card shadow-sm"><h1 class="h3">Process <?= escape($order['order_number']) ?></h1><?php if($errors):?><div class="alert alert-danger"><?= escape(implode(' ',$errors)) ?></div><?php endif;?><?php if($order['status']==='ordered'):?><form method="post"><input type="hidden" name="csrf_token" value="<?= escape(csrf_token()) ?>"><button class="btn btn-primary" name="action" value="collect">Mark sample collected</button></form><?php else:?><form method="post"><input type="hidden" name="csrf_token" value="<?= escape(csrf_token()) ?>"><table class="table"><thead><tr><th>Test</th><th>Result</th><th>Flag</th><th>Notes</th></tr></thead><tbody><?php foreach($items as$item):?><tr><td><?= escape($item['test_name']) ?><div class="small"><?= escape($item['reference_range']?:'') ?></div></td><td><input class="form-control" name="result[<?= (int)$item['id'] ?>]" value="<?= escape((string)$item['result_value']) ?>"></td><td><select class="form-select" name="flag[<?= (int)$item['id'] ?>]"><?php foreach(['normal','high','low','critical','not_applicable']as$f):?><option value="<?= $f ?>" <?= $item['abnormal_flag']===$f?'selected':'' ?>><?= escape(ucwords(str_replace('_',' ',$f))) ?></option><?php endforeach;?></select></td><td><input class="form-control" name="notes[<?= (int)$item['id'] ?>]" value="<?= escape((string)$item['result_notes']) ?>"></td></tr><?php endforeach;?></tbody></table><button class="btn btn-outline-primary" name="action" value="save">Save progress</button> <button class="btn btn-success" name="action" value="complete">Complete results</button></form><?php endif;?></section></main></body></html>
