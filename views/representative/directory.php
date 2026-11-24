<div class="hero" style="padding: 3rem 0; background: linear-gradient(180deg, var(--brand-dark) 0%, #1e293b 100%);">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <div class="hero-pill" style="margin-bottom: 0.75rem;">
                    <span>🤝 Global Commercial Network</span>
                </div>
                <h1 style="font-size: 2.25rem; font-weight: 800; color: #fff; margin-bottom: 0.5rem;">Distributor & Regional Representative Finder</h1>
                <p style="color: #cbd5e1; max-width: 720px; font-size: 1rem;">
                    Connect with vetted commercial agents, exclusive distributors, and country sales partners to accelerate international market penetration for your manufacturing business.
                </p>
            </div>
            <div>
                <a href="<?= url('/network/agreements') ?>" class="btn btn-outline" style="background: rgba(255,255,255,0.1); color: #fff; border-color: rgba(255,255,255,0.25);">
                    📜 My Representation Agreements
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem;">
    <!-- Search & Filters -->
    <div class="card" style="padding: 1.25rem; margin-bottom: 2rem;">
        <form action="<?= url('/network/partners') ?>" method="GET" style="display: grid; grid-template-columns: 2fr 1fr 1fr auto; gap: 1rem; align-items: flex-end;">
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label">Search Partners</label>
                <input type="text" name="q" class="form-control" placeholder="Search by name, market, city..." value="<?= e($filters['q']) ?>">
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label">Target Country</label>
                <input type="text" name="country" class="form-control" placeholder="e.g. DE, US, UK, FR" value="<?= e($filters['country']) ?>" maxlength="3">
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label">Partner Type</label>
                <select name="type" class="form-select">
                    <option value="">All Partner Types</option>
                    <option value="agent_representative" <?= $filters['type'] === 'agent_representative' ? 'selected' : '' ?>>Commercial Agent (Mümessil)</option>
                    <option value="distributor" <?= $filters['type'] === 'distributor' ? 'selected' : '' ?>>Exclusive / Wholesale Distributor</option>
                    <option value="trading_company" <?= $filters['type'] === 'trading_company' ? 'selected' : '' ?>>Trading Company</option>
                </select>
            </div>

            <div>
                <button type="submit" class="btn btn-primary">Find Partners</button>
            </div>
        </form>
    </div>

    <!-- Partner Grid -->
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(360px, 1fr)); gap: 1.5rem;">
        <?php if (empty($partners)): ?>
            <div class="card" style="grid-column: 1 / -1; text-align: center; padding: 3rem 1.5rem; color: var(--text-muted);">
                <h4>No commercial partners match your search criteria</h4>
                <p>Try resetting filters or expanding to all countries and partner types.</p>
                <a href="<?= url('/network/partners') ?>" class="btn btn-outline" style="margin-top: 1rem;">Reset Search</a>
            </div>
        <?php else: ?>
            <?php foreach ($partners as $p): ?>
                <div class="card" style="display: flex; flex-direction: column; justify-content: space-between; border-top: 3px solid #0284c7;">
                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.75rem;">
                            <span class="badge" style="background: #e0f2fe; color: #0369a1; font-weight: 700; text-transform: uppercase; font-size: 0.75rem;">
                                <?= str_replace('_', ' ', e($p['company_type'])) ?>
                            </span>
                            <span class="badge" style="background: #f1f5f9; color: #475569; font-weight: 700;">
                                📍 <?= e($p['country_code']) ?>
                            </span>
                        </div>

                        <h3 style="font-size: 1.15rem; font-weight: 800; margin-bottom: 0.35rem; color: var(--text-heading);">
                            <?= e($p['name']) ?>
                        </h3>

                        <div style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 0.75rem;">
                            <?= e($p['city'] ?? '') ?>, <?= e($p['address'] ?? '') ?>
                        </div>

                        <?php if ($p['verification_status'] === 'verified'): ?>
                            <div style="margin-bottom: 0.75rem;">
                                <span class="badge badge-verified" style="font-size: 0.75rem;">
                                    ✓ <?= e($p['verification_badge'] ?? 'Verified Partner') ?>
                                </span>
                            </div>
                        <?php endif; ?>

                        <div style="background: var(--bg-surface); border: 1px solid var(--border-color); border-radius: 6px; padding: 0.75rem; margin-bottom: 1rem; font-size: 0.82rem;">
                            <div style="display: flex; justify-content: space-between; margin-bottom: 4px;">
                                <span style="color: var(--text-muted);">Active Representations:</span>
                                <strong><?= (int)$p['active_representations_count'] ?> Factories</strong>
                            </div>
                            <?php if (!empty($p['website'])): ?>
                                <div style="display: flex; justify-content: space-between;">
                                    <span style="color: var(--text-muted);">Website:</span>
                                    <a href="<?= e($p['website']) ?>" target="_blank" style="color: #0284c7; text-decoration: underline;">
                                        <?= e(parse_url($p['website'], PHP_URL_HOST) ?? $p['website']) ?>
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div style="display: flex; gap: 0.5rem; align-items: center; border-top: 1px solid var(--border-color); padding-top: 1rem; margin-top: 0.5rem;">
                        <a href="<?= url('/showroom/' . $p['slug']) ?>" class="btn btn-sm btn-outline" style="flex: 1;">
                            Showroom
                        </a>
                        <a href="<?= url('/network/agreements/create?rep_id=' . $p['id']) ?>" class="btn btn-sm btn-primary" style="flex: 2;">
                            🤝 Propose Agency Contract
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
