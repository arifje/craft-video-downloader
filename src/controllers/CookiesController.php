<?php

namespace arifje\craftvideodownloader\controllers;

use arifje\craftvideodownloader\Plugin;
use arifje\craftvideodownloader\services\Cookies;
use arifje\craftvideodownloader\utilities\CookieUtility;
use Craft;
use craft\helpers\UrlHelper;
use craft\web\Controller;
use yii\web\Response;

/** Private credential updates remain available when project config is locked. */
class CookiesController extends Controller
{
    /** Keep Craft's authentication/CSRF checks and require an administrator. */
    public function beforeAction($action): bool
    {
        if (!parent::beforeAction($action)) {
            return false;
        }
        $this->requireCpRequest();
        $this->requireAdmin(false);
        return true;
    }

    /**
     * Download the saved cookies.txt. Administrators only, by POST with a CSRF
     * token, and only from an elevated session because the file holds logins.
     */
    public function actionDownload(): Response
    {
        $this->requirePostRequest();
        $this->requireAdmin(false);
        $this->requireElevatedSession();
        try {
            $content = Cookies::forCraft()->content();
        } catch (\RuntimeException $e) {
            Craft::$app->getSession()->setError(Craft::t('app', $e->getMessage()));
            return $this->redirect(UrlHelper::cpUrl('utilities/' . CookieUtility::id()));
        }
        if ($content === null) {
            Craft::$app->getSession()->setError(Craft::t('app', 'No cookies are saved.'));
            return $this->redirect(UrlHelper::cpUrl('utilities/' . CookieUtility::id()));
        }
        $user = Craft::$app->getUser()->getIdentity();
        Craft::info(sprintf('Saved cookies downloaded by user #%d (%s).', $user?->id ?? 0, $user?->username ?? 'unknown'), 'video-downloader');

        $this->response->getHeaders()
            ->set('Cache-Control', 'no-store, private')
            ->set('X-Content-Type-Options', 'nosniff');
        return $this->response->sendContentAsFile($content, 'cookies.txt', ['mimeType' => 'text/plain', 'inline' => false]);
    }

    /** Remove every saved cookie. Administrators only, by POST with a CSRF token. */
    public function actionClear(): Response
    {
        $this->requirePostRequest();
        $this->requireAdmin(false);
        try {
            Cookies::forCraft()->save('', true);
        } catch (\InvalidArgumentException|\RuntimeException $e) {
            Craft::$app->getSession()->setError(Craft::t('app', $e->getMessage()));
            return $this->redirect(UrlHelper::cpUrl('utilities/' . CookieUtility::id()));
        }
        $user = Craft::$app->getUser()->getIdentity();
        Craft::info(sprintf('Saved cookies cleared by user #%d (%s).', $user?->id ?? 0, $user?->username ?? 'unknown'), 'video-downloader');
        return $this->asSuccess(
            Craft::t('app', 'All saved cookies were removed.'),
            redirect: UrlHelper::cpUrl('utilities/' . CookieUtility::id()),
        );
    }

    /** Save/replace/clear credentials without saving the plugin's settings model. */
    public function actionSave(): ?Response
    {
        $this->requirePostRequest();
        $this->requireAdmin(false);
        try {
            Plugin::getInstance()->savePostedCookies();
        } catch (\InvalidArgumentException|\RuntimeException $e) {
            return $this->asFailure(Craft::t('app', $e->getMessage()) . ' ' . Craft::t('app', 'Nothing was saved. Fix the export and paste it again.'));
        }
        return $this->asSuccess(
            Craft::t('app', 'Video Downloader cookies saved.'),
            redirect: UrlHelper::cpUrl('utilities/' . CookieUtility::id()),
        );
    }
}
