<div class="dashboard-header">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 800;"><?= __('create_company') ?></h1>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">Register a new business organization and initiate its multi-tenant profile</p>
            </div>
            <a href="<?= url('/dashboard') ?>" class="btn btn-sm btn-outline-dark">&larr; Dashboard</a>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem; max-width: 800px;">
    <?php if (!empty($duplicates)): ?>
        <div class="card" style="border: 2px solid var(--warning); margin-bottom: 2rem; background: #fffbeb;">
            <h3 style="color: #92400e; font-size: 1.15rem; font-weight: 700; margin-bottom: 0.5rem;">⚠️ <?= __('duplicate_warning') ?></h3>
            <p style="color: #78350f; font-size: 0.9rem; margin-bottom: 1rem;">
                One or more existing companies match the details you entered. If your organization already exists on The Export, you can claim it instead of creating a duplicate.
            </p>

            <div style="display: flex; flex-direction: column; gap: 0.5rem; margin-bottom: 1.25rem;">
                <?php foreach ($duplicates as $dup): ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; background: #ffffff; padding: 0.75rem 1rem; border-radius: 6px; border: 1px solid #fde68a;">
                        <div>
                            <strong><?= e($dup['name']) ?></strong> (<?= ucfirst(e($dup['company_type'])) ?> &bull; <?= e($dup['city'] ?? '') ?>, <?= e($dup['country_code']) ?>)
                            <?php if (!empty($dup['tax_number'])): ?>
                                <span style="font-size: 0.8rem; color: #6b7280;">• Tax ID: <?= e($dup['tax_number']) ?></span>
                            <?php endif; ?>
                        </div>
                        <a href="<?= url('/companies/claim/' . e($dup['slug'])) ?>" class="btn btn-sm btn-primary">Claim This Company</a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="card">
        <form action="<?= url('/companies/store') ?>" method="POST">
            <?= csrf_field() ?>

            <?php if (!empty($duplicates)): ?>
                <input type="hidden" name="ignore_duplicate_warning" value="1">
            <?php endif; ?>

            <div class="form-group">
                <label class="form-label" for="comp-name"><?= __('company_name') ?> *</label>
                <input type="text" id="comp-name" name="name" class="form-control" value="<?= e($formData['name'] ?? '') ?>" required placeholder="e.g. Anadolu Textile Manufacturing A.S.">
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label" for="comp-type">Primary Business Category *</label>
                    <select id="comp-type" name="company_type" class="form-select" required>
                        <option value=""><?= __('select_company_type') ?></option>
                        <option value="manufacturer" <?= ($formData['company_type'] ?? '') === 'manufacturer' ? 'selected' : '' ?>><?= __('manufacturer') ?></option>
                        <option value="supplier" <?= ($formData['company_type'] ?? '') === 'supplier' ? 'selected' : '' ?>><?= __('supplier') ?></option>
                        <option value="buyer" <?= ($formData['company_type'] ?? '') === 'buyer' ? 'selected' : '' ?>><?= __('buyer') ?></option>
                        <option value="distributor" <?= ($formData['company_type'] ?? '') === 'distributor' ? 'selected' : '' ?>><?= __('distributor') ?></option>
                        <option value="trading_company" <?= ($formData['company_type'] ?? '') === 'trading_company' ? 'selected' : '' ?>><?= __('trading_company') ?></option>
                        <option value="agent_representative" <?= ($formData['company_type'] ?? '') === 'agent_representative' ? 'selected' : '' ?>><?= __('agent_representative') ?></option>
                        <option value="logistics_company" <?= ($formData['company_type'] ?? '') === 'logistics_company' ? 'selected' : '' ?>><?= __('logistics_company') ?></option>
                        <option value="service_provider" <?= ($formData['company_type'] ?? '') === 'service_provider' ? 'selected' : '' ?>><?= __('service_provider') ?></option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="comp-tax">Tax ID / VAT Registration</label>
                    <input type="text" id="comp-tax" name="tax_number" class="form-control" value="<?= e($formData['tax_number'] ?? '') ?>" placeholder="e.g. TR-1234567890">
                </div>
            </div>

            <!-- Secondary Operational Types (Multi-type operation requirement) -->
            <div class="form-group" style="border: 1px solid var(--border-color); padding: 1rem; border-radius: var(--radius-md); background: var(--bg-surface-muted);">
                <label class="form-label" style="margin-bottom: 0.5rem;">
                    <?= __('secondary_business_types') ?> <span style="font-weight: 400; color: var(--text-muted);">(Select all that apply)</span>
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
                            <input type="checkbox" name="secondary_types[]" value="<?= $key ?>">
                            <span><?= $label ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label" for="comp-country"><?= __('country') ?> *</label>
                    <select id="comp-country" name="country_code" class="form-select">
                        <option value="TR">Turkiye (TR)</option>
                        <option value="DE">Germany (DE)</option>
                        <option value="GB">United Kingdom (GB)</option>
                        <option value="US">United States (US)</option>
                        <option value="IT">Italy (IT)</option>
                        <option value="FR">France (FR)</option>
                        <option value="NL">Netherlands (NL)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="comp-city"><?= __('city') ?></label>
                    <input type="text" id="comp-city" name="city" class="form-control" value="<?= e($formData['city'] ?? '') ?>" placeholder="e.g. Istanbul">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="comp-web">Corporate Website</label>
                <input type="url" id="comp-web" name="website" class="form-control" value="<?= e($formData['website'] ?? '') ?>" placeholder="https://example.com">
            </div>

            <div class="form-group">
                <label class="form-label" for="comp-address">Office / Factory Address</label>
                <textarea id="comp-address" name="address" class="form-control" rows="2" placeholder="Full legal physical address"><?= e($formData['address'] ?? '') ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 0.5rem;">
                <?= !empty($duplicates) ? 'Confirm & Create New Entity' : 'Create Company Workspace' ?> &rarr;
            </button>
        </form>
    </div>
</div>
