<div class="dashboard-header">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 800;"><?= e($company['name']) ?> &bull; Settings</h1>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">Manage corporate profile information and commercial operational categories</p>
            </div>
            <div style="display: flex; gap: 0.5rem;">
                <a href="<?= url('/companies/members') ?>" class="btn btn-sm btn-outline-dark">👥 Team Members</a>
                <a href="<?= url('/companies/verification') ?>" class="btn btn-sm btn-primary">🛡️ Verification Badge</a>
            </div>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem; max-width: 800px;">
    <div class="card">
        <form action="<?= url('/companies/settings') ?>" method="POST">
            <?= csrf_field() ?>

            <div class="form-group">
                <label class="form-label" for="edit-name"><?= __('company_name') ?> *</label>
                <input type="text" id="edit-name" name="name" class="form-control" value="<?= e($company['name']) ?>" required>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label" for="edit-type">Primary Business Category *</label>
                    <select id="edit-type" name="company_type" class="form-select" required>
                        <option value="manufacturer" <?= $company['company_type'] === 'manufacturer' ? 'selected' : '' ?>><?= __('manufacturer') ?></option>
                        <option value="supplier" <?= $company['company_type'] === 'supplier' ? 'selected' : '' ?>><?= __('supplier') ?></option>
                        <option value="buyer" <?= $company['company_type'] === 'buyer' ? 'selected' : '' ?>><?= __('buyer') ?></option>
                        <option value="distributor" <?= $company['company_type'] === 'distributor' ? 'selected' : '' ?>><?= __('distributor') ?></option>
                        <option value="trading_company" <?= $company['company_type'] === 'trading_company' ? 'selected' : '' ?>><?= __('trading_company') ?></option>
                        <option value="agent_representative" <?= $company['company_type'] === 'agent_representative' ? 'selected' : '' ?>><?= __('agent_representative') ?></option>
                        <option value="logistics_company" <?= $company['company_type'] === 'logistics_company' ? 'selected' : '' ?>><?= __('logistics_company') ?></option>
                        <option value="service_provider" <?= $company['company_type'] === 'service_provider' ? 'selected' : '' ?>><?= __('service_provider') ?></option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="edit-tax">Tax ID / VAT Registration</label>
                    <input type="text" id="edit-tax" name="tax_number" class="form-control" value="<?= e($company['tax_number'] ?? '') ?>">
                </div>
            </div>

            <!-- Secondary Types -->
            <div class="form-group" style="border: 1px solid var(--border-color); padding: 1rem; border-radius: var(--radius-md); background: var(--bg-surface-muted);">
                <label class="form-label" style="margin-bottom: 0.5rem;">
                    <?= __('secondary_business_types') ?>
                </label>
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 0.5rem; font-size: 0.85rem;">
                    <?php
                    $allTypes = [
                        'manufacturer' => 'Manufacturer',
                        'supplier' => 'Supplier',
                        'buyer' => 'Buyer',
                        'distributor' => 'Distributor',
                        'trading_company' => 'Trading Company',
                        'agent_representative' => 'Agent / Representative',
                        'logistics_company' => 'Logistics Company',
                        'service_provider' => 'Service Provider',
                    ];
                    foreach ($allTypes as $key => $label): ?>
                        <label style="display: flex; align-items: center; gap: 0.4rem; cursor: pointer;">
                            <input type="checkbox" name="secondary_types[]" value="<?= $key ?>" <?= in_array($key, $secondary, true) ? 'checked' : '' ?>>
                            <span><?= $label ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label" for="edit-country"><?= __('country') ?></label>
                    <select id="edit-country" name="country_code" class="form-select">
                        <option value="TR" <?= $company['country_code'] === 'TR' ? 'selected' : '' ?>>Turkiye (TR)</option>
                        <option value="DE" <?= $company['country_code'] === 'DE' ? 'selected' : '' ?>>Germany (DE)</option>
                        <option value="GB" <?= $company['country_code'] === 'GB' ? 'selected' : '' ?>>United Kingdom (GB)</option>
                        <option value="US" <?= $company['country_code'] === 'US' ? 'selected' : '' ?>>United States (US)</option>
                        <option value="IT" <?= $company['country_code'] === 'IT' ? 'selected' : '' ?>>Italy (IT)</option>
                        <option value="FR" <?= $company['country_code'] === 'FR' ? 'selected' : '' ?>>France (FR)</option>
                        <option value="NL" <?= $company['country_code'] === 'NL' ? 'selected' : '' ?>>Netherlands (NL)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="edit-city"><?= __('city') ?></label>
                    <input type="text" id="edit-city" name="city" class="form-control" value="<?= e($company['city'] ?? '') ?>">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="edit-web">Corporate Website</label>
                <input type="url" id="edit-web" name="website" class="form-control" value="<?= e($company['website'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label class="form-label" for="edit-address">Physical Registered Address</label>
                <textarea id="edit-address" name="address" class="form-control" rows="2"><?= e($company['address'] ?? '') ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary">Save Company Settings</button>
        </form>
    </div>
</div>
