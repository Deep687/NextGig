<?php

return [
    /*
    | Which AiProvider implementation to use: "groq", "gemini" or "fake" (tests / local without a key).
    */
    'provider' => env('AI_PROVIDER', env('GROQ_API_KEY') ? 'groq' : 'gemini'),

    /*
    | Per-user limits on AI calls (resume parsing, match explanations, JD drafts, chat).
    */
    'per_minute' => (int) env('AI_PER_MINUTE', 10),
    'daily_cap' => (int) env('AI_DAILY_CAP', 50),
];
