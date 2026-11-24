<div class="hero" style="padding: 2.5rem 0; background: linear-gradient(180deg, var(--brand-dark) 0%, #1e293b 100%);">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <div class="hero-pill" style="margin-bottom: 0.75rem;">
                    <span>⏰ Follow-up & Commercial Reminders</span>
                </div>
                <h1 style="font-size: 2.25rem; font-weight: 800; color: #fff; margin-bottom: 0.5rem;">Tasks & Follow-up Reminders</h1>
                <p style="color: #cbd5e1; max-width: 680px; font-size: 1rem;">
                    Never miss a buyer follow-up, quotation deadline, lab dip dispatch, or client check-in for <strong><?= e($activeCompany['name']) ?></strong>.
                </p>
            </div>
            <div style="display: flex; gap: 0.75rem;">
                <a href="<?= url('/crm/pipeline') ?>" class="btn btn-outline" style="background: rgba(255,255,255,0.1); color: #fff; border-color: rgba(255,255,255,0.2);">
                    📊 Sales Pipeline
                </a>
                <a href="<?= url('/crm/customers') ?>" class="btn btn-outline" style="background: rgba(255,255,255,0.1); color: #fff; border-color: rgba(255,255,255,0.2);">
                    👥 Customer Directory
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem;">
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem; align-items: start;">
        <!-- Tasks List -->
        <div class="card" style="padding: 0; overflow: hidden;">
            <div style="padding: 1rem 1.5rem; background: var(--bg-surface); border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
                <strong style="font-size: 1.05rem;">All Tasks (<?= count($tasks) ?>)</strong>
            </div>

            <?php if (empty($tasks)): ?>
                <div style="padding: 3rem 1.5rem; text-align: center; color: var(--text-muted);">
                    <h4>No tasks scheduled yet</h4>
                    <p>Create a task on the right to stay on top of commercial follow-ups.</p>
                </div>
            <?php else: ?>
                <div>
                    <?php foreach ($tasks as $t): ?>
                        <?php 
                            $isOverdue = ((int)$t['is_completed'] === 0 && strtotime($t['due_date']) < time());
                        ?>
                        <div style="display: flex; align-items: center; justify-content: space-between; padding: 1rem 1.5rem; border-bottom: 1px solid var(--border-color); background: <?= (int)$t['is_completed'] === 1 ? '#f8fafc' : '#ffffff' ?>;">
                            <div style="display: flex; align-items: center; gap: 1rem;">
                                <form action="<?= url('/crm/tasks/' . $t['id'] . '/toggle') ?>" method="POST" style="margin: 0;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="redirect_to" value="/crm/tasks">
                                    <input type="checkbox" onchange="this.form.submit()" <?= (int)$t['is_completed'] === 1 ? 'checked' : '' ?> style="cursor: pointer; width: 18px; height: 18px;">
                                </form>
                                <div>
                                    <div style="font-size: 0.95rem; font-weight: 700; color: var(--text-heading); <?= (int)$t['is_completed'] === 1 ? 'text-decoration: line-through; color: var(--text-muted);' : '' ?>">
                                        <?= e($t['title']) ?>
                                    </div>
                                    <?php if (!empty($t['description'])): ?>
                                        <div style="font-size: 0.82rem; color: var(--text-muted); margin-top: 2px;">
                                            <?= e($t['description']) ?>
                                        </div>
                                    <?php endif; ?>
                                    <div style="font-size: 0.8rem; color: var(--text-muted); margin-top: 4px; display: flex; gap: 0.75rem; align-items: center;">
                                        <?php if (!empty($t['customer_name'])): ?>
                                            <span>🏢 <?= e($t['customer_name']) ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($t['deal_title'])): ?>
                                            <span>💼 <?= e($t['deal_title']) ?></span>
                                        <?php endif; ?>
                                        <span>👤 <?= e($t['assigned_first_name'] . ' ' . $t['assigned_last_name']) ?></span>
                                    </div>
                                </div>
                            </div>

                            <div style="text-align: right;">
                                <div style="font-size: 0.85rem; font-weight: 700; color: <?= (int)$t['is_completed'] === 1 ? '#10b981' : ($isOverdue ? '#ef4444' : '#0284c7') ?>;">
                                    <?= (int)$t['is_completed'] === 1 ? '✓ Completed' : ($isOverdue ? '⚠️ Overdue' : 'Due: ' . date('M d, H:i', strtotime($t['due_date']))) ?>
                                </div>
                                <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 2px;">
                                    <?= date('d.m.Y H:i', strtotime($t['due_date'])) ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Create Task Form -->
        <div class="card">
            <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 1rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.75rem;">
                + Create New Task
            </h3>

            <form action="<?= url('/crm/tasks/store') ?>" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="redirect_to" value="/crm/tasks">

                <div class="form-group">
                    <label class="form-label">Task Title *</label>
                    <input type="text" name="title" class="form-control" placeholder="e.g. Follow up on Lab Dip shipment" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Due Date & Time *</label>
                    <input type="datetime-local" name="due_date" class="form-control" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Associated Customer</label>
                    <select name="customer_id" class="form-select">
                        <option value="">None / General Task</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?= (int)$c['id'] ?>"><?= e($c['customer_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Associated Deal (Optional)</label>
                    <select name="deal_id" class="form-select">
                        <option value="">None</option>
                        <?php foreach ($deals as $d): ?>
                            <option value="<?= (int)$d['id'] ?>"><?= e($d['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Assigned Team Member</label>
                    <select name="assigned_user_id" class="form-select">
                        <?php foreach ($teamMembers as $tm): ?>
                            <option value="<?= (int)$tm['id'] ?>">
                                <?= e($tm['first_name'] . ' ' . $tm['last_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Description / Instructions</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="Additional details or instructions..."></textarea>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%;">Create Task Reminder</button>
            </form>
        </div>
    </div>
</div>
