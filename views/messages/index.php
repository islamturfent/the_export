<div class="hero" style="padding: 2.5rem 0; background: linear-gradient(180deg, var(--brand-dark) 0%, #1e293b 100%);">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <div class="hero-pill" style="margin-bottom: 0.75rem;">
                    <span>💬 Direct B2B Communication</span>
                </div>
                <h1 style="font-size: 2.25rem; font-weight: 800; color: #fff; margin-bottom: 0.5rem;">Commercial Messages</h1>
                <p style="color: #cbd5e1; max-width: 680px; font-size: 1rem;">
                    Direct commercial communication channels between your company (<strong><?= e($activeCompany['name']) ?></strong>) and verified international trading partners.
                </p>
            </div>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem;">
    <div style="display: grid; grid-template-columns: 1fr; gap: 1.5rem;">
        <div class="card" style="padding: 0; overflow: hidden;">
            <div style="padding: 1.25rem 1.5rem; background: var(--bg-surface); border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
                <h3 style="margin: 0; font-size: 1.15rem; font-weight: 700;">Active Conversation Threads (<?= count($conversations) ?>)</h3>
            </div>

            <?php if (empty($conversations)): ?>
                <div style="padding: 3rem 1.5rem; text-align: center; color: var(--text-muted);">
                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin-bottom: 1rem; color: #94a3b8;">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                    </svg>
                    <h4>No commercial messages yet</h4>
                    <p>Start a conversation directly with verified buyers and suppliers from the Marketplace or RFQ Hub.</p>
                    <a href="<?= url('/marketplace') ?>" class="btn btn-outline" style="margin-top: 1rem;">Explore Marketplace</a>
                </div>
            <?php else: ?>
                <div style="divide-y: 1px solid var(--border-color);">
                    <?php foreach ($conversations as $conv): ?>
                        <a href="<?= url('/messages/' . $conv['id']) ?>" style="display: flex; align-items: center; justify-content: space-between; padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-color); text-decoration: none; color: inherit; transition: background 0.2s;" onmouseover="this.style.background='rgba(0,0,0,0.02)'" onmouseout="this.style.background='transparent'">
                            <div style="display: flex; align-items: center; gap: 1rem;">
                                <div style="width: 44px; height: 44px; border-radius: 8px; background: #e0f2fe; color: #0284c7; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 1.1rem;">
                                    <?= strtoupper(substr($conv['counterpart_name'], 0, 2)) ?>
                                </div>
                                <div>
                                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                                        <strong style="font-size: 1rem; color: var(--text-heading);"><?= e($conv['counterpart_name']) ?></strong>
                                        <span class="badge" style="background: #f1f5f9; color: #475569; font-size: 0.75rem;"><?= e($conv['counterpart_country']) ?></span>
                                        <span class="badge" style="background: #eef2ff; color: #4338ca; font-size: 0.75rem; text-transform: uppercase;"><?= e($conv['context_type']) ?></span>
                                    </div>
                                    <div style="font-weight: 600; color: var(--text-color); margin-top: 2px;">
                                        <?= e($conv['subject']) ?>
                                    </div>
                                    <div style="font-size: 0.85rem; color: var(--text-muted); margin-top: 2px; max-width: 600px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                        <?= e($conv['last_message_text'] ?? 'No messages in thread yet') ?>
                                    </div>
                                </div>
                            </div>

                            <div style="text-align: right;">
                                <div style="font-size: 0.8rem; color: var(--text-muted); margin-bottom: 0.25rem;">
                                    <?= date('M d, H:i', strtotime($conv['last_message_time'] ?? $conv['last_message_at'])) ?>
                                </div>
                                <?php if (!empty($conv['unread_count']) && (int)$conv['unread_count'] > 0): ?>
                                    <span class="badge" style="background: #ef4444; color: #fff; font-size: 0.8rem; padding: 2px 8px; border-radius: 9999px;">
                                        <?= (int)$conv['unread_count'] ?> new
                                    </span>
                                <?php endif; ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
