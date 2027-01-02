<?php
/**
 * video_save_thumbnail through the real MCP pipeline (LocalClient), against the
 * fake yt-dlp. Run in the disposable Craft Docker harness with Craft MCP Tools
 * installed: bin/run-php tests/craft/thumbnails.php. Uses the first local
 * volume; the assets and the field it makes are removed again.
 */
require '/var/www/html/bootstrap.php';
$app = require CRAFT_VENDOR_PATH . '/craftcms/cms/bootstrap/console.php';

use arifje\craftvideodownloader\Plugin;
use arifje\mcptools\http\Scope;
use arifje\mcptools\Mcp;
use craft\elements\Asset;
use craft\elements\User;
use craft\fields\Assets;

$failed = 0;
$check = static function (string $name, bool $ok, mixed $detail = null) use (&$failed): void {
    echo ($ok ? '  ✓ ' : '  ✗ ') . $name . ($ok ? '' : ' ' . json_encode($detail)) . "\n";
    $failed += $ok ? 0 : 1;
};

$settings = Plugin::getInstance()->getSettings();
$settings->enabled = true;
$settings->ytDlpPath = dirname(__DIR__) . '/php/fake-yt-dlp';
$settings->allowedHosts = 'example-cdn.test';
Mcp::settings()->enableDangerousTools = true;

$user = User::find()->admin()->status(null)->one();
$client = Mcp::getInstance()->getLocalClient();
$call = static fn (array $arguments): array => json_decode(json_encode($client->call($user, 'video_save_thumbnail', $arguments, Scope::Full)), true);
$url = 'https://videos.example-cdn.test/clip/1';

$tools = array_column($client->tools($user, Scope::Full), null, 'name');
$check('tool is listed and described as a thumbnail tool', str_starts_with($tools['video_save_thumbnail']['description'] ?? '', 'Create a thumbnail'));
$check('hidden from read-only connections', !in_array('video_save_thumbnail', array_column($client->tools($user, Scope::ReadOnly), 'name'), true));

$volume = $app->getVolumes()->getAllVolumes()[0];
$folder = $app->getAssets()->getRootFolderByVolumeId($volume->id);
$before = Asset::find()->status(null)->ids();
$handle = 'vdThumb' . bin2hex(random_bytes(3));
$field = new Assets(['name' => $handle, 'handle' => $handle, 'sources' => '*', 'restrictFiles' => true, 'allowedKinds' => ['image'],
    'defaultUploadLocationSource' => 'volume:' . $volume->uid, 'defaultUploadLocationSubpath' => '']);
try {
    $check('fixture field saved', $app->getFields()->saveField($field), $field->getErrors());

    $result = $call(['url' => $url, 'folderId' => $folder->id]);
    $new = Asset::find()->status(null)->id(array_merge(['not'], $before))->all();
    $check('folderId: one image asset in that folder', count($new) === 1 && $new[0]->kind === 'image' && (int) $new[0]->folderId === (int) $folder->id, $result);
    $check('answer has the natural key', str_contains(json_encode($result), $new[0]->filename ?? '?') && str_contains(json_encode($result), $volume->handle), $result);

    $result = $call(['url' => $url, 'field' => $handle]);
    $check('field: saved in its upload location', Asset::find()->status(null)->id(array_merge(['not'], $before))->count() == 2, $result);

    foreach ([
        'neither field nor folderId' => [['url' => $url], 'Pass either field'],
        'both' => [['url' => $url, 'field' => $handle, 'folderId' => $folder->id], 'Pass either field'],
        'unknown folder' => [['url' => $url, 'folderId' => 99999999], 'Unknown folder'],
        'private address' => [['url' => 'http://127.0.0.1/', 'folderId' => $folder->id], ''],
    ] as $name => [$arguments, $message]) {
        $result = $call($arguments);
        $check('refused: ' . $name, ($result['isError'] ?? false) === true && ($message === '' || str_contains(json_encode($result), $message)), $result);
    }
    $field->allowedKinds = ['video'];
    $app->getFields()->saveField($field);
    $result = $call(['url' => $url, 'field' => $handle]);
    $check('refused: a video-only field', ($result['isError'] ?? false) && str_contains(json_encode($result), 'does not accept images'), $result);
    $check('refusals saved nothing', Asset::find()->status(null)->id(array_merge(['not'], $before))->count() == 2);
} finally {
    foreach (Asset::find()->status(null)->id(array_merge(['not'], $before ?: [0]))->all() as $asset) {
        $app->getElements()->deleteElement($asset, true);
    }
    if ($field->id) {
        $app->getFields()->deleteField($field);
    }
}
echo $failed === 0 ? "OK\n" : "{$failed} failed\n";
exit($failed === 0 ? 0 : 1);
