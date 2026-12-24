<?php $__env->startSection('title', __('Log in')); ?>

<?php $__env->startSection('content'); ?>
<section class="section top narrow">
    <span class="eyebrow"><?php echo e(__('Welcome back')); ?></span>
    <h1 class="page-title"><?php echo e(__('Log in')); ?></h1>
    <form method="POST" action="<?php echo e(route('login')); ?>" class="panel flat" data-testid="login-form">
        <?php echo csrf_field(); ?>
        <?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="errors" data-testid="login-error"><p><?php echo e($message); ?></p></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        <label><?php echo e(__('Email')); ?><input type="email" name="email" value="<?php echo e(old('email')); ?>" required autofocus data-testid="login-email"></label>
        <label><?php echo e(__('Password')); ?><input type="password" name="password" required data-testid="login-password"></label>
        <button class="btn full" data-testid="login-submit"><?php echo e(__('Log in')); ?></button>
        <p class="hint"><?php echo e(__('New here?')); ?> <a href="<?php echo e(route('register')); ?>" class="more" data-testid="login-register-link"><?php echo e(__('Create account')); ?></a></p>
    </form>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\khbooking-0feffa575824bb710be263d5c8c1b711\khbooking\resources\views/auth/login.blade.php ENDPATH**/ ?>