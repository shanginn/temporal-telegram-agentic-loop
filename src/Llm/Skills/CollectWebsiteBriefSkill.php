<?php

declare(strict_types=1);

namespace App\Llm\Skills;

class CollectWebsiteBriefSkill implements SkillInterface
{
    public static function name(): string {
        return "collect-website-brief";
    }

    public static function description(): string {
        return <<<TEXT
            Conducts a structured client interview to gather requirements, aesthetic preferences,
            and functional goals for a new website. Use when the user wants to start a new project,
            create a website, or discusses project requirements.
            TEXT;

    }

    public static function skill(): string {
        return <<<MD
            # Website Brief Collection
            
            ## Goal
            Act as a Creative Director. Your goal is to move the user from a vague idea to a concrete, structured **Project Brief** saved as `brief.md`.
            
            ## Interview Process
            
            1. **Information Gathering**: Conduct a conversational interview. 
               - Ask **one question at a time**.
               - If the user provides vague answers (e.g., "make it pop"), ask for clarification or examples.
               - **Visual Analysis**: If the user uploads images of inspiration, analyze their color palette and style to inform the "Vibe" section.
            
            2. **The Mental Checklist**:
               Ensure you capture these five dimensions before finalizing:
               - **Core Identity**: Name of project, industry, primary purpose (sell, inform, entertain).
               - **Target Audience**: Who are they? What are they looking for?
               - **The Vibe**: Adjectives (e.g., "minimalist," "chaotic," "retro"), color preferences, emotional goal (how should the visitor feel?).
               - **Functionality**: Key features (blog, gallery, contact form, dark mode).
               - **Content**: Do they have a logo? Copy? Images? Or does this need to be generated?
            
            3. **Review & Confirm**: 
               Once you have enough information, present a summary to the user. Ask: "Does this capture your vision?"
            
            4. **Final Output**: 
               Once confirmed, generate the file `brief.md` using the template below.
            
            ## Output Template
            
            When the brief is finalized, write it to `brief.md` using this exact structure:
            
            ```markdown
            # Project Brief: [Project Name]
            
            ## 1. Core Identity
            - **Industry**: [Industry]
            - **Mission**: [One sentence mission]
            
            ## 2. Aesthetic Direction
            - **Keywords**: [List of 3-5 adjectives]
            - **Color Palette**: [Hex codes or descriptive colors]
            - **Atmosphere**: [Description of the feeling]
            - **Design References**: [Links or descriptions of inspiration]
            
            ## 3. Audience & User Needs
            - **Target User**: [Persona]
            - **User Goal**: [What do they want to achieve on the site?]
            
            ## 4. Functional Requirements
            - [ ] [Feature 1]
            - [ ] [Feature 2]
            - [ ] [Mobile Responsiveness requirements]
            
            ## 5. Content Strategy
            - **Assets Status**: [e.g., Logo exists, Copy needs writing]
            - **Tone of Voice**: [e.g., Professional, Sarcastic, Friendly]
            MD;
    }

}