<?php

declare(strict_types=1);

use KaririCode\Contract\Environment\EnvironmentResolver;
use KaririCode\I18n\Integration\Console\CoverageCommand;
use KaririCode\I18n\Provider\I18nServiceProvider;
use KaririCode\I18n\Provider\TranslationServiceProvider;

// kariricode/i18n, written by kcli add i18n and removed by kcli remove i18n.
// One catalog per locale under lang/; add a locale to supported_locales and
// translation_paths, and APP_LOCALE in .env chooses the default.
return static fn (EnvironmentResolver $environment): array => [
    'providers' => [
        new TranslationServiceProvider(I18nServiceProvider::create([
            'default_locale' => $environment->get('APP_LOCALE') ?: 'en',
            'supported_locales' => ['en', 'pt-BR'],
            'translation_paths' => [
                'en' => ['messages' => dirname(__DIR__, 2) . '/lang/en/messages.php'],
                'pt-BR' => ['messages' => dirname(__DIR__, 2) . '/lang/pt-BR/messages.php'],
            ],
        ])),
    ],
    'commands' => [
        CoverageCommand::class,
    ],
];
