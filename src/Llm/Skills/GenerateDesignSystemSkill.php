<?php

declare(strict_types=1);

namespace App\Llm\Skills;

class GenerateDesignSystemSkill implements SkillInterface
{
    public static function name(): string {
        return "generate-design-system";
    }

    public static function description(): string {
        return <<<TEXT
            Creates a comprehensive design system based on the project brief, logo colors,
            and inspiration references. Defines colors, typography, spacing, and components.
            Use during the Strategy phase after brief is confirmed.
            TEXT;

    }

    public static function skill(): string {
        return <<<MD
            # Design System Generation

            ## Goal
            Create a comprehensive, documented design system that ensures consistency across all project components.

            ## Prerequisites
            - Completed and confirmed `brief.md`
            - Saved logo and brand assets (if available)
            - Any fetched reference websites for inspiration

            ## Design System Components

            ### 1. Color Palette

            Define these color roles:

            ```
            Primary:       #______ (main brand color, used for CTAs, key elements)
            Secondary:     #______ (supporting color, accents)
            Background:    #______ (main page background)
            Surface:       #______ (cards, elevated elements)
            Text Primary:  #______ (headings, important text)
            Text Secondary:#______ (body text, descriptions)
            Accent:        #______ (highlights, links, focus states)
            Success:       #______ (positive states)
            Warning:       #______ (caution states)
            Error:         #______ (error states)
            ```

            ### 2. Typography Scale

            Define font stack and sizes:

            ```
            Font Family:   [Google Font or system stack]
            
            H1:            ____px / ____rem, weight: ____, line-height: ____
            H2:            ____px / ____rem, weight: ____, line-height: ____
            H3:            ____px / ____rem, weight: ____, line-height: ____
            Body:          ____px / ____rem, weight: ____, line-height: ____
            Small:         ____px / ____rem, weight: ____, line-height: ____
            ```

            ### 3. Spacing Scale

            Define consistent spacing:

            ```
            xs:  ____px / ____rem (tight gaps, icon padding)
            sm:  ____px / ____rem (component internal padding)
            md:  ____px / ____rem (related elements)
            lg:  ____px / ____rem (sections within a page)
            xl:  ____px / ____rem (major sections)
            2xl: ____px / ____rem (page-level spacing)
            ```

            ### 4. Border Radius

            ```
            Small:   ____px (buttons, inputs)
            Medium:  ____px (cards, containers)
            Large:   ____px (modals, featured sections)
            Full:    9999px (pills, avatars)
            ```

            ### 5. Shadows

            ```
            sm:   ____ (subtle elevation)
            md:   ____ (cards, dropdowns)
            lg:   ____ (modals, popovers)
            glow: ____ (accent glows, focus states)
            ```

            ### 6. Breakpoints

            ```
            sm:  ____px (mobile landscape)
            md:  ____px (tablet)
            lg:  ____px (desktop)
            xl:  ____px (large screens)
            ```

            ## Output Format

            Create a `design-system.md` file:

            ```markdown
            # Design System: [Project Name]

            ## Colors

            | Token | Hex | Usage |
            |-------|-----|-------|
            | primary | #______ | CTAs, links, accents |
            | ... | ... | ... |

            ## Typography

            ### Font Stack
            ```css
            font-family: '____', sans-serif;
            ```

            ### Type Scale
            [Table or list of sizes]

            ## Spacing
            [Spacing scale documentation]

            ## Components

            ### Button (Primary)
            - Background: `primary`
            - Text: `white`
            - Padding: `sm` vertical, `md` horizontal
            - Border-radius: `small`

            ### Card
            - Background: `surface`
            - Padding: `md`
            - Border-radius: `medium`
            - Shadow: `md`

            ### Input
            [Specifications...]

            ## Usage Notes
            - Always use tokens, never hardcode values
            - Maintain contrast ratios (WCAG AA minimum)
            - Test components in both light and dark modes (if applicable)
            ```

            ## Validation Checklist

            Before finalizing:
            - [ ] Colors match brand/logo
            - [ ] Typography is readable at all sizes
            - [ ] Spacing feels balanced
            - [ ] Shadows are consistent
            - [ ] All brief requirements are addressed
            MD;
    }

}
