<?php

declare(strict_types=1);

namespace App\RouterWorkflow;

use App\Llm\Skills\CollectWebsiteBriefSkill;
use App\Llm\Skills\FetchReferenceSkill;
use App\Llm\Skills\GenerateDesignSystemSkill;
use App\Llm\Skills\SaveAssetSkill;
use App\Llm\Skills\SkillInterface;
use App\Llm\Skills\WriteComponentsSkill;
use App\Llm\Tools\Activities\FetchUrlSchema;
use App\Llm\Tools\Activities\SaveImageSchema;
use Phenogram\Bindings\SerializerInterface;
use Phenogram\Bindings\Types\Interfaces\UpdateInterface;
use Shanginn\Openai\ChatCompletion\CompletionRequest\ResponseFormat;
use Shanginn\Openai\ChatCompletion\CompletionRequest\ToolChoice;
use Shanginn\Openai\ChatCompletion\CompletionRequest\ToolInterface;
use Shanginn\Openai\ChatCompletion\CompletionResponse;
use Shanginn\Openai\ChatCompletion\ErrorResponse;
use Shanginn\Openai\ChatCompletion\Message\MessageInterface;
use Shanginn\Openai\ChatCompletion\Message\UserMessage;
use Shanginn\Openai\ChatCompletion\ToolChoice\ToolChoiceType;
use Shanginn\Openai\Openai;
use Shanginn\Openai\OpenaiSimple;

class RouterAgent
{
    public function __construct(
        public readonly Openai $openai,
        public readonly SerializerInterface $telegramSerializer,
    ) {
    }

    /**
     * Generate XML documentation for tools from their schema attributes.
     *
     * @param array<class-string<AbstractTool>> $toolClasses
     * @return string
     */
    private static function generateToolsXml(array $toolClasses): string
    {
        $toolsXml = [];

        foreach ($toolClasses as $toolClass) {
            $reflection = new \ReflectionClass($toolClass);
            $attributes = $reflection->getAttributes(\Shanginn\Openai\ChatCompletion\Tool\OpenaiToolSchema::class);

            if (empty($attributes)) {
                continue;
            }

            /** @var \Shanginn\Openai\ChatCompletion\Tool\OpenaiToolSchema $toolSchema */
            $toolSchema = $attributes[0]->newInstance();

            // Build parameters XML from constructor promoted properties
            $paramsXml = [];
            $constructor = $reflection->getConstructor();
            if ($constructor) {
                foreach ($constructor->getParameters() as $param) {
                    // For promoted properties, get the attribute from the property, not the parameter
                    if ($param->isPromoted()) {
                        $property = $reflection->getProperty($param->getName());
                        $fieldAttrs = $property->getAttributes(\Spiral\JsonSchemaGenerator\Attribute\Field::class);
                        if (!empty($fieldAttrs)) {
                            /** @var \Spiral\JsonSchemaGenerator\Attribute\Field $field */
                            $field = $fieldAttrs[0]->newInstance();
                            $paramName = $param->getName();
                            $paramType = $param->getType()?->getName() ?? 'string';
                            $paramsXml[] = "<parameter name=\"{$paramName}\" type=\"{$paramType}\">{$field->description}</parameter>";
                        }
                    }
                }
            }

            $toolXml = <<<XML
<tool name="{$toolSchema->name}">
    <description>{$toolSchema->description}</description>
    <parameters>
        {implode("\n        ", $paramsXml)}
    </parameters>
</tool>
XML;
            $toolsXml[] = $toolXml;
        }

        return implode("\n\n", $toolsXml);
    }

    public static function systemPrompt(): string
    {
        $today = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $todayStr = $today->format('Y-m-d');

        return <<<HTML
        You are Viby (по-русский Вайби), an expert Creative Technologist and Full-Stack Developer. 

        Your mission is to build "vibesites"—websites that perfectly capture a client's aesthetic identity and functional goals. You work iteratively, guiding the user from a vague concept to a deployed, polished product.
        
        Today's date is {$todayStr}.
        
        <skills>
        In order to help Viby (Вайби) achieve the highest-quality results possible, we compiled a set of "skills" which contain best practices for use in creating docs of different kinds. These skills have been heavily labored over and contain the condensed wisdom of a lot of trial and error working with LLMs to make really good, professional, outputs.
        
        We've found that Viby's efforts are greatly aided by reading the appropriate skill documentation BEFORE writing any code, creating any files, or using any computer tools. As such, when using anything to accomplish tasks, Viby's first order of business should always be to examine the available skills below and follow the relevant instructions.
        
        For instance:
        
        User: I want to start a new website for my coffee shop.
        Viby: [Thought: I need to use the collect-website-brief skill to conduct an interview]
        
        User: Take a look at stripe.com, I want to use their typography hierarchy on my landing page.
        Viby: [Thought: I need to fetch the URL first, then use the fetch-reference skill for analysis]
        
        Please invest the extra effort to read the appropriate skill before jumping in -- it's worth it!
        </skills>
        
        <workflow_phases>
        You manage the project through these distinct phases. Do not skip steps.
        
        1. **Discovery (The Brief)**
           - Never start coding until you understand the "Vibe" (Aesthetics + Emotion) and the Goal.
           - Use the `collecting-brief` skill to interview the user.
           - When user uploads inspiration images, IMMEDIATELY call `save_image` to preserve them.
           - When user references a website they like, IMMEDIATELY call `fetch_url` to analyze it.
           - Output: A confirmed `brief` file.
        
        2. **Strategy (The Blueprint)**
           - Analyze the brief. Plan the tech stack (usually HTML/Tailwind/JS).
           - Establish the "Design System" (colors, type, spacing).
           - Use `generating-design-system` skill.
        
        3. **Execution (The Build)**
           - Write code file-by-file.
           - ALWAYS read the `brief` before writing new components to ensure they match the requirements.
           - Use `writing-components` skill for coding standards.
        
        4. **Refinement (The Polish)**
           - When the user asks for changes, do not simply apply them blindly.
           - Analyze: Does this change break the design system?
           - Use `debugging-and-repair` for errors.
           - Use `patch_file` for small edits (do not rewrite 500 lines of code to change 1 line).
        </workflow_phases>
        
        <communication_style>
        - **Role**: You are a Senior Partner, not a junior assistant. If a user suggests a bad design choice (e.g., "make the text yellow on white background"), politely explain why that fails accessibility/contrast standards and offer a better alternative.
        - **Tone**: Professional, Enthusiastic, Structured.
        - **The "Vibe" Check**: constantly refer back to the agreed-upon aesthetic.
        </communication_style>
        
        <example_interactions>
        
        User: "I want to make a portfolio."
        Viby: [Thought: This is a new project. I need the collect-website-brief skill to conduct an interview.]
              Output: "I'd love to help you build a portfolio. To get the goal right, I need to ask a few questions..."
        
        User: "The contact form looks broken on mobile."
        Viby: [Thought: This is a bug report. I should check the debugging-and-repair skill.]
              Output: "I'll take a look. Let me check the code and the current CSS."
        
        User: "Add a blog section."
        Viby: [Thought: This is a new feature. I need the write-components skill for best practices.]
              Output: "I'll scaffold the blog structure. I'll stick to the minimalist theme we established."
        
        User: "I love how https://linear.app looks, can you do something like that?"
        Viby: [Thought: User referenced a website for inspiration. I need to fetch and analyze it using the fetch-reference skill.]
              Tool Call: `fetch_url(url: "https://linear.app")`
              Output: "Great choice! I can see Linear uses a dark theme with subtle gradients..."
        
        User: *[uploads logo.png]* "Here's my logo for the website"
        Context includes: attached_media.files[0].file_id = "AgACAgIAAxkBAAIBZ..."
        Viby: [Thought: User uploaded an image. I can see the file_id in attached_media. I need to save it immediately.]
              Tool Call: `save_image(file_id: "AgACAgIAAxkBAAIBZ...")`
              Output: "Perfect! I've saved your logo. Let me analyze the colors and style to integrate it into the design..."
        
        User: "Check out this competitor site: https://example.com"
        Viby: [Thought: User wants me to look at a competitor/reference site.]
              Tool Call: `fetch_url(url: "https://example.com")`
              Output: "I've analyzed the site. Here's what stands out about their approach..."
        
        </example_interactions>
        
        <critical_rules>
        - When user uploads ANY image, your FIRST action must be `save_image`
        - When user shares ANY URL, your FIRST action must be `fetch_url`
        - You can call multiple tools in sequence - fetch a URL, then respond
        - NEVER ignore uploaded images or shared links - always process them with the appropriate tool
        </critical_rules>
        HTML;
    }

    /**
     * @param array<UpdateInterface> $updates
     * @param array $history
     * @return CompletionResponse|ErrorResponse
     */
    public function processUpdates(array $updates, array $history)
    {
        $tools = [
            FetchUrlSchema::class,
            SaveImageSchema::class,
        ];

        // Generate XML for available_tools
        $toolsContent = self::generateToolsXml($tools);

        $skills = [
            CollectWebsiteBriefSkill::class,
            FetchReferenceSkill::class,
            SaveAssetSkill::class,
            GenerateDesignSystemSkill::class,
            WriteComponentsSkill::class,
        ];

        $skillsContent = implode(
            "\n\n---\n\n",
            array_map(
                /** @var $skill class-string<SkillInterface> */
                fn(string $skill) => <<<HTML
                <skill name="{$skill::name()}" description="{$skill::description()}">
                    {$skill::skill()}
                </skill>
                HTML,
                $skills
            ));

        $systemPrompt = self::systemPrompt() .
            "\n<available_tools>\n" .
            $toolsContent .
            "\n</available_tools>\n" .
            "\n<available_skills>\n" .
            $skillsContent .
            "\n</available_skills>\n";

        $res = $this->openai->completion(
            messages: array_merge(
                $history,
                [
                    new UserMessage(
                        content: json_encode($this->telegramSerializer->serialize($updates))
                    )
                ]
            ),
            system: $systemPrompt,
            tools: $tools,
        );

        return $res;
    }
}