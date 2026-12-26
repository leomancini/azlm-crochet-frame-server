<?php
// Settings for the crochet frame's sparkles, kept in data/settings.json.
// The frame itself reads /api/settings over plain HTTP.
require __DIR__ . '/../lib/claude.php';

const SETTINGS_FILE = __DIR__ . '/../data/settings.json';

const DEFAULT_SETTINGS = [
    'num_sparkles' => 100,
    'sparkle_size' => 1,
    'speed' => 10,
    // Red, orange, yellow, green, cyan, blue, purple, magenta, white, hot pink, plum, gold
    'colors' => [16711680, 16744448, 16776960, 65280, 65535, 255, 8388863, 16711935, 16777215, 16738740, 14524637, 16766720],
];

const THEME_PROMPT = <<<'TEXT'
Generate the settings for a varied, quirky, themed sparkles animation with a 1-word name like Neon, Ocean, Earth, Fire, Starry Night, Sunlight, but not limited to these, num_sparkles should be between 1-200, sparkle_size should be 1-5 (often times 1), speed should be between 10-100, colors should be an array of 1-12 numbers from (16711680, 16744448, 16776960, 65280, 65535, 255, 8388863, 16711935, 16777215, 16738740, 14524637, or 16766720) and should make sense for the theme
TEXT;

allow_cors();

$path = request_path();
$route = $_SERVER['REQUEST_METHOD'] . ' ' . $path;

if (!str_starts_with($path, '/api')) {
    not_found();
}
if (!same_key($_GET['apiKey'] ?? null, env_value('API_KEY'))) {
    send_json(['error' => 'Unauthorized: Invalid or missing API key'], 401);
}

if ($route === 'GET /api/settings') {
    send_json(read_settings());
}

if ($route === 'POST /api/settings') {
    $changes = json_body();
    if (!$changes || array_is_list($changes)) {
        send_json(['error' => 'Invalid request body'], 400);
    }
    $settings = array_merge(read_settings(), $changes);
    $temporary = SETTINGS_FILE . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (@file_put_contents($temporary, to_json($settings, true)) === false || !rename($temporary, SETTINGS_FILE)) {
        send_json(['error' => 'Internal server error'], 500);
    }

    // Restart the frame so it picks up the change, without making the caller wait.
    send_json_and_continue($settings);
    try {
        http_request('GET', env_value('SWITCHBOT_CONTROLLER_URL', 'https://switchbot-controller.noshado.ws')
            . '/restart-crochet-frame?apiKey=' . rawurlencode(env_value('SWITCHBOT_CONTROLLER_API_KEY')));
    } catch (Exception $error) {
        error_log('Error calling switchbot controller: ' . $error->getMessage());
    }
    exit;
}

if ($route === 'GET /api/generate') {
    $number = ['type' => 'number'];
    try {
        send_json(ask_claude('', THEME_PROMPT, object_schema([
            'num_sparkles' => $number,
            'sparkle_size' => $number,
            'speed' => $number,
            'colors' => ['type' => 'array', 'items' => $number],
            'theme' => ['type' => 'string'],
        ])));
    } catch (Exception $error) {
        error_log('Error generating settings: ' . $error->getMessage());
        send_json(['error' => 'Internal server error'], 500);
    }
}

not_found();

function read_settings(): array
{
    return json_decode((string) @file_get_contents(SETTINGS_FILE), true) ?: DEFAULT_SETTINGS;
}
