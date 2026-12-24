<?php $__env->startSection('content'); ?>
<section class="hero" data-testid="hero">
    <img src="https://static.prod-images.emergentagent.com/jobs/5bef6df2-be88-45fb-8542-00adb1dcdfd0/images/1db98585b94749a02d024208b40c122380fb93d6c97dec41d14c7e8f1942381b.jpeg" alt="<?php echo e(__('Party villas in Cambodia')); ?>">
    <div class="hero-text">
        <span class="eyebrow"><?php echo e(__('Cambodia · Private party villas')); ?></span>
        <h1><?php echo e(__('The whole villa.')); ?><br><?php echo e(__('Your whole crew.')); ?></h1>
        <p><?php echo e(__('Pick a villa, choose your dates, send a booking request. We confirm it and the place is yours for the night.')); ?></p>
        <a href="<?php echo e(route('villas.index')); ?>" class="btn" data-testid="hero-browse-button"><?php echo e(__('Browse villas')); ?></a>
    </div>
</section>

<section class="section">
    <div class="section-head">
        <h2><?php echo e(__('Villas to start with')); ?></h2>
        <a href="<?php echo e(route('villas.index')); ?>" class="more" data-testid="see-all-villas-link"><?php echo e(__('See all villas')); ?> →</a>
    </div>
    <div class="grid" data-testid="featured-villas">
        <?php $__empty_1 = true; $__currentLoopData = $villas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $villa): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <?php echo $__env->make('partials.villa-card', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <p class="muted"><?php echo e(__('No villas listed yet.')); ?></p>
        <?php endif; ?>
    </div>
</section>

<section class="section steps" data-testid="how-it-works">
    <div><span>01</span><h3><?php echo e(__('Choose a villa')); ?></h3><p><?php echo e(__('Compare location, guest capacity and nightly price.')); ?></p></div>
    <div><span>02</span><h3><?php echo e(__('Send your dates')); ?></h3><p><?php echo e(__('Fill in the request form. No payment is taken online.')); ?></p></div>
    <div><span>03</span><h3><?php echo e(__('Get confirmed')); ?></h3><p><?php echo e(__('Track your request any time with your booking reference.')); ?></p></div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\khbooking-0feffa575824bb710be263d5c8c1b711\khbooking\resources\views/home.blade.php ENDPATH**/ ?>