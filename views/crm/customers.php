<div class="hero" style="padding: 2.5rem 0; background: linear-gradient(180deg, var(--brand-dark) 0%, #1e293b 100%);">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <div class="hero-pill" style="margin-bottom: 0.75rem;">
                    <span>👥 Private Tenant Customer Pool</span>
                </div>
                <h1 style="font-size: 2.25rem; font-weight: 800; color: #fff; margin-bottom: 0.5rem;">Customer & Client Directory</h1>
                <p style="color: #cbd5e1; max-width: 680px; font-size: 1rem;">
                    Private customer accounts, prospects, and foreign buyers managed by <strong><?= e($activeCompany['name']) ?></strong>.
                </p>
            </div>
            <div style="display: flex; gap: 0.75rem;">
                <a href="<?= url('/crm/customers/create') ?>" class="btn btn-primary">
                    + Add New Customer
                </a>
                <a href="<?= url('/crm/pipeline') ?>" class="btn btn-outline" style="background: rgba(255,255,255,0.1); color: #fff; border-color: rgba(255,255,255,0.2);">
                    📊 Sales Pipeline
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem;">
    <!-- Search & Filter Card -->
    <div class="card" style="padding: 1.25rem; margin-bottom: 1.5rem;">
        <form action="<?= url('/crm/customers') ?>" method="GET" style="display: flex; gap: 1rem; align-items: flex-end; flex-wrap: wrap;">
            <div class="form-group" style="margin-bottom: 0; flex: 2; min-width: 250px;">
                <label class="form-label">Search Customers</label>
                <input type="text" name="q" class="form-control" placeholder="Search by company name, contact person, email, city..." value="<?= e($filters['q'] ?? '') ?>">
            </div>

            <div class="form-group" style="margin-bottom: 0; flex: 1; min-width: 180px;">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">All Statuses</option>
                    <option value="lead" <?= ($filters['status'] ?? '') === 'lead' ? 'selected' : '' ?>>Lead</option>
                    <option value="prospect" <?= ($filters['status'] ?? '') === 'prospect' ? 'selected' : '' ?>>Prospect</option>
                    <option value="active_client" <?= ($filters['status'] ?? '') === 'active_client' ? 'selected' : '' ?>>Active Client</option>
                    <option value="inactive" <?= ($filters['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>

            <div>
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="<?= url('/crm/customers') ?>" class="btn btn-outline">Reset</a>
            </div>
        </form>
    </div>

    <!-- Customers Table -->
    <div class="card" style="padding: 0; overflow: hidden;">
        <div style="padding: 1rem 1.5rem; background: var(--bg-surface); border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
            <strong style="font-size: 1.05rem;">Customers List (<?= count($customers) ?>)</strong>
        </div>

        <?php if (empty($customers)): ?>
            <div style="padding: 3rem 1.5rem; text-align: center; color: var(--text-muted);">
                <h4>No customers found in your private pool</h4>
                <p>Add client contacts or import buyers from platform inquiries to build your export pipeline.</p>
                <a href="<?= url('/crm/customers/create') ?>" class="btn btn-primary" style="margin-top: 1rem;">Add First Customer</a>
            </div>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.9rem;">
                    <thead>
                        <tr style="background: var(--bg-surface); border-bottom: 1px solid var(--border-color); color: var(--text-muted); font-size: 0.8rem; text-transform: uppercase;">
                            <th style="padding: 0.85rem 1.25rem;">Customer / Company</th>
                            <th style="padding: 0.85rem 1rem;">Contact Person</th>
                            <th style="padding: 0.85rem 1rem;">Location</th>
                            <th style="padding: 0.85rem 1rem;">Status</th>
                            <th style="padding: 0.85rem 1rem;">Deals & Valuation</th>
                            <th style="padding: 0.85rem 1rem;">Assigned Rep</th>
                            <th style="padding: 0.85rem 1.25rem; text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($customers as $c): ?>
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 1rem 1.25rem;">
                                    <a href="<?= url('/crm/customers/' . $c['id']) ?>" style="font-weight: 700; color: var(--text-heading); text-decoration: none; font-size: 0.95rem;">
                                        <?= e($c['customer_name']) ?>
                                    </a>
                                    <?php if (!empty($c['target_company_id'])): ?>
                                        <div style="font-size: 0.75rem; color: #0284c7; margin-top: 2px;">
                                            🔗 Linked to Directory: <?= e($c['target_company_name']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 1rem 1rem;">
                                    <div><?= e($c['contact_person'] ?? '—') ?></div>
                                    <div style="font-size: 0.8rem; color: var(--text-muted);"><?= e($c['email'] ?? '') ?></div>
                                </td>
                                <td style="padding: 1rem 1rem;">
                                    <span class="badge" style="background: #e2e8f0; color: #334155;"><?= e($c['country_code']) ?></span>
                                    <span style="font-size: 0.85rem; color: var(--text-muted);"><?= e($c['city'] ?? '') ?></span>
                                </td>
                                <td style="padding: 1rem 1rem;">
                                    <?php 
                                        $statusColors = [
                                            'lead' => 'background: #fef3c7; color: #92400e;',
                                            'prospect' => 'background: #dbeafe; color: #1e40af;',
                                            'active_client' => 'background: #dcfce7; color: #166534;',
                                            'inactive' => 'background: #f1f5f9; color: #64748b;'
                                        ];
                                    ?>
                                    <span class="badge" style="<?= $statusColors[$c['status']] ?? '' ?> font-size: 0.8rem; text-transform: uppercase;">
                                        <?= str_replace('_', ' ', e($c['status'])) ?>
                                    </span>
                                </td>
                                <td style="padding: 1rem 1rem;">
                                    <div style="font-weight: 700; color: #10b981;">
                                        $<?= number_format((float)$c['deals_total_value'], 0) ?>
                                    </div>
                                    <div style="font-size: 0.78rem; color: var(--text-muted);">
                                        <?= (int)$c['deals_count'] ?> deals &bull; <?= (int)$c['pending_tasks_count'] ?> tasks
                                    </div>
                                </td>
                                <td style="padding: 1rem 1rem;">
                                    <?= !empty($c['assigned_first_name']) ? e($c['assigned_first_name'] . ' ' . $c['assigned_last_name']) : '<span style="color:var(--text-muted)">Unassigned</span>' ?>
                                </td>
                                <td style="padding: 1rem 1.25rem; text-align: right;">
                                    <a href="<?= url('/crm/customers/' . $c['id']) ?>" class="btn btn-sm btn-outline">
                                        View 360° Profile
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
