<?php

return [

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key'    => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'esewa' => [
        'merchant_code'   => env('ESEWA_MERCHANT_CODE', 'EPAYTEST'),
        'secret'          => env('ESEWA_SECRET', '8gBm/:&EnhH.1/q'),
        'endpoint'        => env('ESEWA_API_ENDPOINT', 'https://rc-epay.esewa.com.np/api/epay/main/v2/form'),
        'status_endpoint' => env('ESEWA_STATUS_ENDPOINT', 'https://rc-epay.esewa.com.np/api/epay/transaction/status/'),
    ],

    /*
    | AI assistant — any OpenAI-compatible chat-completions API.
    | Free options (set AI_API_KEY to enable; leave empty for built-in offline mode):
    |  - Groq   : AI_BASE_URL=https://api.groq.com/openai/v1   (console.groq.com, free tier)
    |  - Gemini : AI_BASE_URL=https://generativelanguage.googleapis.com/v1beta/openai (aistudio.google.com)
    |  - OpenRouter free models: AI_BASE_URL=https://openrouter.ai/api/v1
    |  - Ollama (local, no key): AI_BASE_URL=http://localhost:11434/v1, AI_API_KEY=ollama
    */
    'ai' => [
        'base_url'     => env('AI_BASE_URL', 'https://api.groq.com/openai/v1'),
        'api_key'      => env('AI_API_KEY'),
        'model'        => env('AI_MODEL', 'llama-3.3-70b-versatile'),
        'vision_model' => env('AI_VISION_MODEL', 'meta-llama/llama-4-scout-17b-16e-instruct'),
        'timeout'      => (int) env('AI_TIMEOUT', 25),
    ],

];
