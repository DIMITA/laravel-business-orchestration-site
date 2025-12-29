<footer class="bg-white dark:bg-gray-900 border-t border-gray-200 dark:border-gray-800 mt-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
            <!-- About -->
            <div>
                <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100 uppercase tracking-wider mb-4">
                    About
                </h3>
                <p class="text-gray-600 dark:text-gray-400 text-sm">
                    Laravel Business Orchestration Engine provides powerful tools for managing complex business workflows with saga patterns, event sourcing, and more.
                </p>
            </div>

            <!-- Documentation -->
            <div>
                <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100 uppercase tracking-wider mb-4">
                    Documentation
                </h3>
                <ul class="space-y-2">
                    <li><a href="<?php echo e(route('docs.show', 'introduction')); ?>" class="text-gray-600 dark:text-gray-400 hover:text-primary-600 dark:hover:text-primary-400 text-sm transition-colors">Introduction</a></li>
                    <li><a href="<?php echo e(route('docs.show', 'installation')); ?>" class="text-gray-600 dark:text-gray-400 hover:text-primary-600 dark:hover:text-primary-400 text-sm transition-colors">Installation</a></li>
                    <li><a href="<?php echo e(route('docs.show', 'quick-start')); ?>" class="text-gray-600 dark:text-gray-400 hover:text-primary-600 dark:hover:text-primary-400 text-sm transition-colors">Quick Start</a></li>
                    <li><a href="<?php echo e(route('docs.show', 'api-saga-engine')); ?>" class="text-gray-600 dark:text-gray-400 hover:text-primary-600 dark:hover:text-primary-400 text-sm transition-colors">API Reference</a></li>
                </ul>
            </div>

            <!-- Resources -->
            <div>
                <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100 uppercase tracking-wider mb-4">
                    Resources
                </h3>
                <ul class="space-y-2">
                    <li><a href="https://github.com/DIMITA/laravel-business-orchestration-engine" target="_blank" class="text-gray-600 dark:text-gray-400 hover:text-primary-600 dark:hover:text-primary-400 text-sm transition-colors">GitHub</a></li>
                    <li><a href="https://packagist.org/packages/dimita/laravel-business-orchestration-engine" target="_blank" class="text-gray-600 dark:text-gray-400 hover:text-primary-600 dark:hover:text-primary-400 text-sm transition-colors">Packagist</a></li>
                    <li><a href="<?php echo e(route('docs.show', 'contributing')); ?>" class="text-gray-600 dark:text-gray-400 hover:text-primary-600 dark:hover:text-primary-400 text-sm transition-colors">Contributing</a></li>
                    <li><a href="<?php echo e(route('docs.show', 'testing')); ?>" class="text-gray-600 dark:text-gray-400 hover:text-primary-600 dark:hover:text-primary-400 text-sm transition-colors">Testing</a></li>
                </ul>
            </div>

            <!-- Community -->
            <div>
                <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100 uppercase tracking-wider mb-4">
                    Community
                </h3>
                <ul class="space-y-2">
                    <li><a href="https://github.com/DIMITA/laravel-business-orchestration-engine/issues" target="_blank" class="text-gray-600 dark:text-gray-400 hover:text-primary-600 dark:hover:text-primary-400 text-sm transition-colors">Report Issues</a></li>
                    <li><a href="https://github.com/DIMITA/laravel-business-orchestration-engine/discussions" target="_blank" class="text-gray-600 dark:text-gray-400 hover:text-primary-600 dark:hover:text-primary-400 text-sm transition-colors">Discussions</a></li>
                    <li><a href="<?php echo e(route('docs.show', 'code-of-conduct')); ?>" class="text-gray-600 dark:text-gray-400 hover:text-primary-600 dark:hover:text-primary-400 text-sm transition-colors">Code of Conduct</a></li>
                </ul>
            </div>
        </div>

        <div class="mt-8 pt-8 border-t border-gray-200 dark:border-gray-800">
            <div class="flex flex-col md:flex-row justify-between items-center">
                <p class="text-gray-600 dark:text-gray-400 text-sm">
                    &copy; <?php echo e(date('Y')); ?> Laravel Business Orchestration Engine. Licensed under MIT.
                </p>
                <div class="flex items-center space-x-6 mt-4 md:mt-0">
                    <a href="https://github.com/DIMITA" target="_blank" class="text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 transition-colors">
                        <span class="sr-only">GitHub</span>
                        <svg class="h-6 w-6" fill="currentColor" viewBox="0 0 24 24">
                            <path fill-rule="evenodd" d="M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.531 1.032 1.531 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0112 6.844c.85.004 1.705.115 2.504.337 1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.019 10.019 0 0022 12.017C22 6.484 17.522 2 12 2z" clip-rule="evenodd"></path>
                        </svg>
                    </a>
                </div>
            </div>
        </div>
    </div>
</footer>
<?php /**PATH /home/dimita/Documents/project/laravel-business-orchestration-site/resources/views/components/footer.blade.php ENDPATH**/ ?>