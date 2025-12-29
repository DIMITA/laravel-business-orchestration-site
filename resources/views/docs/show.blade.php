@extends('layouts.docs')

@section('title', $title)

@section('content')
<div class="prose-custom">
    {!! $content !!}
</div>

<!-- Page Navigation -->
@if($previousPage || $nextPage)
<div class="mt-16 pt-8 border-t border-gray-200">
    <div class="flex justify-between items-center">
        @if($previousPage)
        <a href="{{ route('docs.show', $previousPage['slug']) }}" class="flex items-center text-primary-600 hover:text-primary-700 font-medium">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
            </svg>
            <div>
                <div class="text-xs text-gray-500 uppercase tracking-wide">Previous</div>
                <div>{{ $previousPage['title'] }}</div>
            </div>
        </a>
        @else
        <div></div>
        @endif

        @if($nextPage)
        <a href="{{ route('docs.show', $nextPage['slug']) }}" class="flex items-center text-primary-600 hover:text-primary-700 font-medium text-right">
            <div>
                <div class="text-xs text-gray-500 uppercase tracking-wide">Next</div>
                <div>{{ $nextPage['title'] }}</div>
            </div>
            <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
            </svg>
        </a>
        @else
        <div></div>
        @endif
    </div>
</div>
@endif

<!-- Edit on GitHub -->
<div class="mt-8 pt-8 border-t border-gray-200">
    <a href="https://github.com/DIMITA/laravel-business-orchestration-site/edit/master/resources/content/docs/{{ $slug }}.md" target="_blank" class="inline-flex items-center text-gray-600 hover:text-gray-900">
        <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 24 24">
            <path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"></path>
            <path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"></path>
        </svg>
        Edit this page on GitHub
    </a>
</div>
@endsection
