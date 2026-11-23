<div class="hero">
    <div class="container">
        <div class="hero-pill">
            <span>🛡️ Verified Sourcing & Global Trade Platform</span>
        </div>
        <h1 class="hero-title"><?= __('hero_title') ?></h1>
        <p class="hero-subtitle"><?= __('hero_subtitle') ?></p>
        
        <div class="hero-cta">
            <a href="<?= url('/register') ?>" class="btn btn-primary btn-lg">
                🚀 <?= __('register') ?>
            </a>
            <a href="<?= url('/login') ?>" class="btn btn-outline btn-lg">
                🔑 <?= __('login') ?>
            </a>
        </div>

        <div class="stats-ribbon">
            <div class="stat-item">
                <h3><?= number_format($counts['companies'] ?? 0) ?></h3>
                <p>Enterprise Companies</p>
            </div>
            <div class="stat-item">
                <h3><?= number_format($counts['verified'] ?? 0) ?></h3>
                <p>Verified Suppliers & Buyers</p>
            </div>
            <div class="stat-item">
                <h3>4 AI Agents</h3>
                <p>Autonomous Trade Automation</p>
            </div>
        </div>
    </div>
</div>

<!-- Verified Companies Showcase (FourSource Style) -->
<section class="section" id="marketplace">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title">Verified Global B2B Network</h2>
            <p class="section-subtitle">Discover vetted manufacturers, reliable suppliers, and corporate procurement buyers ready for direct trade.</p>
        </div>

        <div class="card-grid">
            <?php foreach ($featuredCompanies as $c): ?>
                <div class="card">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem;">
                        <span class="badge <?= $c['company_type'] === 'buyer' ? 'badge-buyer' : ($c['company_type'] === 'manufacturer' ? 'badge-verified' : 'badge-supplier') ?>">
                            <?= strtoupper(e($c['company_type'])) ?>
                        </span>
                        <?php if ($c['verification_status'] === 'verified'): ?>
                            <span class="badge badge-verified">
                                <svg width="12" height="12" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M6.267 3.455a3.066 3.066 0 001.745-.723 3.066 3.066 0 013.976 0 3.066 3.066 0 001.745.723 3.066 3.066 0 012.812 2.812c.051.643.304 1.254.723 1.745a3.066 3.066 0 010 3.976 3.066 3.066 0 00-.723 1.745 3.066 3.066 0 01-2.812 2.812 3.066 3.066 0 00-1.745.723 3.066 3.066 0 01-3.976 0 3.066 3.066 0 00-1.745-.723 3.066 3.066 0 01-2.812-2.812 3.066 3.066 0 00-.723-1.745 3.066 3.066 0 010-3.976 3.066 3.066 0 00.723-1.745 3.066 3.066 0 012.812-2.812zm7.44 5.252a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                                <?= e($c['verification_badge'] ?? 'Verified') ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <h3 class="card-title"><?= e($c['name']) ?></h3>
                    <p class="card-text">
                        📍 <?= e($c['city'] ? $c['city'] . ', ' : '') ?><?= e($c['country_code']) ?>
                    </p>
                    <div style="border-top: 1px solid var(--border-color); padding-top: 1rem; display: flex; justify-content: space-between; align-items: center;">
                        <span style="font-size: 0.8rem; color: var(--text-muted);">Compliance Ready</span>
                        <a href="<?= url('/login') ?>" class="btn btn-sm btn-outline-dark">Connect &rarr;</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- AI Agents Section (Phase 10 Foundation Preview) -->
<section class="section" id="ai-agents" style="background-color: var(--bg-surface-muted);">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title">Integrated AI Trade Agents</h2>
            <p class="section-subtitle">Autonomous intelligent agents engineered to accelerate international business discovery, negotiation, and contract execution.</p>
        </div>

        <div class="agent-grid">
            <div class="agent-card">
                <div class="agent-icon">🎯</div>
                <div class="agent-role">Research Agent</div>
                <h3 class="agent-title">TradeHunter AI</h3>
                <p class="card-text">Discovers qualified international buyers and target markets with evidentiary data matching and export potential scoring.</p>
            </div>
            <div class="agent-card">
                <div class="agent-icon">🌐</div>
                <div class="agent-role">Matching Agent</div>
                <h3 class="agent-title">GlobalBridge AI</h3>
                <p class="card-text">Analyzes technical production capacities and matches buyer RFQs to verified manufacturers with zero friction.</p>
            </div>
            <div class="agent-card">
                <div class="agent-icon">📊</div>
                <div class="agent-role">Sales & CRM Agent</div>
                <h3 class="agent-title">DealPulse AI</h3>
                <p class="card-text">Monitors pipeline momentum, categorizes commercial intent, and flags delayed follow-ups across global timezones.</p>
            </div>
            <div class="agent-card">
                <div class="agent-icon">⚡</div>
                <div class="agent-role">Execution Agent</div>
                <h3 class="agent-title">SalesFlow AI</h3>
                <p class="card-text">Drafts localized commercial proposals, coordinates meetings, and automates quotation revisions under company supervision.</p>
            </div>
        </div>
    </div>
</section>

<!-- Architecture & Phase 0 Banner -->
<section class="section">
    <div class="container">
        <div class="card" style="border-left: 4px solid var(--brand-primary); background: var(--bg-surface);">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                <div>
                    <h3 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 0.25rem;"><?= __('phase0_title') ?></h3>
                    <p style="color: var(--text-secondary); font-size: 0.95rem;"><?= __('phase0_desc') ?></p>
                </div>
                <div style="display: flex; gap: 0.5rem;">
                    <a href="<?= url('/api/v1/health') ?>" target="_blank" class="btn btn-sm btn-outline-dark">API Health Status &rarr;</a>
                    <a href="<?= url('/login') ?>" class="btn btn-sm btn-primary">Enter Workspace &rarr;</a>
                </div>
            </div>
        </div>
    </div>
</section>
