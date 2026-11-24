<div class="auth-wrapper">
    <div class="auth-box">
        <div style="text-align: center; margin-bottom: 2rem;">
            <h2 style="font-size: 1.75rem; font-weight: 800; letter-spacing: -0.02em; margin-bottom: 0.5rem;"><?= __('login') ?></h2>
            <p style="color: var(--text-secondary); font-size: 0.9rem;">Access your company trading workspace</p>
        </div>

        <form action="<?= url('/login') ?>" method="POST">
            <?= csrf_field() ?>

            <div class="form-group">
                <label class="form-label" for="login-email"><?= __('email') ?></label>
                <input type="email" id="login-email" name="email" class="form-control" required placeholder="name@company.com">
            </div>

            <div class="form-group">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                    <label class="form-label" for="login-password" style="margin-bottom: 0;"><?= __('password') ?></label>
                    <a href="<?= url('/forgot-password') ?>" style="font-size: 0.8rem; color: var(--brand-primary);"><?= __('forgot_password') ?>?</a>
                </div>
                <input type="password" id="login-password" name="password" class="form-control" required placeholder="••••••••">
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 0.5rem;">
                <?= __('login') ?> &rarr;
            </button>
        </form>

        <!-- Quick Demo Switcher for fast review -->
        <div style="margin-top: 2rem; padding: 1rem; background-color: var(--bg-surface-muted); border-radius: var(--radius-md); border: 1px dashed var(--border-color);">
            <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--text-muted); margin-bottom: 0.5rem;">
                ⚡ Fast Demo Accounts (Password: Secret123!)
            </div>
            <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                <button type="button" class="btn btn-sm btn-outline-dark" style="justify-content: flex-start; text-align: left;"
                    onclick="fillCredentials('admin@theexport.com', 'Secret123!')">
                    👑 <strong>Admin (Multi-Tenant):</strong>&nbsp;admin@theexport.com
                </button>
                <button type="button" class="btn btn-sm btn-outline-dark" style="justify-content: flex-start; text-align: left;"
                    onclick="fillCredentials('supplier@anadoluexport.com', 'Secret123!')">
                    🏭 <strong>Supplier / Sales:</strong>&nbsp;supplier@anadoluexport.com
                </button>
                <button type="button" class="btn btn-sm btn-outline-dark" style="justify-content: flex-start; text-align: left;"
                    onclick="fillCredentials('buyer@globaltrade.de', 'Secret123!')">
                    🛒 <strong>Buyer / Procurement:</strong>&nbsp;buyer@globaltrade.de
                </button>
            </div>
        </div>

        <div style="text-align: center; margin-top: 1.5rem; font-size: 0.85rem; color: var(--text-secondary);">
            Don't have an account? <a href="<?= url('/register') ?>" style="font-weight: 600;"><?= __('register') ?></a>
        </div>
    </div>
</div>

<script>
function fillCredentials(email, password) {
    document.getElementById('login-email').value = email;
    document.getElementById('login-password').value = password;
}
</script>
