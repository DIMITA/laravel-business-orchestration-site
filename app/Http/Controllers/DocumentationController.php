<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\File;
use League\CommonMark\CommonMarkConverter;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\Extension\Table\TableExtension;

class DocumentationController extends Controller
{
    protected CommonMarkConverter $converter;

    public function __construct()
    {
        $environment = new Environment([
            'html_input' => 'allow',
            'allow_unsafe_links' => false,
        ]);

        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new GithubFlavoredMarkdownExtension());
        $environment->addExtension(new TableExtension());

        $this->converter = new CommonMarkConverter([], $environment);
    }

    public function home()
    {
        return view('home');
    }

    public function index()
    {
        return redirect()->route('docs.show', ['slug' => 'introduction']);
    }

    public function show(string $slug)
    {
        $contentPath = resource_path("content/docs/{$slug}.md");

        if (!File::exists($contentPath)) {
            abort(404, 'Documentation page not found');
        }

        $markdown = File::get($contentPath);
        $html = $this->converter->convert($markdown)->getContent();

        $navigation = config('documentation.navigation');
        $currentPage = $this->findCurrentPage($navigation, $slug);

        $previousPage = $this->findAdjacentPage($navigation, $slug, 'previous');
        $nextPage = $this->findAdjacentPage($navigation, $slug, 'next');

        return view('docs.show', [
            'content' => $html,
            'title' => $currentPage['title'] ?? 'Documentation',
            'slug' => $slug,
            'previousPage' => $previousPage,
            'nextPage' => $nextPage,
        ]);
    }

    public function search()
    {
        $query = request('q', '');
        $results = [];

        if (strlen($query) >= 2) {
            $contentPath = resource_path('content/docs');
            $files = File::glob($contentPath . '/*.md');

            foreach ($files as $file) {
                $content = File::get($file);
                $slug = basename($file, '.md');

                if (stripos($content, $query) !== false) {
                    preg_match('/^#\s+(.+)$/m', $content, $matches);
                    $title = $matches[1] ?? ucwords(str_replace('-', ' ', $slug));

                    $lines = explode("\n", $content);
                    $excerpt = '';

                    foreach ($lines as $line) {
                        if (stripos($line, $query) !== false) {
                            $excerpt = substr($line, 0, 200);
                            break;
                        }
                    }

                    $results[] = [
                        'title' => $title,
                        'slug' => $slug,
                        'excerpt' => $excerpt,
                    ];
                }
            }
        }

        return response()->json($results);
    }

    protected function findCurrentPage(array $navigation, string $slug): ?array
    {
        foreach ($navigation as $section) {
            foreach ($section['pages'] as $page) {
                if ($page['slug'] === $slug) {
                    return $page;
                }
            }
        }

        return null;
    }

    protected function findAdjacentPage(array $navigation, string $currentSlug, string $direction): ?array
    {
        $allPages = [];

        foreach ($navigation as $section) {
            foreach ($section['pages'] as $page) {
                $allPages[] = $page;
            }
        }

        $currentIndex = array_search($currentSlug, array_column($allPages, 'slug'));

        if ($currentIndex === false) {
            return null;
        }

        if ($direction === 'previous' && $currentIndex > 0) {
            return $allPages[$currentIndex - 1];
        }

        if ($direction === 'next' && $currentIndex < count($allPages) - 1) {
            return $allPages[$currentIndex + 1];
        }

        return null;
    }
}
