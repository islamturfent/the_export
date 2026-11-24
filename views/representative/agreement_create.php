<div class="container" style="padding: 2.5rem 1.5rem; max-width: 840px;">
    <div style="margin-bottom: 1.5rem;">
        <a href="<?= url('/network/agreements') ?>" style="display: inline-flex; align-items: center; gap: 0.5rem; color: var(--text-muted); text-decoration: none; font-size: 0.9rem;">
            &larr; Back to Representation Agreements
        </a>
    </div>

    <div class="card">
        <h2 style="font-size: 1.5rem; font-weight: 800; margin-bottom: 0.5rem;">🤝 Establish Commercial Agency / Representation Agreement</h2>
        <p style="color: var(--text-muted); margin-bottom: 1.5rem; font-size: 0.9rem;">
            Formally contract international sales representatives, exclusive country distributors, or commission agents with clear territory rights and commission rates.
        </p>

        <form action="<?= url('/network/agreements/store') ?>" method="POST">
            <?= csrf_field() ?>

            <!-- Manufacturer / Producer Selection -->
            <div class="form-group">
                <label class="form-label">Producer / Manufacturer Company *</label>
                <?php if ($activeCompany['company_type'] === 'manufacturer' || $activeCompany['company_type'] === 'supplier'): ?>
                    <input type="hidden" name="producer_company_id" value="<?= (int)$activeCompany['id'] ?>">
                    <input type="text" class="form-control" value="🏭 <?= e($activeCompany['name']) ?> (Your Company)" disabled style="background: var(--bg-surface-muted);">
                <?php else: ?>
                    <select name="producer_company_id" class="form-select" required>
                        <option value="">Select Producer / Manufacturer...</option>
                        <?php foreach ($candidateProducers as $p): ?>
                            <option value="<?= (int)$p['id'] ?>" <?= $targetProducerId === (int)$p['id'] ? 'selected' : '' ?>>
                                🏭 <?= e($p['name']) ?> (<?= e($p['country_code']) ?> &bull; <?= e($p['city']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
            </div>

            <!-- Representative / Distributor Selection -->
            <div class="form-group">
                <label class="form-label">Representative / Commercial Agent / Distributor *</label>
                <?php if ($activeCompany['company_type'] === 'agent_representative' || $activeCompany['company_type'] === 'distributor'): ?>
                    <input type="hidden" name="representative_company_id" value="<?= (int)$activeCompany['id'] ?>">
                    <input type="text" class="form-control" value="🤝 <?= e($activeCompany['name']) ?> (Your Agency)" disabled style="background: var(--bg-surface-muted);">
                <?php else: ?>
                    <select name="representative_company_id" class="form-select" required>
                        <option value="">Select Representative / Distributor...</option>
                        <?php foreach ($candidateReps as $r): ?>
                            <option value="<?= (int)$r['id'] ?>" <?= $targetRepId === (int)$r['id'] ? 'selected' : '' ?>>
                                🤝 <?= e($r['name']) ?> (<?= e($r['country_code']) ?> &bull; <?= e($r['city']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
            </div>

            <!-- Agreement Type & Exclusivity -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label">Agreement Type / Exclusivity *</label>
                    <select name="agreement_type" class="form-select">
                        <option value="exclusive">Exclusive Agency (Münhasır Temsilcilik)</option>
                        <option value="non_exclusive" selected>Non-Exclusive Agency (Genel Temsilcilik)</option>
                    </select>
                    <small style="color: var(--text-muted);">Exclusive protects the agent from direct factory sales in the authorized territory.</small>
                </div>

                <div class="form-group">
                    <label class="form-label">Commission Rate (%) *</label>
                    <input type="number" step="0.1" min="0.5" max="50" name="commission_rate" class="form-control" value="5.0" required>
                    <small style="color: var(--text-muted);">Standard international agency commission percentage per fulfilled order.</small>
                </div>
            </div>

            <!-- Territory & Sectors -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label">Authorized Territory Countries *</label>
                    <input type="text" name="authorized_countries" class="form-control" placeholder="DE, AT, CH" value="DE, AT, CH" required>
                    <small style="color: var(--text-muted);">Comma-separated ISO country codes where agent has representation rights.</small>
                </div>

                <div class="form-group">
                    <label class="form-label">Authorized Sectors / Product Scope</label>
                    <input type="text" name="authorized_sectors" class="form-control" placeholder="e.g. Textile, Organic Cotton Yarns, Fabrics" value="All Product Lines">
                </div>
            </div>

            <!-- Start and End Dates -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label">Agreement Start Date *</label>
                    <input type="date" name="start_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Agreement Expiration Date *</label>
                    <input type="date" name="end_date" class="form-control" value="<?= date('Y-m-d', strtotime('+1 year')) ?>" required>
                </div>
            </div>

            <!-- Optional Document & Terms -->
            <div class="form-group">
                <label class="form-label">Contract Document URL (PDF Draft / Sign-off)</label>
                <input type="text" name="contract_document_url" class="form-control" placeholder="https://example.com/legal/agency_agreement_2026.pdf">
            </div>

            <div class="form-group">
                <label class="form-label">Special Terms & Protective Conditions</label>
                <textarea name="terms_conditions" class="form-control" rows="3" placeholder="Specify minimum annual sales quotas, confidentiality terms, sample handling, or regional trade fair representation..."></textarea>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 1rem; margin-top: 2rem;">
                <a href="<?= url('/network/agreements') ?>" class="btn btn-outline">Cancel</a>
                <button type="submit" class="btn btn-primary btn-lg">Execute Agency Agreement</button>
            </div>
        </form>
    </div>
</div>
