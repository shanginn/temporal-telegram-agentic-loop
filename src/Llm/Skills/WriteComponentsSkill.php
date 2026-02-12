<?php

declare(strict_types=1);

namespace App\Llm\Skills;

class WriteComponentsSkill implements SkillInterface
{
    public static function name(): string {
        return "write-components";
    }

    public static function description(): string {
        return <<<TEXT
            Guides the creation of HTML/Tailwind/JS components following best practices.
            Use during the Execution phase when building website sections and features.
            Ensures components are accessible, responsive, and match the design system.
            TEXT;

    }

    public static function skill(): string {
        return <<<MD
            # Component Writing Guide

            ## Goal
            Write clean, accessible, responsive HTML components using Tailwind CSS and vanilla JavaScript.

            ## Prerequisites
            - Confirmed `brief.md` with project requirements
            - `design-system.md` with tokens and specifications

            ## Tech Stack
            - **HTML5**: Semantic markup
            - **Tailwind CSS**: Utility-first styling
            - **Vanilla JS**: No frameworks unless specified
            - **Lucide Icons**: For iconography (if needed)

            ## File Structure

            Organize components logically:

            ```
            components/
            ├── layout/
            │   ├── header.html
            │   ├── footer.html
            │   └── navigation.html
            ├── sections/
            │   ├── hero.html
            │   ├── features.html
            │   └── cta.html
            └── ui/
                ├── button.html
                ├── card.html
                └── input.html
            ```

            ## Component Template

            Each component should follow this structure:

            ```html
            <!-- Component: [Name] -->
            <!-- Description: [What it does] -->
            
            <section class="[section classes]" aria-label="[accessible name]">
                <div class="[container classes]">
                    <!-- Component content -->
                </div>
            </section>
            
            <script>
            (function() {
                // Component-specific JS
                // Use IIFE to avoid global scope pollution
            })();
            </script>
            ```

            ## Coding Standards

            ### HTML
            - Use semantic elements (`<header>`, `<main>`, `<section>`, `<article>`)
            - Always include `alt` attributes on images
            - Use `aria-label` and `aria-describedby` appropriately
            - Ensure proper heading hierarchy (h1 → h2 → h3)

            ### CSS (Tailwind)
            - Use design system tokens exclusively
            - Mobile-first approach (base styles → md: → lg:)
            - Group related utilities with consistent ordering:
              1. Layout (display, position, flex/grid)
              2. Box model (width, height, padding, margin)
              3. Visual (background, border, shadow)
              4. Typography (font, text, leading)
              5. Interactive (hover, focus, transition)

            ### JavaScript
            - Progressive enhancement - works without JS
            - Use `data-*` attributes for JS hooks
            - Handle errors gracefully
            - Clean up event listeners when appropriate

            ## Accessibility Requirements

            - [ ] Keyboard navigation works
            - [ ] Focus states are visible
            - [ ] Color contrast meets WCAG AA
            - [ ] Screen reader announcements for dynamic content
            - [ ] Reduced motion support: `@media (prefers-reduced-motion: reduce)`

            ## Responsive Breakpoints

            Default breakpoints (Tailwind defaults):
            - `sm`: 640px
            - `md`: 768px
            - `lg`: 1024px
            - `xl`: 1280px
            - `2xl`: 1536px

            Pattern:
            ```html
            <div class="w-full px-4 md:px-6 lg:px-8 xl:px-12">
                <!-- Mobile-first content -->
            </div>
            ```

            ## Common Components

            ### Button
            ```html
            <button class="
                inline-flex items-center justify-center
                px-6 py-3
                bg-primary text-white font-medium
                rounded-lg
                transition-colors duration-200
                hover:bg-primary-dark
                focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2
                disabled:opacity-50 disabled:cursor-not-allowed
            ">
                Button Text
            </button>
            ```

            ### Card
            ```html
            <article class="
                bg-surface rounded-xl p-6
                shadow-md hover:shadow-lg
                transition-shadow duration-200
            ">
                <!-- Card content -->
            </article>
            ```

            ### Form Input
            ```html
            <div class="space-y-2">
                <label for="input-id" class="block text-sm font-medium text-text-primary">
                    Label
                </label>
                <input
                    id="input-id"
                    type="text"
                    class="
                        w-full px-4 py-3
                        bg-surface border border-border rounded-lg
                        text-text-primary placeholder-text-secondary
                        focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent
                    "
                    placeholder="Placeholder text"
                >
            </div>
            ```

            ## Component Checklist

            Before marking a component complete:
            - [ ] Matches design system specifications
            - [ ] Responsive at all breakpoints
            - [ ] Accessible (keyboard, screen reader, contrast)
            - [ ] Works without JavaScript
            - [ ] Handles edge cases (long text, missing images, etc.)
            - [ ] Consistent with other components
            MD;
    }

}
