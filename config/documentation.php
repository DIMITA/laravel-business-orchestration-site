<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Documentation Navigation Structure
    |--------------------------------------------------------------------------
    |
    | This array defines the structure of the documentation navigation menu.
    | Each section contains pages that will be displayed in the sidebar.
    |
    */

    'navigation' => [
        [
            'title' => 'Getting Started',
            'pages' => [
                ['title' => 'Introduction', 'slug' => 'introduction'],
                ['title' => 'Installation', 'slug' => 'installation'],
                ['title' => 'Configuration', 'slug' => 'configuration'],
                ['title' => 'Quick Start', 'slug' => 'quick-start'],
            ],
        ],
        [
            'title' => 'Core Concepts',
            'pages' => [
                ['title' => 'Architecture Overview', 'slug' => 'architecture-overview'],
                ['title' => 'Engine System', 'slug' => 'engine-system'],
                ['title' => 'Independent vs Combined', 'slug' => 'independent-vs-combined'],
                ['title' => 'Storage Drivers', 'slug' => 'storage-drivers'],
            ],
        ],
        [
            'title' => 'Engines',
            'pages' => [
                ['title' => 'Saga Pattern', 'slug' => 'saga-engine'],
                ['title' => 'Workflow Engine', 'slug' => 'workflow-engine'],
                ['title' => 'Event Sourcing', 'slug' => 'event-sourcing-engine'],
                ['title' => 'Version Engine', 'slug' => 'version-engine'],
                ['title' => 'Rule Engine', 'slug' => 'rule-engine'],
                ['title' => 'Sync Engine', 'slug' => 'sync-engine'],
                ['title' => 'Dependency Engine', 'slug' => 'dependency-engine'],
            ],
        ],
        [
            'title' => 'Advanced Usage',
            'pages' => [
                ['title' => 'Async Processing', 'slug' => 'async-processing'],
                ['title' => 'Error Handling', 'slug' => 'error-handling'],
                ['title' => 'Performance Optimization', 'slug' => 'performance-optimization'],
                ['title' => 'Custom Drivers', 'slug' => 'custom-drivers'],
                ['title' => 'Best Practices', 'slug' => 'best-practices'],
            ],
        ],
        [
            'title' => 'Use Cases',
            'pages' => [
                ['title' => 'E-Commerce Order Processing', 'slug' => 'use-case-ecommerce'],
                ['title' => 'SaaS Subscription Management', 'slug' => 'use-case-saas'],
                ['title' => 'Document Approval Workflow', 'slug' => 'use-case-document-approval'],
                ['title' => 'Multi-Device Sync', 'slug' => 'use-case-multi-device-sync'],
            ],
        ],
        [
            'title' => 'API Reference',
            'pages' => [
                ['title' => 'Saga Engine API', 'slug' => 'api-saga-engine'],
                ['title' => 'Workflow Engine API', 'slug' => 'api-workflow-engine'],
                ['title' => 'Event Sourcing API', 'slug' => 'api-event-sourcing'],
                ['title' => 'Version Engine API', 'slug' => 'api-version-engine'],
                ['title' => 'Rule Engine API', 'slug' => 'api-rule-engine'],
                ['title' => 'Sync Engine API', 'slug' => 'api-sync-engine'],
                ['title' => 'Dependency Engine API', 'slug' => 'api-dependency-engine'],
            ],
        ],
        [
            'title' => 'Contributing',
            'pages' => [
                ['title' => 'Contributing Guide', 'slug' => 'contributing'],
                ['title' => 'Running Tests', 'slug' => 'testing'],
                ['title' => 'Code of Conduct', 'slug' => 'code-of-conduct'],
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Documentation Content Path
    |--------------------------------------------------------------------------
    |
    | This value determines where the Markdown documentation files are stored.
    |
    */

    'content_path' => resource_path('content/docs'),

];
