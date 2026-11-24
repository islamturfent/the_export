<div class="dashboard-header">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 800;">🏢 <?= __('claim_company') ?></h1>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">Submit a verification claim to manage an existing registered company</p>
            </div>
            <a href="<?= url('/companies/create') ?>" class="btn btn-sm btn-outline-dark">&larr; Back</a>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem; max-width: 700px;">
    <div class="card" style="margin-bottom: 1.5rem; background: var(--bg-surface-muted);">
        <h3 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 0.5rem;">Target Organization:</h3>
        <div style="font-size: 1.25rem; font-weight: 800; color: var(--brand-primary); margin-bottom: 0.35rem;"><?= e($company['name']) ?></div>
        <p style="font-size: 0.85rem; color: var(--text-secondary);">
            Category: <strong><?= ucfirst(e($company['company_type'])) ?></strong> &bull; Location: <strong><?= e($company['city'] ? $company['city'] . ', ' : '') ?><?= e($company['country_code']) ?></strong>
            <?php if (!empty($company['tax_number'])): ?>
                &bull; Tax ID: <strong><?= e($company['tax_number']) ?></strong>
            <?php endif; ?>
        </p>
    </div>

    <div class="card">
        <form action="<?= url('/companies/claim') ?>" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="company_id" value="<?= (int)$company['id'] ?>">

            <div class="form-group">
                <label class="form-label" for="claim-reason">Proof of Authorization & Reason for Claim *</label>
                <textarea id="claim-reason" name="claim_reason" class="form-control" rows="5" required placeholder="Describe your executive role at <?= e($company['name']) ?> (e.g., Founder, Managing Director, Head of Legal/Procurement) and why this duplicate or legacy listing belongs to your management."></textarea>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%;">
                Submit Official Ownership Claim &rarr;
            </button>
        </form>
    </div>
</div>
