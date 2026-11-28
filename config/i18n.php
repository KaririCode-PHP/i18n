<?php

declare(strict_types=1);

// ── Default I18n Configuration ────────────────────────────────────────────
// Copy to your project's config directory and adjust values.
// Used by ConfiguratorBridge::build() and I18nServiceProvider::create().
// ─────────────────────────────────────────────────────────────────────────

return [
    'default_locale' => 'en',
    'supported_locales' => ['en'],
    'default_domain' => 'messages',
    'fallback_mode' => \KaririCode\I18n\Enum\FallbackMode::ReturnKeyAndDispatchEvent,

    'translation_paths' => [
        // 'en' => [
        //     'messages'   => __DIR__ . '/../resources/lang/en/messages.php',
        //     'validators' => __DIR__ . '/../resources/lang/en/validators.php',
        // ],
        // 'pt-BR' => [
        //     'messages'   => __DIR__ . '/../resources/lang/pt-BR/messages.php',
        //     'validators' => __DIR__ . '/../resources/lang/pt-BR/validators.php',
        // ],
    ],

    'custom_fallbacks' => [
        // 'zh-Hant-TW' => ['zh-Hant', 'zh', 'en'],
        // 'nb'         => ['no', 'en'],
    ],

    'cookie_name' => 'locale',
    'query_param' => 'lang',
];
