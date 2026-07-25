<?php
/** @var array $values */
/** @var array $errors */
/** @var string $submitLabel */
?>
<?php if ($errors): ?>
    <div class="alert alert-danger" role="alert">
        <p class="fw-semibold mb-2">Please correct the following:</p>
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
                <li><?= escape($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post">
    <input type="hidden" name="csrf_token" value="<?= escape(csrf_token()) ?>">

    <fieldset class="mb-4">
        <legend class="h5">Personal information</legend>
        <div class="row g-3">
            <div class="col-12 col-md-6">
                <label class="form-label" for="first_name">First name</label>
                <input class="form-control" id="first_name" name="first_name" maxlength="100"
                       value="<?= escape($values['first_name']) ?>" required autofocus>
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label" for="last_name">Last name</label>
                <input class="form-control" id="last_name" name="last_name" maxlength="100"
                       value="<?= escape($values['last_name']) ?>" required>
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label" for="date_of_birth">Date of birth</label>
                <input class="form-control" id="date_of_birth" name="date_of_birth" type="date"
                       min="1900-01-01" max="<?= date('Y-m-d') ?>"
                       value="<?= escape($values['date_of_birth']) ?>" required>
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label" for="gender">Gender</label>
                <select class="form-select" id="gender" name="gender" required>
                    <?php foreach (['female' => 'Female', 'male' => 'Male', 'other' => 'Other', 'unknown' => 'Prefer not to say'] as $key => $label): ?>
                        <option value="<?= $key ?>" <?= $values['gender'] === $key ? 'selected' : '' ?>>
                            <?= escape($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label" for="blood_group">Blood group</label>
                <select class="form-select" id="blood_group" name="blood_group">
                    <option value="">Unknown</option>
                    <?php foreach (['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $group): ?>
                        <option value="<?= $group ?>" <?= $values['blood_group'] === $group ? 'selected' : '' ?>>
                            <?= $group ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </fieldset>

    <fieldset class="mb-4">
        <legend class="h5">Contact information</legend>
        <div class="row g-3">
            <div class="col-12 col-md-6">
                <label class="form-label" for="phone">Phone number</label>
                <input class="form-control" id="phone" name="phone" type="tel" maxlength="30"
                       value="<?= escape($values['phone']) ?>" required>
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label" for="email">Email address <span class="text-secondary">(optional)</span></label>
                <input class="form-control" id="email" name="email" type="email" maxlength="190"
                       value="<?= escape($values['email']) ?>">
            </div>
            <div class="col-12">
                <label class="form-label" for="address_line">Address</label>
                <input class="form-control" id="address_line" name="address_line" maxlength="255"
                       value="<?= escape($values['address_line']) ?>">
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label" for="city">City</label>
                <input class="form-control" id="city" name="city" maxlength="100"
                       value="<?= escape($values['city']) ?>">
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label" for="state">State</label>
                <input class="form-control" id="state" name="state" maxlength="100"
                       value="<?= escape($values['state']) ?>">
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label" for="postal_code">Postal code</label>
                <input class="form-control" id="postal_code" name="postal_code" maxlength="20"
                       value="<?= escape($values['postal_code']) ?>">
            </div>
        </div>
    </fieldset>

    <fieldset class="mb-4">
        <legend class="h5">Emergency contact</legend>
        <div class="row g-3">
            <div class="col-12 col-md-6">
                <label class="form-label" for="emergency_contact_name">Contact name</label>
                <input class="form-control" id="emergency_contact_name" name="emergency_contact_name"
                       maxlength="150" value="<?= escape($values['emergency_contact_name']) ?>">
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label" for="emergency_contact_phone">Contact phone</label>
                <input class="form-control" id="emergency_contact_phone" name="emergency_contact_phone"
                       type="tel" maxlength="30" value="<?= escape($values['emergency_contact_phone']) ?>">
            </div>
        </div>
    </fieldset>

    <fieldset class="mb-4">
        <legend class="h5">Clinical alerts</legend>
        <div class="row g-3">
            <div class="col-12 col-md-6">
                <label class="form-label" for="allergies">Known allergies</label>
                <textarea class="form-control" id="allergies" name="allergies" rows="4"
                          maxlength="2000"><?= escape($values['allergies']) ?></textarea>
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label" for="medical_notes">Important medical notes</label>
                <textarea class="form-control" id="medical_notes" name="medical_notes" rows="4"
                          maxlength="5000"><?= escape($values['medical_notes']) ?></textarea>
            </div>
            <?php if (array_key_exists('status', $values)): ?>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="status">Record status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="active" <?= $values['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $values['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
            <?php endif; ?>
        </div>
    </fieldset>

    <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-primary" type="submit"><?= escape($submitLabel) ?></button>
        <a class="btn btn-outline-secondary" href="<?= escape(APP_URL) ?>/patients/">Cancel</a>
    </div>
</form>
