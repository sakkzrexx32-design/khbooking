<!DOCTYPE html>
<html lang="<?php echo e(app()->getLocale()); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $__env->yieldContent('title', __('Party villas in Cambodia')); ?> · KHBOOKING</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,600;9..144,700&family=Kantumruy+Pro:wght@400;500;600;700&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo e(asset('css/site.css')); ?>?v=6">
</head>
<body>
<header class="nav" data-testid="site-header">
    <a href="<?php echo e(route('home')); ?>" class="brand" data-testid="brand-link">KH<span>BOOKING</span></a>
    <nav>
        <a href="<?php echo e(route('villas.index')); ?>" data-testid="nav-villas"><?php echo e(__('Villas')); ?></a>
        <?php if (! (auth()->user()?->is_admin)): ?>
            <a href="<?php echo e(route('bookings.lookup')); ?>" data-testid="nav-my-booking"><?php echo e(__('My booking')); ?></a>
        <?php endif; ?>
        <?php if(auth()->guard()->check()): ?>
            <?php if(auth()->user()->is_admin): ?>
                <a href="<?php echo e(route('admin.dashboard')); ?>" data-testid="nav-admin-bookings"><?php echo e(__('Bookings')); ?></a>
                <a href="<?php echo e(route('admin.villas.index')); ?>" data-testid="nav-admin-villas"><?php echo e(__('Manage villas')); ?></a>
                <a href="<?php echo e(route('admin.admins.index')); ?>" data-testid="nav-admin-admins"><?php echo e(__('Admins')); ?></a>
                <a href="<?php echo e(route('admin.settings')); ?>" data-testid="nav-admin-settings"><?php echo e(__('Settings')); ?></a>
            <?php else: ?>
                <a href="<?php echo e(route('account')); ?>" data-testid="nav-account"><?php echo e(__('My account')); ?></a>
            <?php endif; ?>
            <form method="POST" action="<?php echo e(route('logout')); ?>"><?php echo csrf_field(); ?>
                <button class="link" data-testid="logout-button"><?php echo e(__('Log out')); ?></button>
            </form>
        <?php else: ?>
            <a href="<?php echo e(route('login')); ?>" data-testid="nav-login"><?php echo e(__('Log in')); ?></a>
            <a href="<?php echo e(route('register')); ?>" class="nav-cta" data-testid="nav-register"><?php echo e(__('Sign up')); ?></a>
        <?php endif; ?>
        <span class="lang" data-testid="lang-switch">
            <a href="<?php echo e(route('locale', 'en')); ?>" class="<?php echo e(app()->getLocale() === 'en' ? 'on' : ''); ?>" data-testid="lang-en">EN</a>
            <a href="<?php echo e(route('locale', 'km')); ?>" class="<?php echo e(app()->getLocale() === 'km' ? 'on' : ''); ?>" data-testid="lang-km">ខ្មែរ</a>
        </span>
    </nav>
</header>

<?php if (! (request()->routeIs('home'))): ?>
    <a href="<?php echo e(route('home')); ?>" class="mini" style="display:inline-block;margin:24px clamp(20px,5vw,72px) 0;padding:10px 18px;font-size:14px;text-decoration:none" data-testid="back-to-home">← <?php echo e(__('Back to home')); ?></a>
<?php endif; ?>

<?php if(session('success')): ?>
    <div class="flash ok" data-testid="flash-success"><?php echo e(session('success')); ?></div>
<?php endif; ?>
<?php if(session('error')): ?>
    <div class="flash bad" data-testid="flash-error"><?php echo e(session('error')); ?></div>
<?php endif; ?>

<main><?php echo $__env->yieldContent('content'); ?></main>

<footer class="footer" data-testid="site-footer">
    <div>
        <div class="brand">KH<span>BOOKING</span></div>
        <p><?php echo e(__('Party villa booking across Cambodia.')); ?></p>
    </div>
    <div class="footer-links">
        <a href="<?php echo e(route('villas.index')); ?>"><?php echo e(__('Villas')); ?></a>
        <?php if (! (auth()->user()?->is_admin)): ?>
            <a href="<?php echo e(route('bookings.lookup')); ?>"><?php echo e(__('My booking')); ?></a>
        <?php endif; ?>
        <a href="<?php echo e(route('login')); ?>" data-testid="footer-login-link"><?php echo e(__('Log in')); ?></a>
    </div>
</footer>
</body>
</html>
<?php /**PATH D:\khbooking-0feffa575824bb710be263d5c8c1b711\khbooking\resources\views/layouts/app.blade.php ENDPATH**/ ?>