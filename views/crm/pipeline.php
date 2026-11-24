<div class="hero" style="padding: 2.5rem 0; background: linear-gradient(180deg, var(--brand-dark) 0%, #1e293b 100%);">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <div class="hero-pill" style="margin-bottom: 0.75rem;">
                    <span>📊 Private Commercial Pipeline</span>
                </div>
                <h1 style="font-size: 2.25rem; font-weight: 800; color: #fff; margin-bottom: 0.5rem;">B2B Sales Pipeline & Opportunities</h1>
                <p style="color: #cbd5e1; max-width: 680px; font-size: 1rem;">
                    Track and negotiate wholesale export contracts across 8 pipeline stages for <strong><?= e($activeCompany['name']) ?></strong>. Data is strictly isolated to your company.
                </p>
            </div>
            <div style="display: flex; gap: 0.75rem; align-items: center;">
                <button type="button" class="btn btn-primary" onclick="document.getElementById('new-deal-card').scrollIntoView({behavior: 'smooth'})">
                    + New Deal Opportunity
                </button>
                <a href="<?= url('/crm/customers') ?>" class="btn btn-outline" style="background: rgba(255,255,255,0.1); color: #fff; border-color: rgba(255,255,255,0.2);">
                    👥 Customer Directory
                </a>
                <a href="<?= url('/crm/tasks') ?>" class="btn btn-outline" style="background: rgba(255,255,255,0.1); color: #fff; border-color: rgba(255,255,255,0.2);">
                    ⏰ Follow-up Tasks
                </a>
            </div>
        </div>

        <!-- Pipeline KPI Summary -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-top: 2rem;">
            <div style="background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 8px; padding: 1rem 1.25rem;">
                <div style="font-size: 0.85rem; color: #94a3b8; font-weight: 500;">Active Pipeline Valuation</div>
                <div style="font-size: 1.75rem; font-weight: 800; color: #38bdf8; margin-top: 0.25rem;">
                    $<?= number_format($totalPipelineValue, 2) ?>
                </div>
            </div>
            <div style="background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 8px; padding: 1rem 1.25rem;">
                <div style="font-size: 0.85rem; color: #94a3b8; font-weight: 500;">Total Deals in Motion</div>
                <div style="font-size: 1.75rem; font-weight: 800; color: #facc15; margin-top: 0.25rem;">
                    <?= (int)$totalDeals ?> Deals
                </div>
            </div>
            <div style="background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 8px; padding: 1rem 1.25rem;">
                <div style="font-size: 0.85rem; color: #94a3b8; font-weight: 500;">Won Contracts</div>
                <div style="font-size: 1.75rem; font-weight: 800; color: #4ade80; margin-top: 0.25rem;">
                    $<?= number_format($pipeline['won']['total_value'] ?? 0, 2) ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem; max-width: 100%; overflow-x: auto;">
    <!-- Kanban 8-Stage Board -->
    <div style="display: flex; gap: 1rem; min-width: 1700px; padding-bottom: 1.5rem;">
        <?php foreach ($stages as $stageKey => $stageLabel): ?>
            <?php 
                $col = $pipeline[$stageKey] ?? ['deals' => [], 'total_value' => 0, 'count' => 0];
                $isWon = ($stageKey === 'won');
                $isLost = ($stageKey === 'lost');
            ?>
            <div style="flex: 1; min-width: 200px; background: var(--bg-surface); border: 1px solid var(--border-color); border-radius: 8px; display: flex; flex-direction: column; max-height: 700px;">
                <!-- Column Header -->
                <div style="padding: 0.85rem 1rem; border-bottom: 2px solid <?= $isWon ? '#22c55e' : ($isLost ? '#ef4444' : '#0284c7') ?>; background: var(--bg-base); border-top-left-radius: 8px; border-top-right-radius: 8px;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <strong style="font-size: 0.9rem; color: var(--text-heading);"><?= e($stageLabel) ?></strong>
                        <span class="badge" style="background: var(--border-color); color: var(--text-muted); font-size: 0.75rem;"><?= $col['count'] ?></span>
                    </div>
                    <div style="font-size: 0.8rem; color: var(--text-muted); margin-top: 4px; font-weight: 600;">
                        $<?= number_format($col['total_value'], 0) ?>
                    </div>
                </div>

                <!-- Deal Cards Container -->
                <div style="flex: 1; overflow-y: auto; padding: 0.75rem; display: flex; flex-direction: column; gap: 0.75rem;">
                    <?php if (empty($col['deals'])): ?>
                        <div style="padding: 1.5rem 0.5rem; text-align: center; color: var(--text-muted); font-size: 0.8rem;">
                            No deals in this stage
                        </div>
                    <?php else: ?>
                        <?php foreach ($col['deals'] as $deal): ?>
                            <div class="card" style="padding: 0.85rem; margin-bottom: 0; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border-left: 3px solid <?= $isWon ? '#22c55e' : ($isLost ? '#ef4444' : '#0284c7') ?>;">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.35rem;">
                                    <strong style="font-size: 0.9rem; color: var(--text-heading); line-height: 1.3;">
                                        <?= e($deal['title']) ?>
                                    </strong>
                                </div>

                                <div style="font-size: 0.82rem; color: #0284c7; font-weight: 600; margin-bottom: 0.35rem;">
                                    <a href="<?= url('/crm/customers/' . $deal['customer_id']) ?>" style="color: inherit; text-decoration: none;">
                                        🏢 <?= e($deal['customer_name']) ?> (<?= e($deal['customer_country']) ?>)
                                    </a>
                                </div>

                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                                    <span style="font-size: 1rem; font-weight: 800; color: #10b981;">
                                        <?= e($deal['currency']) ?> <?= number_format((float)$deal['value'], 0) ?>
                                    </span>
                                    <span class="badge" style="background: #e0f2fe; color: #0369a1; font-size: 0.75rem;">
                                        <?= (int)$deal['win_probability'] ?>% prob.
                                    </span>
                                </div>

                                <?php if (!empty($deal['expected_close_date'])): ?>
                                    <div style="font-size: 0.75rem; color: var(--text-muted); margin-bottom: 0.5rem;">
                                        📅 Close: <?= e($deal['expected_close_date']) ?>
                                    </div>
                                <?php endif; ?>

                                <!-- Quick Stage Switcher -->
                                <form action="<?= url('/crm/deals/' . $deal['id'] . '/stage') ?>" method="POST" style="margin-top: 0.5rem; padding-top: 0.5rem; border-top: 1px dashed var(--border-color);">
                                    <?= csrf_field() ?>
                                    <div style="display: flex; gap: 4px; align-items: center;">
                                        <select name="stage" class="form-select" style="padding: 2px 6px; font-size: 0.75rem; height: auto;" onchange="this.form.submit()">
                                            <?php foreach ($stages as $sk => $sl): ?>
                                                <option value="<?= e($sk) ?>" <?= $deal['stage'] === $sk ? 'selected' : '' ?>>
                                                    Move to: <?= e($sl) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Quick Add Deal Section -->
    <div id="new-deal-card" class="card" style="margin-top: 2.5rem; max-width: 800px;">
        <h3 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 1.25rem;">+ Create New Pipeline Deal Opportunity</h3>

        <form action="<?= url('/crm/deals/store') ?>" method="POST">
            <?= csrf_field() ?>

            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Deal / Contract Title *</label>
                    <input type="text" name="title" class="form-control" placeholder="e.g. 100,000 Pcs GOTS Certified Cotton Yarn Export Contract" required>
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Customer / Client *</label>
                    <select name="customer_id" class="form-select" required>
                        <option value="">Select customer...</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?= (int)$c['id'] ?>">
                                <?= e($c['customer_name']) ?> (<?= e($c['country_code']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 100px 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Opportunity Value *</label>
                    <input type="number" step="0.01" name="value" class="form-control" placeholder="50000.00" required>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Currency</label>
                    <select name="currency" class="form-select">
                        <option value="USD">USD</option>
                        <option value="EUR">EUR</option>
                        <option value="GBP">GBP</option>
                        <option value="TRY">TRY</option>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Initial Stage</label>
                    <select name="stage" class="form-select">
                        <?php foreach ($stages as $sk => $sl): ?>
                            <option value="<?= e($sk) ?>"><?= e($sl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Win Probability (%)</label>
                    <input type="number" min="0" max="100" name="win_probability" class="form-control" value="25">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.5rem;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Expected Close Date</label>
                    <input type="date" name="expected_close_date" class="form-control">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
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

            <button type="submit" class="btn btn-primary btn-lg">Add Deal to Pipeline</button>
        </form>
    </div>
</div>
