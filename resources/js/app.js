import './bootstrap';
import Alpine from 'alpinejs';
import Prism from 'prismjs';

// Import Prism languages
import 'prismjs/components/prism-php';
import 'prismjs/components/prism-bash';
import 'prismjs/components/prism-json';
import 'prismjs/components/prism-javascript';
import 'prismjs/components/prism-sql';

// Import Prism theme
import 'prismjs/themes/prism-tomorrow.css';

window.Alpine = Alpine;

// Dark mode component
Alpine.data('darkMode', () => ({
    dark: localStorage.getItem('darkMode') === 'true' ||
          (!localStorage.getItem('darkMode') && window.matchMedia('(prefers-color-scheme: dark)').matches),

    init() {
        this.updateTheme();
    },

    toggle() {
        this.dark = !this.dark;
        localStorage.setItem('darkMode', this.dark);
        this.updateTheme();
    },

    updateTheme() {
        if (this.dark) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    }
}));

Alpine.data('search', () => ({
    query: '',
    results: [],
    isOpen: false,
    loading: false,

    async performSearch() {
        if (this.query.length < 2) {
            this.results = [];
            this.isOpen = false;
            return;
        }

        this.loading = true;
        this.isOpen = true;

        try {
            const response = await fetch(`/search?q=${encodeURIComponent(this.query)}`);
            this.results = await response.json();
        } catch (error) {
            console.error('Search error:', error);
            this.results = [];
        } finally {
            this.loading = false;
        }
    },

    navigateTo(slug) {
        window.location.href = `/docs/${slug}`;
    },

    closeSearch() {
        setTimeout(() => {
            this.isOpen = false;
        }, 200);
    }
}));

Alpine.data('sidebar', () => ({
    isOpen: false,
    activeSection: null,

    toggle() {
        this.isOpen = !this.isOpen;
    },

    close() {
        this.isOpen = false;
    },

    toggleSection(index) {
        this.activeSection = this.activeSection === index ? null : index;
    }
}));

Alpine.data('codeBlock', () => ({
    copied: false,

    async copyCode(button) {
        const code = button.parentElement.querySelector('code');
        const text = code.textContent;

        try {
            await navigator.clipboard.writeText(text);
            this.copied = true;
            button.textContent = 'Copied!';

            setTimeout(() => {
                this.copied = false;
                button.textContent = 'Copy';
            }, 2000);
        } catch (error) {
            console.error('Failed to copy:', error);
        }
    }
}));

Alpine.start();

// Initialize Prism
document.addEventListener('DOMContentLoaded', () => {
    Prism.highlightAll();

    // Add copy buttons to code blocks
    document.querySelectorAll('pre').forEach((pre) => {
        if (!pre.querySelector('.copy-button')) {
            const button = document.createElement('button');
            button.className = 'copy-button';
            button.textContent = 'Copy';
            button.setAttribute('x-data', 'codeBlock');
            button.setAttribute('@click', 'copyCode($el)');

            const wrapper = document.createElement('div');
            wrapper.className = 'code-block-wrapper';
            pre.parentNode.insertBefore(wrapper, pre);
            wrapper.appendChild(button);
            wrapper.appendChild(pre);
        }
    });

    // Smooth scroll for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
});
