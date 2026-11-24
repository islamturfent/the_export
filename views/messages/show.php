<div class="container" style="padding: 2rem 1.5rem;">
    <div style="margin-bottom: 1rem;">
        <a href="<?= url('/messages') ?>" style="display: inline-flex; align-items: center; gap: 0.5rem; color: var(--text-muted); text-decoration: none; font-size: 0.9rem;">
            &larr; Back to all conversations
        </a>
    </div>

    <div style="display: grid; grid-template-columns: 320px 1fr; gap: 1.5rem; align-items: start;">
        <!-- Left Side: Conversation Threads Sidebar -->
        <div class="card" style="padding: 0; max-height: 750px; overflow-y: auto;">
            <div style="padding: 1rem 1.25rem; background: var(--bg-surface); border-bottom: 1px solid var(--border-color); font-weight: 700;">
                All Threads
            </div>
            <div>
                <?php foreach ($conversations as $t): ?>
                    <a href="<?= url('/messages/' . $t['id']) ?>" style="display: block; padding: 1rem 1.25rem; border-bottom: 1px solid var(--border-color); text-decoration: none; color: inherit; background: <?= (int)$t['id'] === (int)$conversation['id'] ? 'rgba(56, 189, 248, 0.08)' : 'transparent' ?>; border-left: <?= (int)$t['id'] === (int)$conversation['id'] ? '3px solid var(--brand-primary, #0284c7)' : '3px solid transparent' ?>;">
                        <div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 2px;">
                            <strong style="font-size: 0.9rem;"><?= e($t['counterpart_name']) ?></strong>
                            <span style="font-size: 0.75rem; color: var(--text-muted);"><?= date('M d', strtotime($t['last_message_at'])) ?></span>
                        </div>
                        <div style="font-size: 0.82rem; font-weight: 600; color: var(--text-color); margin-bottom: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            <?= e($t['subject']) ?>
                        </div>
                        <div style="font-size: 0.8rem; color: var(--text-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            <?= e($t['last_message_text'] ?? '...') ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Right Side: Active Chat Thread -->
        <div class="card" style="padding: 0; display: flex; flex-direction: column; height: 750px;">
            <!-- Thread Header -->
            <div style="padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-color); background: var(--bg-surface); display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">
                        <h2 style="margin: 0; font-size: 1.2rem; font-weight: 700;"><?= e($conversation['counterpart_name']) ?></h2>
                        <span class="badge" style="background: #e2e8f0; color: #334155; font-size: 0.75rem;"><?= e($conversation['counterpart_country']) ?></span>
                        <span class="badge" style="background: #eef2ff; color: #4338ca; font-size: 0.75rem; text-transform: uppercase;"><?= e($conversation['context_type']) ?></span>
                    </div>
                    <div style="font-size: 0.9rem; color: var(--text-muted);">
                        Subject: <strong><?= e($conversation['subject']) ?></strong>
                        <?php if ($conversation['counterpart_slug']): ?>
                            &bull; <a href="<?= url('/showroom/' . $conversation['counterpart_slug']) ?>" target="_blank" style="color: #0284c7; text-decoration: underline;">View Showroom</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Messages Stream -->
            <div style="flex: 1; overflow-y: auto; padding: 1.5rem; display: flex; flex-direction: column; gap: 1rem; background: var(--bg-base, #f8fafc);">
                <?php if (empty($messages)): ?>
                    <div style="text-align: center; color: var(--text-muted); margin: auto;">
                        No messages yet in this conversation. Start by typing below.
                    </div>
                <?php else: ?>
                    <?php foreach ($messages as $msg): ?>
                        <?php $isMine = ((int)$msg['sender_company_id'] === (int)$activeCompany['id']); ?>
                        <div style="display: flex; flex-direction: column; align-items: <?= $isMine ? 'flex-end' : 'flex-start' ?>;">
                            <div style="font-size: 0.78rem; color: var(--text-muted); margin-bottom: 0.25rem; display: flex; gap: 0.5rem; align-items: center;">
                                <strong><?= e($msg['sender_company_name']) ?></strong> (<?= e($msg['first_name'] . ' ' . $msg['last_name']) ?>)
                                <span>&bull; <?= date('M d, H:i', strtotime($msg['created_at'])) ?></span>
                                <?php if ($isMine): ?>
                                    <span><?= (int)$msg['is_read'] === 1 ? '✓✓ Seen' : '✓ Sent' ?></span>
                                <?php endif; ?>
                            </div>
                            <div style="max-width: 70%; padding: 0.85rem 1.15rem; border-radius: 12px; font-size: 0.95rem; line-height: 1.5; <?= $isMine ? 'background: #0284c7; color: #ffffff; border-bottom-right-radius: 2px;' : 'background: #ffffff; color: #1e293b; border: 1px solid var(--border-color); border-bottom-left-radius: 2px;' ?>">
                                <?= nl2br(e($msg['message'])) ?>

                                <?php if (!empty($msg['attachment_url'])): ?>
                                    <div style="margin-top: 0.5rem; padding-top: 0.5rem; border-top: 1px solid rgba(255,255,255,0.2);">
                                        <a href="<?= e($msg['attachment_url']) ?>" target="_blank" style="color: inherit; text-decoration: underline; font-size: 0.85rem; display: inline-flex; align-items: center; gap: 4px;">
                                            📎 Attachment Document
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Reply Form -->
            <div style="padding: 1rem 1.5rem; border-top: 1px solid var(--border-color); background: var(--bg-surface);">
                <form action="<?= url('/messages/' . $conversation['id'] . '/send') ?>" method="POST">
                    <?= csrf_field() ?>
                    <div style="margin-bottom: 0.75rem;">
                        <textarea name="message" class="form-control" rows="3" placeholder="Type your commercial message or inquiry..." required style="resize: vertical;"></textarea>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <input type="text" name="attachment_url" class="form-control" placeholder="Optional attachment URL (e.g. lab dips, specification sheet, draft contract)" style="max-width: 450px; font-size: 0.85rem;">
                        <button type="submit" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 0.5rem;">
                            <span>Send Message</span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="22" y1="2" x2="11" y2="13"></line>
                                <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                            </svg>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
