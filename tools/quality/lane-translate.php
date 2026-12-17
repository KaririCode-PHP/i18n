<?php

declare(strict_types=1);

/*
 * The workload of the lane i18n-translate, for kcode perf:cachegrind
 * (Specification 4.8.1 §13.4, E-078): an application translates on the
 * requests it serves. Devkit passes the number of passes in $argv[1] and
 * counts the instructions of one steady pass. A pass makes 1,000
 * translations through the README's provider, with its catalog loaded: half
 * with a placeholder, half plural. It reads every result (E-094), and a run
 * whose total length differs from the expected one fails (ADR-I18N-009).
 */

use KaririCode\I18n\Provider\I18nServiceProvider;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

// The cycle collector runs when its root buffer fills, at sizes unrelated to the
// translator, and would move a count from one run to the next (§13.4).
gc_disable();

const LANE_PAIRS = 500;

$directory = sys_get_temp_dir() . '/kariricode-i18n-lane-' . getmypid();
mkdir($directory);
$catalog = $directory . '/messages.php';
file_put_contents($catalog, "<?php return ['app.welcome' => 'Welcome, {name}!', 'app.items' => '{count, plural, one {# item} other {# items}}'];");

try {
    $translator = I18nServiceProvider::create([
        'default_locale' => 'en',
        'supported_locales' => ['en'],
        'translation_paths' => ['en' => ['messages' => $catalog]],
    ])->translator();

    $passes = (int) ($argv[1] ?? 1);
    $length = 0;
    for ($pass = 0; $pass < $passes; ++$pass) {
        for ($i = 0; $i < LANE_PAIRS; ++$i) {
            $length += strlen($translator->trans('app.welcome', ['name' => 'Alice']));
            $length += strlen($translator->transChoice('app.items', 3));
        }
    }
} finally {
    unlink($catalog);
    rmdir($directory);
}

// "Welcome, Alice!" and "3 items".
if ($length !== $passes * LANE_PAIRS * (15 + 7)) {
    fwrite(STDERR, sprintf("The lane translated %d of %d characters.\n", $length, $passes * LANE_PAIRS * 22));
    exit(1);
}
