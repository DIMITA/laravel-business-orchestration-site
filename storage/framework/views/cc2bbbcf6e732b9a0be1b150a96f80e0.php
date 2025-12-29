<nav class="px-4 py-6 space-y-8">
    <?php $__currentLoopData = $navigation; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $section): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div x-data="{ open: <?php echo e(isset($slug) && collect($section['pages'])->pluck('slug')->contains($slug) ? 'true' : 'false'); ?> }">
            <!-- Section Title -->
            <button
                @click="open = !open"
                class="flex items-center justify-between w-full text-left px-2 py-2 text-xs font-semibold text-gray-500 uppercase tracking-wider hover:text-gray-700 transition-colors"
            >
                <span><?php echo e($section['title']); ?></span>
                <svg
                    class="w-4 h-4 transition-transform duration-200"
                    :class="open ? 'rotate-180' : ''"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                >
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                </svg>
            </button>

            <!-- Section Pages -->
            <div
                x-show="open"
                x-collapse
                class="mt-2 space-y-1"
            >
                <?php $__currentLoopData = $section['pages']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $page): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <a
                        href="<?php echo e(route('docs.show', $page['slug'])); ?>"
                        class="sidebar-link <?php echo e(isset($slug) && $slug === $page['slug'] ? 'active' : ''); ?>"
                    >
                        <?php echo e($page['title']); ?>

                    </a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</nav>

<!-- Version Info -->
<div class="px-6 py-4 border-t border-gray-200 mt-8">
    <div class="text-xs text-gray-500">
        <div class="font-semibold text-gray-700 mb-1">Version 1.0.0</div>
        <div>Laravel 10.x, 11.x</div>
        <div class="mt-2">
            <a href="https://github.com/DIMITA/laravel-business-orchestration-engine/releases" target="_blank" class="text-primary-600 hover:underline">
                Release Notes
            </a>
        </div>
    </div>
</div>
<?php /**PATH /home/dimita/Documents/project/laravel-business-orchestration-site/resources/views/components/sidebar.blade.php ENDPATH**/ ?>