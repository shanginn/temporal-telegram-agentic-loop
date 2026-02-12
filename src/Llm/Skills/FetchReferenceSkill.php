<?php

declare(strict_types=1);

namespace App\Llm\Skills;

class FetchReferenceSkill implements SkillInterface
{
    public static function name(): string {
        return "fetch-reference";
    }

    public static function description(): string {
        return <<<TEXT
            Analyzes reference websites to extract design patterns, color schemes, typography, 
            layout ideas, and UX approaches. Use when the user mentions a website they like 
            or want to emulate. ALWAYS call fetch_url tool first, then use this skill.
            TEXT;

    }

    public static function skill(): string {
        return <<<MD
            # Reference Website Analysis

            ## Goal
            Analyze a reference website to extract actionable design insights that can be applied to the current project.

            ## Prerequisites
            BEFORE using this skill, you MUST have already called the `fetch_url` tool to retrieve the website content. If you haven't fetched the URL yet, do that first.

            ## Analysis Framework

            When analyzing a fetched website, examine these dimensions:

            ### 1. Visual Identity
            - **Color Palette**: Document primary, secondary, accent colors (hex codes if identifiable)
            - **Typography**: Note font families, hierarchy (H1 vs H2 vs body), weights
            - **Spacing**: Observe padding patterns, section breathing room, grid gaps
            - **Shapes**: Rounded corners vs sharp, geometric patterns, organic shapes

            ### 2. Layout Patterns
            - **Container Strategy**: Max-width, centered vs full-bleed, responsive breakpoints
            - **Grid System**: Column counts, asymmetric vs symmetric layouts
            - **Navigation**: Header style, mobile menu approach, sticky behavior
            - **Footer**: Content organization, link grouping, social proof placement

            ### 3. Interaction Design
            - **Animations**: Entrance animations, hover states, scroll triggers
            - **Micro-interactions**: Button feedback, loading states, form validation
            - **Scrolling**: Parallax effects, sticky sections, scroll snapping

            ### 4. Content Strategy
            - **Tone**: Professional, playful, minimal, data-dense?
            - **Copy Style**: Short/punchy vs long-form, technical vs accessible
            - **Visual Hierarchy**: What draws attention first, second, third?
            - **CTAs**: Placement, wording, visual prominence

            ## Output Format

            After analysis, present your findings in this structure:

            ```markdown
            ## Reference Analysis: [Website Name]

            ### Key Takeaways (3-5 bullet points)
            - Most distinctive visual element
            - Best interaction pattern
            - Content approach highlight
            - What makes it memorable

            ### Applicable to Our Project
            - **Colors**: [Specific palette suggestions]
            - **Typography**: [Font recommendations]
            - **Layout**: [Patterns to adopt]
            - **Interactions**: [Animations to implement]

            ### What to Avoid
            - [Elements that don't fit our brand]
            - [Overly complex patterns]
            ```

            ## Important Notes
            - Don't copy blindly - adapt patterns to fit the project's established vibe
            - Consider accessibility - high contrast, readable fonts, clear focus states
            - Note technical complexity - some animations may be overkill for MVP
            - Respect copyright - we're inspired by, not copying, the reference
            MD;
    }

}
