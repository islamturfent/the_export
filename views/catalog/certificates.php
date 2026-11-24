<div class="dashboard-header">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 800;">📜 Certifications & Compliance Standards</h1>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">Present third-party audits, ISO management standards, and environmental certificates to international procurement teams</p>
            </div>
            <a href="<?= url('/catalog') ?>" class="btn btn-sm btn-outline-dark">&larr; Back to Catalog</a>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem;">
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem;">
        
        <!-- Left: Certificates List -->
        <div>
            <div class="card">
                <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 1.25rem;">Active Certifications (<?= count($certificates) ?>)</h3>
                
                <?php if (empty($certificates)): ?>
                    <p style="color: var(--text-muted); font-size: 0.85rem;">No certificates on file. Add your compliance documents to increase buyer conversion.</p>
                <?php else: ?>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <?php foreach ($certificates as $cert): ?>
                            <div style="border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 1rem; background: var(--bg-surface-muted);">
                                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem;">
                                    <span style="font-size: 1.25rem;">🏅</span>
                                    <strong style="font-size: 0.95rem;"><?= e($cert['certificate_name']) ?></strong>
                                </div>
                                <div style="font-size: 0.8rem; color: var(--text-secondary); margin-bottom: 0.25rem;">
                                    Issuer: <strong><?= e($cert['issuer'] ?? 'Accredited Body') ?></strong>
                                </div>
                                <div style="font-size: 0.8rem; color: var(--text-muted); margin-bottom: 0.35rem;">
                                    Cert #: <code><?= e($cert['certificate_number'] ?? 'N/A') ?></code>
                                </div>
                                <?php if (!empty($cert['expiry_date'])): ?>
                                    <div style="font-size: 0.75rem; color: var(--success); font-weight: 600;">
                                        Valid until: <?= date('M d, Y', strtotime($cert['expiry_date'])) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right: Add Certificate Form -->
        <div>
            <div class="card">
                <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 1rem;">+ Add Certificate</h3>
                
                <form action="<?= url('/catalog/certificates/store') ?>" method="POST">
                    <?= csrf_field() ?>

                    <div class="form-group">
                        <label class="form-label" for="cert-name">Certificate Name *</label>
                        <input type="text" id="cert-name" name="certificate_name" class="form-control" required placeholder="e.g. ISO 9001:2015, OEKO-TEX Standard 100, CE">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="cert-issuer">Auditing Body / Issuer</label>
                        <input type="text" id="cert-issuer" name="issuer" class="form-control" placeholder="e.g. TÜV Rheinland, Control Union, SGS">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="cert-num">Certificate Registry / License #</label>
                        <input type="text" id="cert-num" name="certificate_number" class="form-control" placeholder="e.g. CU-889921-2026">
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                        <div class="form-group">
                            <label class="form-label" for="cert-issue">Issue Date</label>
                            <input type="date" id="cert-issue" name="issue_date" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="cert-exp">Expiry Date</label>
                            <input type="date" id="cert-exp" name="expiry_date" class="form-control">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%;">Record Certificate &rarr;</button>
                </form>
            </div>
        </div>
    </div>
</div>
