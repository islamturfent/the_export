<div class="container" style="padding: 2rem 1.5rem;">
    <div style="margin-bottom: 1.5rem; display: flex; justify-content: space-between; align-items: center;">
        <a href="<?= url('/crm/customers') ?>" style="display: inline-flex; align-items: center; gap: 0.5rem; color: var(--text-muted); text-decoration: none; font-size: 0.9rem;">
            &larr; Back to Customers Directory
        </a>
        <div style="display: flex; gap: 0.5rem;">
            <?php if (!empty($customer['target_company_id'])): ?>
                <form action="<?= url('/messages/start') ?>" method="POST" style="display: inline;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="target_company_id" value="<?= (int)$customer['target_company_id'] ?>">
                    <input type="hidden" name="context_type" value="direct">
                    <input type="hidden" name="subject" value="Commercial Inquiry with <?= e($customer['customer_name']) ?>">
                    <button type="submit" class="btn btn-primary btn-sm">
                        💬 Open Commercial Chat Thread
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Customer Header Profile Card -->
    <div class="card" style="margin-bottom: 2rem; padding: 1.75rem;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem;">
            <div>
                <div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 0.5rem;">
                    <h1 style="margin: 0; font-size: 1.75rem; font-weight: 800;"><?= e($customer['customer_name']) ?></h1>
                    <span class="badge" style="background: #e2e8f0; color: #334155; font-size: 0.85rem;"><?= e($customer['country_code']) ?> &bull; <?= e($customer['city'] ?? 'N/A') ?></span>
                    <?php 
                        $statusColors = [
                            'lead' => 'background: #fef3c7; color: #92400e;',
                            'prospect' => 'background: #dbeafe; color: #1e40af;',
                            'active_client' => 'background: #dcfce7; color: #166534;',
                            'inactive' => 'background: #f1f5f9; color: #64748b;'
                        ];
                    ?>
                    <span class="badge" style="<?= $statusColors[$customer['status']] ?? '' ?> font-size: 0.85rem; text-transform: uppercase;">
                        <?= str_replace('_', ' ', e($customer['status'])) ?>
                    </span>
                </div>
                <div style="color: var(--text-muted); font-size: 0.95rem; display: flex; gap: 1.5rem; flex-wrap: wrap; margin-top: 0.5rem;">
                    <div>👤 <strong>Contact:</strong> <?= e($customer['contact_person'] ?? 'N/A') ?></div>
                    <div>✉️ <strong>Email:</strong> <?= e($customer['email'] ?? 'N/A') ?></div>
                    <div>📞 <strong>Phone:</strong> <?= e($customer['phone'] ?? 'N/A') ?></div>
                    <div>👨‍💼 <strong>Rep:</strong> <?= !empty($customer['assigned_first_name']) ? e($customer['assigned_first_name'] . ' ' . $customer['assigned_last_name']) : 'Unassigned' ?></div>
                </div>
            </div>

            <?php if (!empty($customer['target_company_id'])): ?>
                <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 0.75rem 1rem; text-align: right;">
                    <div style="font-size: 0.75rem; color: #166534; font-weight: 600;">LINKED PLATFORM SHOWROOM</div>
                    <a href="<?= url('/showroom/' . $customer['target_company_slug']) ?>" target="_blank" style="font-weight: 700; color: #0284c7; text-decoration: underline; font-size: 0.9rem;">
                        🏢 <?= e($customer['target_company_name']) ?> &rarr;
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- 3-Column 360° Operations Grid -->
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; align-items: start;">
        <!-- Left: Deals & Opportunities -->
        <div>
            <div class="card" style="margin-bottom: 2rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.75rem;">
                    <h3 style="margin: 0; font-size: 1.15rem; font-weight: 700;">Deals & Opportunities (<?= count($deals) ?>)</h3>
                </div>

                <?php if (empty($deals)): ?>
                    <p style="color: var(--text-muted); font-size: 0.9rem;">No active deals logged for this customer yet.</p>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                        <?php foreach ($deals as $d): ?>
                            <div style="padding: 0.85rem; border: 1px solid var(--border-color); border-radius: 6px; background: var(--bg-surface);">
                                <div style="display: flex; justify-content: space-between; align-items: baseline;">
                                    <strong style="font-size: 0.95rem;"><?= e($d['title']) ?></strong>
                                    <span style="font-weight: 800; color: #10b981; font-size: 1rem;">
                                        <?= e($d['currency']) ?> <?= number_format((float)$d['value'], 0) ?>
                                    </span>
                                </div>
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 0.5rem;">
                                    <span class="badge" style="background: #e0f2fe; color: #0284c7; font-size: 0.75rem;">
                                        Stage: <?= e($stages[$d['stage']] ?? $d['stage']) ?>
                                    </span>
                                    <span style="font-size: 0.8rem; color: var(--text-muted);">
                                        <?= (int)$d['win_probability'] ?>% prob. &bull; Close: <?= e($d['expected_close_date'] ?? 'N/A') ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Quick Add Deal Form -->
                <form action="<?= url('/crm/deals/store') ?>" method="POST" style="margin-top: 1.5rem; padding-top: 1rem; border-top: 1px dashed var(--border-color);">
                    <?= csrf_field() ?>
                    <input type="hidden" name="customer_id" value="<?= (int)$customer['id'] ?>">
                    <strong style="font-size: 0.85rem; color: var(--text-heading); display: block; margin-bottom: 0.5rem;">+ Create New Deal for this Customer</strong>
                    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 0.5rem; margin-bottom: 0.5rem;">
                        <input type="text" name="title" class="form-control" placeholder="Contract title..." required style="font-size: 0.85rem;">
                        <input type="number" step="0.01" name="value" class="form-control" placeholder="Value USD" required style="font-size: 0.85rem;">
                    </div>
                    <button type="submit" class="btn btn-sm btn-outline">+ Add Deal</button>
                </form>
            </div>

            <!-- Follow-up Tasks Section -->
            <div class="card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.75rem;">
                    <h3 style="margin: 0; font-size: 1.15rem; font-weight: 700;">Tasks & Reminders (<?= count($tasks) ?>)</h3>
                </div>

                <?php if (empty($tasks)): ?>
                    <p style="color: var(--text-muted); font-size: 0.9rem;">No pending tasks for this customer.</p>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                        <?php foreach ($tasks as $t): ?>
                            <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.65rem 0.85rem; border: 1px solid var(--border-color); border-radius: 6px; background: <?= (int)$t['is_completed'] === 1 ? '#f8fafc' : '#ffffff' ?>;">
                                <div style="display: flex; align-items: center; gap: 0.75rem;">
                                    <form action="<?= url('/crm/tasks/' . $t['id'] . '/toggle') ?>" method="POST" style="margin: 0;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="redirect_to" value="/crm/customers/<?= (int)$customer['id'] ?>">
                                        <input type="checkbox" onchange="this.form.submit()" <?= (int)$t['is_completed'] === 1 ? 'checked' : '' ?> style="cursor: pointer; width: 16px; height: 16px;">
                                    </form>
                                    <div>
                                        <div style="font-size: 0.9rem; font-weight: 600; <?= (int)$t['is_completed'] === 1 ? 'text-decoration: line-through; color: var(--text-muted);' : '' ?>">
                                            <?= e($t['title']) ?>
                                        </div>
                                        <div style="font-size: 0.75rem; color: var(--text-muted);">
                                            Due: <?= date('M d, H:i', strtotime($t['due_date'])) ?> &bull; Assigned: <?= e($t['assigned_first_name'] . ' ' . $t['assigned_last_name']) ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Quick Add Task Form -->
                <form action="<?= url('/crm/tasks/store') ?>" method="POST" style="margin-top: 1.5rem; padding-top: 1rem; border-top: 1px dashed var(--border-color);">
                    <?= csrf_field() ?>
                    <input type="hidden" name="customer_id" value="<?= (int)$customer['id'] ?>">
                    <input type="hidden" name="redirect_to" value="/crm/customers/<?= (int)$customer['id'] ?>">
                    <strong style="font-size: 0.85rem; color: var(--text-heading); display: block; margin-bottom: 0.5rem;">+ Add Follow-up Task / Reminder</strong>
                    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 0.5rem; margin-bottom: 0.5rem;">
                        <input type="text" name="title" class="form-control" placeholder="Task description..." required style="font-size: 0.85rem;">
                        <input type="datetime-local" name="due_date" class="form-control" required style="font-size: 0.85rem;">
                    </div>
                    <button type="submit" class="btn btn-sm btn-outline">+ Save Reminder</button>
                </form>
            </div>
        </div>

        <!-- Right: Activity History & Timeline -->
        <div>
            <div class="card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.75rem;">
                    <h3 style="margin: 0; font-size: 1.15rem; font-weight: 700;">Interaction Timeline & Log</h3>
                </div>

                <!-- Log Activity Form -->
                <div style="background: var(--bg-surface); border: 1px solid var(--border-color); border-radius: 8px; padding: 1rem; margin-bottom: 1.5rem;">
                    <strong style="font-size: 0.9rem; color: var(--text-heading); display: block; margin-bottom: 0.5rem;">Log Meeting, Call or Note</strong>
                    <form action="<?= url('/crm/customers/' . $customer['id'] . '/activities') ?>" method="POST">
                        <?= csrf_field() ?>
                        <div style="display: grid; grid-template-columns: 120px 1fr; gap: 0.5rem; margin-bottom: 0.5rem;">
                            <select name="activity_type" class="form-select" style="font-size: 0.85rem;">
                                <option value="call">📞 Phone Call</option>
                                <option value="meeting">🤝 Meeting</option>
                                <option value="email">✉️ Email</option>
                                <option value="note">📝 Internal Note</option>
                            </select>
                            <input type="text" name="summary" class="form-control" placeholder="Brief summary (e.g. Lab dip review conference call)..." required style="font-size: 0.85rem;">
                        </div>
                        <div style="margin-bottom: 0.5rem;">
                            <textarea name="details" class="form-control" rows="2" placeholder="Discussion notes, pricing agreed, next steps..." style="font-size: 0.85rem;"></textarea>
                        </div>
                        <button type="submit" class="btn btn-sm btn-primary">Log Activity</button>
                    </form>
                </div>

                <!-- Activity Feed -->
                <?php if (empty($activities)): ?>
                    <p style="color: var(--text-muted); font-size: 0.9rem; text-align: center; padding: 2rem 0;">No activities recorded on timeline yet.</p>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 1rem; position: relative; padding-left: 1.5rem; border-left: 2px solid var(--border-color);">
                        <?php foreach ($activities as $act): ?>
                            <?php 
                                $icons = [
                                    'call' => '📞',
                                    'meeting' => '🤝',
                                    'email' => '✉️',
                                    'note' => '📝'
                                ];
                            ?>
                            <div style="position: relative;">
                                <div style="position: absolute; left: -2.15rem; top: 0; width: 24px; height: 24px; border-radius: 50%; background: #ffffff; border: 2px solid #0284c7; display: flex; align-items: center; justify-content: center; font-size: 0.75rem;">
                                    <?= $icons[$act['activity_type']] ?? '📝' ?>
                                </div>
                                <div style="display: flex; justify-content: space-between; align-items: baseline;">
                                    <strong style="font-size: 0.95rem; color: var(--text-heading);"><?= e($act['summary']) ?></strong>
                                    <span style="font-size: 0.75rem; color: var(--text-muted);"><?= date('M d, Y H:i', strtotime($act['activity_date'])) ?></span>
                                </div>
                                <div style="font-size: 0.8rem; color: var(--text-muted); margin-top: 2px;">
                                    Logged by <?= e($act['first_name'] . ' ' . $act['last_name']) ?>
                                    <?php if (!empty($act['deal_title'])): ?>
                                        &bull; Deal: <?= e($act['deal_title']) ?>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($act['details'])): ?>
                                    <div style="font-size: 0.85rem; color: var(--text-color); margin-top: 0.35rem; background: var(--bg-surface); padding: 0.5rem 0.75rem; border-radius: 4px; border: 1px solid var(--border-color);">
                                        <?= nl2br(e($act['details'])) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
