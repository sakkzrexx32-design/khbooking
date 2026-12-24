<a href="<?php echo e(route('villas.show', $villa)); ?>" class="card" data-testid="villa-card-<?php echo e($villa->slug); ?>">
    <div class="card-img"><?php if($villa->cover()): ?><img src="<?php echo e($villa->cover()); ?>" alt="<?php echo e($villa->displayName()); ?>" loading="lazy"><?php endif; ?></div>
    <div class="card-body">
        <span class="eyebrow"><?php echo e($villa->location); ?></span>
        <h3><?php echo e($villa->displayName()); ?></h3>
        <p class="meta"><?php echo e(__('Up to :guests guests · :bedrooms bedrooms', ['guests' => $villa->max_guests, 'bedrooms' => $villa->bedrooms])); ?></p>
        <p class="price"><strong><?php echo e(\App\Models\Booking::money($villa->price_per_night)); ?></strong> <?php echo e(__('/ night')); ?></p>
    </div>
</a>
<?php /**PATH D:\khbooking-0feffa575824bb710be263d5c8c1b711\khbooking\resources\views/partials/villa-card.blade.php ENDPATH**/ ?>