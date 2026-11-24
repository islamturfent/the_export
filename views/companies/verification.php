<div class="dashboard-header">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 800;">🛡️ <?= __('verify_company') ?></h1>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">Submit corporate credentials to acquire the verified international trade badge</p>
            </div>
            <a href="<?= url('/dashboard') ?>" class="btn btn-sm btn-outline-dark">&larr; Dashboard</a>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem; max-width: 800px;">
    <!-- Current Status Card -->
    <div class="card" style="margin-bottom: 2rem;">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <span style="font-size: 0.8rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Current Verification Status</span>
                <div style="display: flex; align-items: center; gap: 0.5rem; margin-top: 0.25rem;">
                    <?php if ($company['verification_status'] === 'verified'): ?>
                        <span class="badge badge-verified" style="font-size: 0.95rem; padding: 0.35rem 0.85rem;">
                            ✓ Verified Enterprise Badge Active
                        </span>
                    <?php elseif ($company['verification_status'] === 'pending'): ?>
                        <span class="badge badge-supplier" style="font-size: 0.95rem; padding: 0.35rem 0.85rem; background: #fffbeb; color: #b45309; border-color: #fde68a;">
                            ⏳ Application Under Review
                        </span>
                    <?php else: ?>
                        <span class="badge" style="font-size: 0.95rem; padding: 0.35rem 0.85rem; background: var(--bg-surface-muted); color: var(--text-secondary); border-color: var(--border-color);">
                            ○ Unverified Account
                        </span>
                    <?php endif; ?>
                </div>
            </div>

            <div style="text-align: right; font-size: 0.85rem; color: var(--text-secondary);">
                Organization: <strong><?= e($company['name']) ?></strong>
            </div>
        </div>
    </div>

    <?php if ($company['verification_status'] === 'verified'): ?>
        <div class="card" style="border: 2px solid #10b981; background: #ecfdf5;">
            <h3 style="color: #065f46; font-size: 1.15rem; font-weight: 700; margin-bottom: 0.5rem;">🎉 Verified Enterprise Status</h3>
            <p style="color: #047857; font-size: 0.9rem;">
                Your organization is fully verified. Verified badges are displayed on your company storefront, RFQ responses, and catalog listings.
            </p>
        </div>
    <?php elseif ($company['verification_status'] === 'pending'): ?>
        <div class="card" style="border: 1px solid #fde68a; background: #fffbeb;">
            <h3 style="color: #92400e; font-size: 1.15rem; font-weight: 700; margin-bottom: 0.5rem;">Review in Progress</h3>
            <p style="color: #78350f; font-size: 0.9rem; margin-bottom: 0.5rem;">
                Application details submitted by <strong><?= e($application['first_name'] ?? 'Team') ?></strong> on <?= date('M d, Y', strtotime($application['created_at'])) ?>:
            </p>
            <ul style="font-size: 0.85rem; color: #78350f; margin-left: 1.5rem;">
                <li>Trade Registry No: <strong><?= e($application['trade_registry_no'] ?? '') ?></strong></li>
                <li>Tax Office: <strong><?= e($application['tax_office'] ?? 'N/A') ?></strong></li>
            </ul>
        </div>
    <?php else: ?>
        <div class="card">
            <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 1.25rem;">Verification Submission Form</h3>
            
            <form action="<?= url('/companies/verification') ?>" method="POST">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label class="form-label" for="verif-reg">Official Trade Registry / Chamber Registration Number *</label>
                    <input type="text" id="verif-reg" name="trade_registry_no" class="form-control" required placeholder="e.g. 123456-5 (Istanbul Chamber of Commerce / HRB Munich)">
                </div>

                <div class="form-group">
                    <label class="form-label" for="verif-tax-office">Tax Administration Office / Authority</label>
                    <input type="text" id="verif-tax-office" name="tax_office" class="form-control" placeholder="e.g. Besiktas Tax Office">
                </div>

                <div class="form-group">
                    <label class="form-label" for="verif-notes">Supplementary Verification Notes</label>
                    <textarea id="verif-notes" name="notes" class="form-control" rows="3" placeholder="Provide any details about international certificates (ISO, CE, OEKO-TEX) or corporate registry links."></textarea>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    Submit Verification Application &rarr;
                </button>
            </form>
        </div>
    <?php endif; ?>
</div>
