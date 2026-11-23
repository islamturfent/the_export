<div class="container" style="padding: 5rem 1rem; text-align: center;">
    <h1 style="font-size: 4rem; font-weight: 800; color: var(--brand-primary); margin-bottom: 0.5rem;">404</h1>
    <h2 style="font-size: 1.5rem; margin-bottom: 1rem;">Page Not Found</h2>
    <p style="color: var(--text-secondary); max-width: 480px; margin: 0 auto 2rem;">
        The requested URL <code><?= e($requestedUri ?? '') ?></code> was not found on this server.
    </p>
    <a href="<?= url('/') ?>" class="btn btn-primary">Return to Marketplace Home &rarr;</a>
</div>
