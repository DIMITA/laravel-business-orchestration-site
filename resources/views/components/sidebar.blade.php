<nav class="px-4 py-6 space-y-8">
    @foreach($navigation as $index => $section)
        <div x-data="{ open: {{ isset($slug) && collect($section['pages'])->pluck('slug')->contains($slug) ? 'true' : 'false' }} }">
            <!-- Section Title -->
            <button
                @click="open = !open"
                class="flex items-center justify-between w-full text-left px-2 py-2 text-xs font-semibold text-gray-500 uppercase tracking-wider hover:text-gray-700 transition-colors"
            >
                <span>{{ $section['title'] }}</span>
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
                @foreach($section['pages'] as $page)
                    <a
                        href="{{ route('docs.show', $page['slug']) }}"
                        class="sidebar-link {{ isset($slug) && $slug === $page['slug'] ? 'active' : '' }}"
                    >
                        {{ $page['title'] }}
                    </a>
                @endforeach
            </div>
        </div>
    @endforeach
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
