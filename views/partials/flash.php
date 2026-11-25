<?php

use Core\Session;

$success = Session::getFlash('success');
$error = Session::getFlash('error');
$info = Session::getFlash('info');
?>

<?php if ($success): ?>
    <div class="alert alert-success">
        <span><?= e($success) ?></span>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger">
        <span><?= e($error) ?></span>
    </div>
<?php endif; ?>

<?php if ($info): ?>
    <div class="alert alert-info">
        <span><?= e($info) ?></span>
    </div>
<?php endif; ?>
