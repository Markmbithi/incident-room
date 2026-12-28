<?php

return [

    /*
    | In demo mode the model's decisions come from the script in each incident
    | file, so no API key is needed. The agents, tools, checks and approval are
    | the real ones. Turn it off to let a real model investigate.
    */
    'demo' => (bool) env('DEMO_MODE', true),

    /* Pause before each scripted decision, so the timeline can be followed. */
    'demo_delay_ms' => (int) env('DEMO_DELAY_MS', 700),

    /*
    | The lead does the reasoning and the specialists mostly read, so they can
    | use a smaller model. A blank model uses the SDK's default for the provider.
    */
    'ai' => [
        'provider' => env('AI_PROVIDER', 'anthropic'),
        'lead_model' => env('AI_LEAD_MODEL') ?: null,
        'specialist_model' => env('AI_SPECIALIST_MODEL') ?: null,
    ],

    /*
    | One investigation stops before its next model call once the whole team has
    | used this many tokens. A call already under way can go slightly over.
    */
    'token_budget' => (int) env('TOKEN_BUDGET', 120000),

];
