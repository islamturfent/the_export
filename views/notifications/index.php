<div class="dashboard-header">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 800;">🔔 Notifications & Activity Alerts</h1>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">Commercial inquiries, quotations, status updates, and contract milestones</p>
            </div>
            <?php if (!empty($notifications)): ?>
                <form action="<?= url('/notifications/read-all') ?>" method="POST" style="display:inline;">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-outline-dark">Mark All as Read</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem; max-width: 800px;">
    <?php if (empty($notifications)): ?>
        <div class="card" style="padding: 3rem; text-align: center;">
            <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">🔔</div>
            <h3 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 0.5rem;">You're all caught up!</h3>
            <p style="color: var(--text-secondary); font-size: 0.9rem;">No unread trade notifications or alerts.</p>
        </div>
    <?php else: ?>
        <div style="display: flex; flex-direction: column; gap: 0.75rem;">
            <?php foreach ($notifications as $n): ?>
                <div class="card" style="padding: 1.25rem; <?= !$n['is_read'] ? 'border-left: 4px solid var(--brand-primary); background: #f8fafc;' : '' ?>">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.35rem;">
                        <h4 style="font-size: 1.05rem; font-weight: 700; margin-bottom: 0; color: var(--text-primary);"><?= e($n['title']) ?></h4>
                        <span style="font-size: 0.75rem; color: var(--text-muted);"><?= date('M d, H:i', strtotime($n['created_at'])) ?></span>
                    </div>

                    <p style="font-size: 0.9rem; color: var(--text-secondary); line-height: 1.5; margin-bottom: 0.75rem;">
                        <?= e($n['message']) ?>
                    </p>

                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <?php if (!empty($n['link'])): ?>
                            <a href="<?= url(e($n['link'])) ?>" class="btn btn-sm btn-primary" style="padding: 2px 8px; font-size: 0.8rem;">
                                View Details &rarr;
                            </a>
                        <?php else: ?>
                            <span></span>
                        <?php endif; ?>

                        <?php if (!$n['is_read']): ?>
                            <form action="<?= url('/notifications/read/' . (int)$n['id']) ?>" method="POST" style="display:inline;">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-dark" style="padding: 2px 8px; font-size: 0.75rem;">Mark Read</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
