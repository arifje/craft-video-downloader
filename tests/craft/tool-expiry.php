<?php
/** Included by cookies.php: exercise the download route with isolated synthetic files. */

use arifje\craftvideodownloader\controllers\ToolController;
use arifje\craftvideodownloader\services\JobStore;
use arifje\craftvideodownloader\services\ToolStorage;
use craft\web\Response;
use yii\web\NotFoundHttpException;

$previousStorage = Craft::getAlias('@storage');
Craft::setAlias('@storage', $scratch);
try {
    $plugin = $submit('');
    $plugin->getSettings()->toolEnabled = true;
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $app->getRequest()->cp = true;
    $app->getRequest()->getHeaders()->set('Accept', 'application/json');
    $record = (new JobStore())->create(['kind' => 'tool', 'userId' => 1234567, 'status' => 'done']);
    $source = $scratch . '/synthetic.mp4';
    file_put_contents($source, 'offline fixture');
    $path = (new ToolStorage())->store($record['id'], $source);
    $app->getRequest()->setQueryParams(['jobId' => $record['id']]);
    $app->set('response', new Response());
    $controller = new ToolController('tool', $plugin);
    $app->controller = $controller;
    $response = $controller->runAction('file');
    $check('fresh tool download remains available to its owner', $response->getStatusCode() === 200 && is_array($response->stream));
    if (is_array($response->stream) && is_resource($response->stream[0])) {
        fclose($response->stream[0]);
    }
    touch(dirname($path), time() - ToolStorage::TTL_SECONDS - 60);
    $app->set('response', new Response());
    $controller = new ToolController('tool', $plugin);
    $app->controller = $controller;
    try {
        $controller->runAction('file');
        $expired = false;
    } catch (NotFoundHttpException $e) {
        $expired = str_contains($e->getMessage(), 'expired');
    }
    $check('expired tool download rejected before cleanup runs', $expired && is_file($path));
} finally {
    Craft::setAlias('@storage', $previousStorage);
    $_SERVER['REQUEST_METHOD'] = 'POST';
}
