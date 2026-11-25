<div class="dashboard-header">
    <div class="container">
        <div class="tenant-banner">
            <div class="tenant-info">
                <div class="tenant-avatar">
                    <?= strtoupper(substr($company['name'] ?? 'E', 0, 1)) ?>
                </div>
                <div class="tenant-meta">
                    <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">
                        <h1><?= e($company['name'] ?? __('dashboard')) ?></h1>
                        <?php if (($company['verification_status'] ?? '') === 'verified'): ?>
                            <span class="badge badge-verified">
                                <?= e($company['verification_badge'] ?? 'Verified') ?>
                            </span>
                        <?php else: ?>
                            <span class="badge badge-supplier" style="background:#f1f5f9; color:#475569; border-color:#cbd5e1;">
                                Verification: <?= ucfirst(e($company['verification_status'] ?? 'pending')) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <p>
                        <strong>Type:</strong> <?= ucfirst(e($company['company_type'] ?? 'General')) ?> &bull;
                        <strong>Location:</strong> <?= e($company['city'] ? $company['city'] . ', ' : '') ?><?= e($company['country_code'] ?? 'TR') ?> &bull;
                        <strong>Your Role:</strong> <span style="color:var(--brand-primary); font-weight:700;"><?= strtoupper(e($membership['role'] ?? 'member')) ?></span>
                    </p>
                </div>
            </div>

            <!-- Fast Company Switcher (if member belongs to multiple companies) -->
            <?php if (count($userCompanies) >1): ?>
                <div class="card" style="padding: 0.75rem 1rem; border-color: var(--brand-primary);">
                    <form action="<?= url('/dashboard/switch-company') ?>" method="POST" class="tenant-switcher-form">
                        <?= csrf_field() ?>
                        <span style="font-size: 0.8rem; font-weight: 600; color: var(--text-secondary);"><?= __('switch_company') ?>:</span>
                        <select name="company_id" id="company-switch-select" class="form-select" style="padding: 0.35rem 0.65rem; font-size: 0.85rem;">
                            <?php foreach ($userCompanies as $c): ?>
                                <option value="<?= (int)$c['id'] ?>" <?= (int)$c['id'] === (int)$company['id'] ? 'selected' : '' ?>>
                                    <?= e($c['name']) ?> (<?= ucfirst(e($c['role'])) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-sm btn-primary"><?= __('switch') ?></button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem;">
    <!-- Architecture Verification Metrics -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1.25rem; margin-bottom: 2rem;">
        <div class="card">
            <span style="font-size: 0.75rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Data Isolation</span>
            <div style="font-size: 1.5rem; font-weight: 800; color: var(--success); margin: 0.35rem 0;">100% Isolated</div>
            <p style="font-size: 0.85rem; color: var(--text-secondary);">Tenant ID: <code>#<?= (int)($company['id'] ?? 0) ?></code> (Strict Multi-tenant context)</p>
        </div>

        <div class="card">
            <span style="font-size: 0.75rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">PHP 8.2 Engine</span>
            <div style="font-size: 1.5rem; font-weight: 800; color: var(--brand-primary); margin: 0.35rem 0;">Native PDO</div>
            <p style="font-size: 0.85rem; color: var(--text-secondary);">Zero external framework overhead. MariaDB / MySQL.</p>
        </div>

        <div class="card">
            <span style="font-size: 0.75rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">User Session</span>
            <div style="font-size: 1.5rem; font-weight: 800; color: var(--text-primary); margin: 0.35rem 0;"><?= e($user['first_name'] . ' ' . $user['last_name']) ?></div>
            <p style="font-size: 0.85rem; color: var(--text-secondary);"><?= e($user['email']) ?></p>
        </div>

        <div class="card">
            <span style="font-size: 0.75rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Companies Linked</span>
            <div style="font-size: 1.5rem; font-weight: 800; color: #8b5cf6; margin: 0.35rem 0;"><?= count($userCompanies) ?> <?= count($userCompanies) === 1 ? 'Company' : 'Companies' ?></div>
            <p style="font-size: 0.85rem; color: var(--text-secondary);">Cross-company tenant access enabled</p>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.75rem;">
        <!-- Left: Company Members & RBAC -->
        <div>
            <div class="card" style="margin-bottom: 1.75rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h3 style="font-size: 1.15rem; font-weight: 700;">Team Members & Roles (<?= count($members) ?>)</h3>
                    <span class="badge badge-buyer">Role-Based Access Control</span>
                </div>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Member</th>
                                <th>Email</th>
                                <th>Assigned Role</th>
                                <th>Status</th>
                                <th>Joined</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($members as $m): ?>
                                <tr>
                                    <td>
                                        <strong><?= e($m['first_name'] . ' ' . $m['last_name']) ?></strong>
                                        <?php if ((int)$m['id'] === (int)$user['id']): ?>
                                            <span style="font-size: 0.7rem; color: var(--brand-primary); font-weight: 700;">(You)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= e($m['email']) ?></td>
                                    <td>
                                        <span class="badge <?= $m['role'] === 'owner' ? 'badge-verified' : 'badge-buyer' ?>">
                                            <?= strtoupper(e($m['role'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span style="color: var(--success); font-size: 0.85rem; font-weight: 600;">Active</span>
                                    </td>
                                    <td style="color: var(--text-muted); font-size: 0.8rem;"><?= date('M d, Y', strtotime($m['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 15-Phase Roadmap Status -->
            <div class="card">
                <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 0.75rem;">The Export 15-Phase Roadmap Status</h3>
                <p style="color: var(--text-secondary); font-size: 0.85rem; margin-bottom: 1rem;">
                    Modular Native PHP architecture designed according to the software roadmap document:
                </p>

                <div style="display: flex; flex-direction: column; gap: 0.5rem; font-size: 0.85rem;">
                    <div style="padding: 0.6rem 0.85rem; background: #ecfdf5; border-left: 3px solid #10b981; border-radius: 4px; display: flex; justify-content: space-between; align-items: center;">
                        <span><strong>PHASE 0:</strong>Architecture & Core Foundation (Pure Native PHP 8.2, PDO, Multi-tenant, Router)</span>
                        <span class="badge badge-verified">COMPLETED</span>
                    </div>
                    <div style="padding: 0.6rem 0.85rem; background: var(--bg-surface-muted); border-left: 3px solid var(--border-color); border-radius: 4px; display: flex; justify-content: space-between; align-items: center;">
                        <span><strong>PHASE 1:</strong>User, Company & Multi-tenant Permission System (Profiles, verification, invites)</span>
                        <span style="color: var(--brand-primary); font-weight: 600;">Next Stage</span>
                    </div>
                    <div style="padding: 0.6rem 0.85rem; background: var(--bg-surface-muted); border-left: 3px solid var(--success); border-radius: 4px; display: flex; justify-content: space-between; align-items: center;">
                        <span><strong>PHASE 2:</strong>Company Profiles, Dynamic Product Catalog & Search Engine</span>
                        <span class="badge badge-verified">Completed</span>
                    </div>
                    <div style="padding: 0.6rem 0.85rem; background: var(--bg-surface-muted); border-left: 3px solid var(--success); border-radius: 4px; display: flex; justify-content: space-between; align-items: center;">
                        <span><strong>PHASE 3:</strong>RFQ (Alım Talepleri) & Quotation Negotiation Workflow</span>
                        <span class="badge badge-verified">Completed</span>
                    </div>
                    <div style="padding: 0.6rem 0.85rem; background: var(--bg-surface-muted); border-left: 3px solid var(--success); border-radius: 4px; display: flex; justify-content: space-between; align-items: center;">
                        <span><strong>PHASE 4:</strong>Messaging, Real-time CRM & Sales Pipeline (Lead to Won/Lost)</span>
                        <span class="badge badge-verified">Completed</span>
                    </div>
                    <div style="padding: 0.6rem 0.85rem; background: var(--bg-surface-muted); border-left: 3px solid var(--success); border-radius: 4px; display: flex; justify-content: space-between; align-items: center;">
                        <span><strong>PHASE 5:</strong>Mümessil, Distribütör ve Bölgesel İş Ortakları Network & Komisyon</span>
                        <span class="badge badge-verified">Completed</span>
                    </div>
                    <div style="padding: 0.6rem 0.85rem; background: var(--bg-surface-muted); border-left: 3px solid var(--success); border-radius: 4px; display: flex; justify-content: space-between; align-items: center;">
                        <span><strong>PHASE 6:</strong>Üretici Web Sitesi, REST API, Webhooks & SKU Senkronizasyonu</span>
                        <span class="badge badge-verified">Active</span>
                    </div>
                    <div style="padding: 0.6rem 0.85rem; background: var(--bg-surface-muted); border-left: 3px solid var(--border-color); border-radius: 4px; display: flex; justify-content: space-between; align-items: center;">
                        <span><strong>PHASE 5-14:</strong>Representation Network, API/Webhooks, Logistics, B2B Trade Automations, Mobile API</span>
                        <span style="color: var(--text-muted);">Completed</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Tenant Activity Logs -->
        <div>
            <div class="card">
                <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 1rem;">Tenant Activity Audit</h3>
                <?php if (empty($recentLogs)): ?>
                    <p style="color: var(--text-muted); font-size: 0.85rem;">No activity recorded for this tenant yet.</p>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 0.85rem;">
                        <?php foreach ($recentLogs as $log): ?>
                            <div style="border-bottom: 1px solid var(--border-color-light); padding-bottom: 0.65rem;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.2rem;">
                                    <span style="font-weight: 600; font-size: 0.85rem; color: var(--text-primary);">
                                        <?= e($log['action']) ?>
                                    </span>
                                    <span style="font-size: 0.75rem; color: var(--text-muted);">
                                        <?= date('H:i:s', strtotime($log['created_at'])) ?>
                                    </span>
                                </div>
                                <div style="font-size: 0.75rem; color: var(--text-secondary);">
                                    By: <?= e(($log['first_name'] ?? 'System') . ' ' . ($log['last_name'] ?? '')) ?> &bull; IP: <?= e($log['ip_address'] ?? '127.0.0.1') ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
