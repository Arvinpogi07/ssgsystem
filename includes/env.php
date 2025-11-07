<?php
// WARNING: This file contains secrets. Do NOT commit to public repos.
// Set the OpenAI API key for chatbot usage.
// You can remove this file later and move the key to Apache SetEnv instead.

if (!getenv('OPENAI_API_KEY')) {
    // Load from .env file if not set in environment
    if (file_exists(__DIR__ . '/../.env')) {
        $env = parse_ini_file(__DIR__ . '/../.env');
        if (isset($env['OPENAI_API_KEY'])) {
            putenv('OPENAI_API_KEY=' . $env['OPENAI_API_KEY']);
        }
    }
}
?>