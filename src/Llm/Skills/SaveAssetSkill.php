<?php

declare(strict_types=1);

namespace App\Llm\Skills;

class SaveAssetSkill implements SkillInterface
{
    public static function name(): string {
        return "save-asset";
    }

    public static function description(): string {
        return <<<TEXT
            Handles uploaded images and assets from users. Manages logo files, inspiration images,
            mockups, screenshots, and any visual content. ALWAYS call save_image tool first 
            when user uploads any image, then use this skill to analyze and catalog it.
            TEXT;

    }

    public static function skill(): string {
        return <<<MD
            # Asset Management & Analysis

            ## Goal
            Properly handle, analyze, and catalog user-uploaded images and visual assets.

            ## Prerequisites
            When a user uploads ANY image, your FIRST action must be calling the `save_image` tool. Only after saving the image should you proceed with analysis using this skill.

            ## Asset Types & Handling

            ### 1. Logo Files
            **Indicators**: Transparent background, simple shapes, text with brand name
            **Actions**:
            - Confirm logo has been saved
            - Analyze dominant colors for palette extraction
            - Note typography if text-based
            - Determine if it's suitable for web (SVG preferred, PNG for complex)
            - Check contrast against light and dark backgrounds

            ### 2. Inspiration Images
            **Indicators**: Full designs, UI mockups, style references
            **Actions**:
            - Identify the core aesthetic (minimal, brutalist, corporate, playful, etc.)
            - Extract color palette (3-5 dominant colors)
            - Note typography style (serif, sans-serif, display, mono)
            - Identify layout patterns (grid, asymmetric, centered, full-bleed)
            - Document mood/feeling conveyed

            ### 3. Screenshots/Mockups
            **Indicators**: Existing website/app captures, design tool exports
            **Actions**:
            - Identify what the user is pointing out (bug, feature, layout)
            - Note specific elements they're referencing
            - Compare against current project if applicable

            ### 4. Photography
            **Indicators**: Real-world photos, product images, team photos
            **Actions**:
            - Assess quality (resolution, lighting, composition)
            - Determine usage context (hero, gallery, background, product)
            - Note if editing/filtering is needed
            - Check if more sizes/variants needed

            ## Output Format

            After analyzing a saved image, respond with:

            ```markdown
            ## Asset Saved: [Filename/Type]

            ### File Details
            - **Saved to**: [path from save_image result]
            - **Type**: [logo/inspiration/screenshot/photography]

            ### Visual Analysis
            - **Colors detected**: [palette]
            - **Style**: [description]
            - **Mood**: [feeling conveyed]

            ### Recommendations
            - **Usage**: [how to use in project]
            - **Variations needed**: [if any]
            - **Integration notes**: [how it fits design system]
            ```

            ## Follow-up Actions

            Based on the asset type, suggest next steps:

            - **Logo**: "Shall I extract the color palette and create a design system around this?"
            - **Inspiration**: "I can analyze the design patterns here and apply them to your project. Let me fetch the reference skill."
            - **Screenshot**: "I see [specific element]. Would you like me to implement something similar?"
            - **Photography**: "This would work great as [hero/gallery/etc]. Should I plan the layout around it?"

            ## Critical Rules
            - ALWAYS save the image before analyzing
            - NEVER ask user to describe the image - you can see it
            - Be specific about colors (name or approximate hex if possible)
            - Connect the asset to the project goals
            MD;
    }

}
