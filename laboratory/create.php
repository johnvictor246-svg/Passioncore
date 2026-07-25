<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/config/auth.php';$user=require_role('doctor');$cid=filter_input(INPUT_GET,'consultation_id',FILTER_VALIDATE_INT);$q=database()->prepare('SELECT consultations.*,patients.patient_number,patients.first_name,patients.last_name FROM consultations INNER JOIN patients ON patients.id=consultations.patient_id INNER JOIN doctors ON doctors.id=consultations.doctor_id WHERE consultations.id=:id AND doctors.user_id=:uid');$q->execute(['id'=>$cid,'uid'=>$user['id']]);$c=$q->fetch();if(!$c){http_response_code(403);exit('Consultation not available.');}$tests=database()->query('SELECT * FROM lab_tests WHERE status="active" ORDER BY category,test_name')->fetchAll();$errors=[];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $ids = array_values(array_unique(array_filter(array_map('intval', $_POST['test_ids'] ?? []))));
    $priority = (string) ($_POST['priority'] ?? 'routine');
    $notes = trim((string) ($_POST['clinical_notes'] ?? ''));

    if (!$ids || !in_array($priority, ['routine', 'urgent', 'stat'], true)) {
        $errors[] = 'Select at least one test and a valid priority.';
    }
    if (mb_strlen($notes) > 1000) {
        $errors[] = 'Clinical notes must contain no more than 1,000 characters.';
    }

    $selectedTests = [];
    if (!$errors) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $testStatement = database()->prepare(
            "SELECT id, result_unit, reference_range
             FROM lab_tests
             WHERE status = 'active' AND id IN ($placeholders)"
        );
        $testStatement->execute($ids);
        $selectedTests = $testStatement->fetchAll();

        if (count($selectedTests) !== count($ids)) {
            $errors[] = 'One or more selected laboratory tests are invalid or inactive.';
        }
    }

    if (!$errors) {
        database()->beginTransaction();
        try {
            $insertOrder = database()->prepare(
                'INSERT INTO lab_orders
                    (order_number, consultation_id, patient_id, doctor_id, priority, clinical_notes)
                 VALUES
                    (:number, :consultation_id, :patient_id, :doctor_id, :priority, :notes)'
            );
            $insertOrder->execute([
                'number' => 'PENDING-' . bin2hex(random_bytes(8)),
                'consultation_id' => $cid,
                'patient_id' => $c['patient_id'],
                'doctor_id' => $c['doctor_id'],
                'priority' => $priority,
                'notes' => $notes ?: null,
            ]);
            $id = (int) database()->lastInsertId();
            $number = sprintf('LAB-%s-%06d', date('Y'), $id);
            database()->prepare(
                'UPDATE lab_orders SET order_number = :number WHERE id = :id'
            )->execute(['number' => $number, 'id' => $id]);

            $insertItem = database()->prepare(
                'INSERT INTO lab_order_items
                    (lab_order_id, lab_test_id, result_unit, reference_range)
                 VALUES
                    (:order_id, :test_id, :result_unit, :reference_range)'
            );
            foreach ($selectedTests as $test) {
                $insertItem->execute([
                    'order_id' => $id,
                    'test_id' => (int) $test['id'],
                    'result_unit' => $test['result_unit'],
                    'reference_range' => $test['reference_range'],
                ]);
            }

            audit_log('lab_order.created', null, ['lab_order_id' => $id]);
            database()->commit();
            flash('success', 'Lab order created.');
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
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Lab order | <?= escape(APP_NAME) ?></title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="<?= escape(APP_URL) ?>/assets/css/app.css"></head><body><nav class="navbar navbar-dark bg-primary"><div class="container"><a class="navbar-brand" href="<?= escape(APP_URL) ?>/dashboard.php">PassionCore HMS</a></div></nav><main class="container py-5"><section class="form-card shadow-sm"><h1 class="h3">Create lab order</h1><p><?= escape($c['patient_number'].' · '.$c['first_name'].' '.$c['last_name']) ?></p><?php if($errors):?><div class="alert alert-danger"><?= escape(implode(' ',$errors)) ?></div><?php endif;?><form method="post"><input type="hidden" name="csrf_token" value="<?= escape(csrf_token()) ?>"><div class="row g-2 mb-4"><?php foreach($tests as$t):?><div class="col-md-6"><label class="border rounded p-3 w-100"><input class="form-check-input me-2" type="checkbox" name="test_ids[]" value="<?= (int)$t['id'] ?>"><strong><?= escape($t['test_name']) ?></strong><small class="d-block text-secondary"><?= escape($t['category'].' · '.$t['sample_type']) ?></small></label></div><?php endforeach;?></div><label class="form-label">Priority</label><select class="form-select mb-3" name="priority"><option value="routine">Routine</option><option value="urgent">Urgent</option><option value="stat">STAT</option></select><label class="form-label">Clinical notes</label><textarea class="form-control mb-3" name="clinical_notes" maxlength="1000"></textarea><button class="btn btn-primary">Create lab order</button></form></section></main></body></html>
