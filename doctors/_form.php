<?php
/** @var array $values */
/** @var array $departments */
/** @var array $doctorUsers */
/** @var array $errors */
/** @var string $submitLabel */
?>
<?php if ($errors): ?>
    <div class="alert alert-danger"><ul class="mb-0">
        <?php foreach ($errors as $error): ?><li><?= escape($error) ?></li><?php endforeach; ?>
    </ul></div>
<?php endif; ?>
<form method="post">
    <input type="hidden" name="csrf_token" value="<?= escape(csrf_token()) ?>">
    <div class="row g-3">
        <div class="col-12 col-md-6">
            <label class="form-label" for="user_id">Doctor login account</label>
            <select class="form-select" id="user_id" name="user_id" required>
                <option value="">Select account</option>
                <?php foreach ($doctorUsers as $doctorUser): ?>
                    <option value="<?= (int) $doctorUser['id'] ?>" <?= (int) $values['user_id'] === (int) $doctorUser['id'] ? 'selected' : '' ?>>
                        <?= escape($doctorUser['full_name'] . ' — ' . $doctorUser['email']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="form-text">Create a user with the Doctor role first if it is not listed.</div>
        </div>
        <div class="col-12 col-md-6">
            <label class="form-label" for="department_id">Department</label>
            <select class="form-select" id="department_id" name="department_id" required>
                <option value="">Select department</option>
                <?php foreach ($departments as $department): ?>
                    <option value="<?= (int) $department['id'] ?>" <?= (int) $values['department_id'] === (int) $department['id'] ? 'selected' : '' ?>>
                        <?= escape($department['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12 col-md-6">
            <label class="form-label" for="specialization">Specialization</label>
            <input class="form-control" id="specialization" name="specialization" maxlength="150" value="<?= escape($values['specialization']) ?>" required>
        </div>
        <div class="col-12 col-md-6">
            <label class="form-label" for="qualification">Qualifications</label>
            <input class="form-control" id="qualification" name="qualification" maxlength="255" value="<?= escape($values['qualification']) ?>" required>
        </div>
        <div class="col-12 col-md-6">
            <label class="form-label" for="registration_number">Medical registration number</label>
            <input class="form-control" id="registration_number" name="registration_number" maxlength="100" value="<?= escape($values['registration_number']) ?>" required>
        </div>
        <div class="col-12 col-md-3">
            <label class="form-label" for="consultation_fee">Consultation fee</label>
            <input class="form-control" id="consultation_fee" name="consultation_fee" type="number" min="0" max="999999.99" step="0.01" value="<?= escape($values['consultation_fee']) ?>" required>
        </div>
        <div class="col-12 col-md-3">
            <label class="form-label" for="room_number">Room</label>
            <input class="form-control" id="room_number" name="room_number" maxlength="30" value="<?= escape($values['room_number']) ?>">
        </div>
        <div class="col-12 col-md-6">
            <label class="form-label" for="phone">Professional phone</label>
            <input class="form-control" id="phone" name="phone" type="tel" maxlength="30" value="<?= escape($values['phone']) ?>">
        </div>
        <div class="col-12 col-md-6">
            <label class="form-label" for="status">Availability status</label>
            <select class="form-select" id="status" name="status">
                <option value="active" <?= $values['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="on_leave" <?= $values['status'] === 'on_leave' ? 'selected' : '' ?>>On leave</option>
                <option value="inactive" <?= $values['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
        </div>
        <div class="col-12">
            <label class="form-label" for="bio">Professional biography</label>
            <textarea class="form-control" id="bio" name="bio" rows="4" maxlength="3000"><?= escape($values['bio']) ?></textarea>
        </div>
    </div>
    <div class="d-flex gap-2 mt-4">
        <button class="btn btn-primary" type="submit"><?= escape($submitLabel) ?></button>
        <a class="btn btn-outline-secondary" href="<?= escape(APP_URL) ?>/doctors/">Cancel</a>
    </div>
</form>
