<div class="container" style="padding: 2.5rem 1.5rem; max-width: 800px;">
    <div style="margin-bottom: 1.5rem;">
        <a href="<?= url('/crm/customers') ?>" style="display: inline-flex; align-items: center; gap: 0.5rem; color: var(--text-muted); text-decoration: none; font-size: 0.9rem;">
            &larr; Back to Customer Directory
        </a>
    </div>

    <div class="card">
        <h2 style="font-size: 1.5rem; font-weight: 800; margin-bottom: 0.5rem;">+ Add New Private Customer</h2>
        <p style="color: var(--text-muted); margin-bottom: 1.5rem; font-size: 0.9rem;">
            Register a private foreign buyer, agent, or client into your company's CRM database.
        </p>

        <form action="<?= url('/crm/customers/store') ?>" method="POST">
            <?= csrf_field() ?>

            <div class="form-group">
                <label class="form-label">Customer / Company Name *</label>
                <input type="text" name="customer_name" class="form-control" placeholder="e.g. Nordic Sourcing GmbH or EuroTex Distribution" required>
            </div>

            <div class="form-group">
                <label class="form-label">Link to Registered Platform Company (Optional)</label>
                <select name="target_company_id" class="form-select">
                    <option value="">None (Independent Private Contact)</option>
                    <?php foreach ($directoryCompanies as $dc): ?>
                        <option value="<?= (int)$dc['id'] ?>">
                            🏢 <?= e($dc['name']) ?> (<?= e($dc['country_code']) ?> &bull; <?= e($dc['city'] ?? '') ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <small style="color: var(--text-muted);">If this client is registered on THE EXPORT, linking them allows one-click direct messaging and showroom access.</small>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label">Contact Person</label>
                    <input type="text" name="contact_person" class="form-control" placeholder="e.g. Hans Gruber">
                </div>

                <div class="form-group">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control" placeholder="procurement@client.com">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label">Phone Number</label>
                    <input type="text" name="phone" class="form-control" placeholder="+49 89 5550199">
                </div>

                <div class="form-group">
                    <label class="form-label">Country Code</label>
                    <input type="text" name="country_code" class="form-control" maxlength="3" value="DE" placeholder="DE, US, IT, UK...">
                </div>

                <div class="form-group">
                    <label class="form-label">City</label>
                    <input type="text" name="city" class="form-control" placeholder="Munich">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label">Customer Status</label>
                    <select name="status" class="form-select">
                        <option value="lead">Lead (Cold / Untapped)</option>
                        <option value="prospect" selected>Prospect (Active Discussion)</option>
                        <option value="active_client">Active Client (Signed Contract)</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Assigned Representative</label>
                    <select name="assigned_user_id" class="form-select">
                        <option value="">Unassigned</option>
                        <?php foreach ($teamMembers as $tm): ?>
                            <option value="<?= (int)$tm['id'] ?>">
                                <?= e($tm['first_name'] . ' ' . $tm['last_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 1rem; margin-top: 1.5rem;">
                <a href="<?= url('/crm/customers') ?>" class="btn btn-outline">Cancel</a>
                <button type="submit" class="btn btn-primary btn-lg">Save Customer to Pool</button>
            </div>
        </form>
    </div>
</div>
