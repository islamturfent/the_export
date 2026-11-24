<div class="auth-wrapper" style="max-width: 560px;">
    <div class="auth-box">
        <div style="text-align: center; margin-bottom: 2rem;">
            <div style="width: 56px; height: 56px; border-radius: 50%; background: #eff6ff; color: #2563eb; display: inline-flex; align-items: center; justify-content: center; font-size: 1.75rem; margin-bottom: 1rem;">
                🏢
            </div>
            <h2 style="font-size: 1.75rem; font-weight: 800; letter-spacing: -0.02em; margin-bottom: 0.5rem;">Join <?= e($invite['company_name']) ?></h2>
            <p style="color: var(--text-secondary); font-size: 0.9rem;">
                <strong><?= e($invite['inviter_name']) ?></strong> has invited you to collaborate on The Export platform.
            </p>
        </div>

        <div style="background: var(--bg-surface-muted); padding: 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--border-color); margin-bottom: 1.5rem;">
            <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem; font-size: 0.9rem;">
                <span style="color: var(--text-secondary);">Invited Account:</span>
                <strong><?= e($invite['email']) ?></strong>
            </div>
            <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem; font-size: 0.9rem;">
                <span style="color: var(--text-secondary);">Designated Role:</span>
                <span class="badge badge-buyer"><?= strtoupper(e($invite['role'])) ?></span>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 0.9rem;">
                <span style="color: var(--text-secondary);">Organization Category:</span>
                <strong><?= ucfirst(e($invite['company_type'])) ?></strong>
            </div>
        </div>

        <?php if ($authUser): ?>
            <form action="<?= url('/accept-invite') ?>" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="token" value="<?= e($token) ?>">
                
                <p style="font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 1rem;">
                    You are currently logged in as <strong><?= e($authUser['email']) ?></strong>. Clicking accept will add this company workspace to your account.
                </p>

                <button type="submit" class="btn btn-primary" style="width: 100%;">Accept Invitation & Enter Workspace &rarr;</button>
            </form>
        <?php else: ?>
            <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                <p style="font-size: 0.9rem; color: var(--text-secondary); text-align: center;">
                    Please log in or create an account to accept this invitation.
                </p>
                <a href="<?= url('/login') ?>" class="btn btn-primary" style="width: 100%;">Log In to Accept &rarr;</a>
                <a href="<?= url('/register') ?>" class="btn btn-outline-dark" style="width: 100%;">Create New Account</a>
            </div>
        <?php endif; ?>
    </div>
</div>
