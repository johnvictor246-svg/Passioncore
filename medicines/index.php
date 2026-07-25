<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/auth.php';
$user = require_role('administrator', 'pharmacist');
$flash = pull_flash();
$medicines = database()->query(
    'SELECT medicines.*, COALESCE(SUM(CASE WHEN medicine_batches.expiry_date >= CURDATE()
        THEN medicine_batches.quantity_available ELSE 0 END), 0) AS available_stock,
        MIN(CASE WHEN medicine_batches.quantity_available > 0 THEN medicine_batches.expiry_date END) AS next_expiry
     FROM medicines LEFT JOIN medicine_batches ON medicine_batches.medicine_id = medicines.id
     GROUP BY medicines.id ORDER BY medicines.generic_name'
)->fetchAll();
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Medicine inventory | <?= escape(APP_NAME) ?></title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="<?= escape(APP_URL) ?>/assets/css/app.css"></head>
<body><nav class="navbar navbar-dark bg-primary"><div class="container"><a class="navbar-brand" href="<?= escape(APP_URL) ?>/dashboard.php">PassionCore HMS</a></div></nav><main class="container py-5">
<?php if($flash):?><div class="alert alert-<?= escape($flash['type']) ?>"><?= escape($flash['message']) ?></div><?php endif;?>
<div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-4"><div><a href="<?= escape(APP_URL) ?>/dashboard.php" class="small text-decoration-none">&larr; Dashboard</a><h1 class="h2 fw-bold">Medicine inventory</h1></div><a class="btn btn-primary align-self-md-start" href="<?= escape(APP_URL) ?>/medicines/manage.php">Add medicine</a></div>
<section class="table-card shadow-sm"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Medicine</th><th>Form / strength</th><th>Available</th><th>Next expiry</th><th>Status</th><th></th></tr></thead><tbody>
<?php if(!$medicines):?><tr><td colspan="6" class="text-center py-5 text-secondary">No medicines added.</td></tr><?php endif;?>
<?php foreach($medicines as $medicine): $low=(int)$medicine['available_stock'] <= (int)$medicine['reorder_level'];?><tr><td><strong><?= escape($medicine['generic_name']) ?></strong><div class="small text-secondary"><?= escape(($medicine['brand_name']?:'Generic').' · '.$medicine['medicine_code']) ?></div></td><td><?= escape($medicine['dosage_form'].' · '.$medicine['strength']) ?></td><td><span class="<?= $low?'text-danger fw-bold':'' ?>"><?= (int)$medicine['available_stock'] ?></span><?php if($low):?><div class="small text-danger">Low stock</div><?php endif;?></td><td><?= $medicine['next_expiry']?escape(date('d M Y',strtotime($medicine['next_expiry']))):'—' ?></td><td><span class="badge text-bg-<?= $medicine['status']==='active'?'success':'secondary' ?>"><?= escape(ucfirst($medicine['status'])) ?></span></td><td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= escape(APP_URL) ?>/medicines/batch.php?medicine_id=<?= (int)$medicine['id'] ?>">Batches</a> <a class="btn btn-sm btn-outline-secondary" href="<?= escape(APP_URL) ?>/medicines/manage.php?id=<?= (int)$medicine['id'] ?>">Edit</a></td></tr><?php endforeach;?>
</tbody></table></div></section></main></body></html>
