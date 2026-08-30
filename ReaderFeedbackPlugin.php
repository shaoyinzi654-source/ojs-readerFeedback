<?php
/**
 * @file plugins/generic/readerFeedback/ReaderFeedbackPlugin.php
 *
 * Copyright (c) 2026 Bugles (shaoyinzi654-source)
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class ReaderFeedbackPlugin
 *
 * @brief Readers can report typos and problems on article pages; editors manage reports in a back-office page.
 */

namespace APP\plugins\generic\readerFeedback;

use APP\core\Application;
use APP\template\TemplateManager;
use PKP\core\JSONMessage;
use PKP\linkAction\LinkAction;
use PKP\linkAction\request\AjaxModal;
use PKP\plugins\GenericPlugin;
use PKP\plugins\Hook;

class ReaderFeedbackPlugin extends GenericPlugin
{
    public function register($category, $path, $mainContextId = null): bool
    {
        $success = parent::register($category, $path, $mainContextId);
        if ($success && !Application::isUnderMaintenance() && $this->getEnabled($mainContextId)) {
            Hook::add('LoadHandler', [$this, 'loadHandler']);
            Hook::add('Templates::Article::Details', [$this, 'injectFeedbackButton']);
        }
        return $success;
    }

    public function getDisplayName(): string
    {
        return __('plugins.generic.readerFeedback.displayName');
    }

    public function getDescription(): string
    {
        return __('plugins.generic.readerFeedback.description');
    }

    public function getActions($request, $verb)
    {
        $router = $request->getRouter();
        return array_merge(
            $this->getEnabled() ? [
                new LinkAction(
                    'settings',
                    new AjaxModal(
                        $router->url($request, null, null, 'manage', null, ['verb' => 'settings', 'plugin' => $this->getName(), 'category' => 'generic']),
                        $this->getDisplayName()
                    ),
                    __('manager.plugins.settings'),
                    null
                ),
            ] : [],
            parent::getActions($request, $verb)
        );
    }

    public function manage($args, $request)
    {
        switch ($request->getUserVar('verb')) {
            case 'settings':
                $context = $request->getContext();
                $templateMgr = TemplateManager::getManager($request);
                $templateMgr->registerPlugin('function', 'plugin_url', $this->smartyPluginUrl(...));

                $form = new ReaderFeedbackSettingsForm($this, $context->getId());

                if ($request->getUserVar('save')) {
                    $form->readInputData();
                    if ($form->validate()) {
                        $form->execute();
                        return new JSONMessage(true);
                    }
                } else {
                    $form->initData();
                }
                return new JSONMessage(true, $form->fetch($request));
        }
        return parent::manage($args, $request);
    }

    /**
     * Build the URL for a file shipped with this plugin.
     */
    public function assetUrl($request, string $relative): string
    {
        return $request->getBaseUrl() . '/' . $this->getPluginPath() . '/' . $relative;
    }

    /**
     * Fetch one of this plugin's context settings, falling back to the
     * declared default before a manager has saved the settings form.
     */
    public function setting($request, string $key)
    {
        $context = $request->getContext();
        $value = $this->getSetting($context ? $context->getId() : \PKP\core\PKPApplication::CONTEXT_ID_NONE, $key);
        if ($value === null || $value === '') {
            $defaults = $this->getDefaultSettings();
            if (array_key_exists($key, $defaults)) {
                return $defaults[$key];
            }
        }
        return $value;
    }

    /**
     * Default values for all settings, used until the settings form is saved.
     */
    public function getDefaultSettings(): array
    {
        return [
            'require_login' => false,
            'max_length' => 1000,
            'button_label' => '',
        ];
    }

    /**
     * Fetch a template shipped with this plugin, with variables assigned.
     */
    protected function fetchTemplate($templateMgr, string $name, array $vars = []): string
    {
        foreach ($vars as $k => $v) {
            $templateMgr->assign($k, $v);
        }
        return $templateMgr->fetch($this->getTemplateResource($name));
    }

    /**
     * True when the current request is a public frontend page.
     */
    protected function isFrontendPage($request): bool
    {
        $router = $request->getRouter();
        if (!$router instanceof \PKP\core\PKPPageRouter) {
            return false;
        }
        $page = $router->getRequestedPage($request);
        $backendPages = ['admin', 'manager', 'user', 'login', 'signout', 'profile', 'dashboard', 'submissions', 'payment', 'library', 'api', 'pages'];
        return !in_array($page, $backendPages, true);
    }

    /**
     * Create the feedback table when missing.
     */
    public function ensureTable(): void
    {
        \Illuminate\Support\Facades\DB::statement('CREATE TABLE IF NOT EXISTS reader_feedback (id BIGINT AUTO_INCREMENT PRIMARY KEY, context_id BIGINT, submission_id BIGINT, name VARCHAR(120), email VARCHAR(190), message TEXT, handled SMALLINT DEFAULT 0, created_at DATETIME, INDEX (context_id))');
    }

    /**
     * Add the report button + inline form to article pages.
     */
    public function injectFeedbackButton(string $hookName, array $args): bool
    {
        $output = &$args[2];
        $request = Application::get()->getRequest();
        if ((bool) $this->setting($request, 'require_login') && !$request->getUser()) {
            return Hook::CONTINUE;
        }
        $templateMgr = TemplateManager::getManager($request);
        $article = $templateMgr->getTemplateVars('article');
        if (!$article) {
            return Hook::CONTINUE;
        }
        $context = $request->getContext();
        $config = [
            'csrfToken' => $request->getSession()->token(),
            'submissionId' => $article->getId(),
            'endpoint' => $request->getBaseUrl() . '/' . ($context ? $context->getPath() . '/' : '') . 'reader-feedback/submit',
        ];
        $json = json_encode($config, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        $label = trim((string) ($this->setting($request, 'button_label') ?: __('plugins.generic.readerFeedback.ui.button')));
        $markup = '<button type="button" id="otkFbBtn" class="otk-fb-btn">✉ ' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</button>'
            . '<div id="otkFbPanel" class="otk-fb-panel">'
            . '<form id="otkFbForm">'
            . '<label>' . htmlspecialchars(__('plugins.generic.readerFeedback.ui.name'), ENT_QUOTES, 'UTF-8') . '<input type="text" name="name"></label>'
            . '<label>' . htmlspecialchars(__('plugins.generic.readerFeedback.ui.email'), ENT_QUOTES, 'UTF-8') . '<input type="email" name="email"></label>'
            . '<label>' . htmlspecialchars(__('plugins.generic.readerFeedback.ui.message'), ENT_QUOTES, 'UTF-8') . '<textarea name="message" required></textarea></label>'
            . '<button class="primary" type="submit">' . htmlspecialchars(__('plugins.generic.readerFeedback.ui.submit'), ENT_QUOTES, 'UTF-8') . '</button>'
            . '<div class="otk-fb-status" id="otkFbMsg"></div>'
            . '</form></div>';
        $output .= $this->fetchTemplate($templateMgr, 'detailsBox.tpl', [
            'pMarkup' => $markup,
            'pCssUrl' => $this->assetUrl($request, 'css/style.css'),
            'pJsUrl' => $this->assetUrl($request, 'js/widget.js'),
            'pConfig' => $json,
            'pCfgName' => 'OjsReaderFeedback',
        ]);
        return Hook::CONTINUE;
    }

    /**
     * Register this plugin's custom page handler (/index.php/reader-feedback/...).
     */
    public function loadHandler(string $hookName, &$page, &$op, &$sourceFile, &$handler): bool
    {
        if ($page !== 'reader-feedback') {
            return Hook::CONTINUE;
        }
        require_once implode(DIRECTORY_SEPARATOR, [dirname(__FILE__), 'ReaderFeedbackPageHandler.php']);
        $handler = new ReaderFeedbackPageHandler($this);
        return Hook::ABORT;
    }

}

if (!PKP_STRICT_MODE) {
    class_alias('\APP\plugins\generic\readerFeedback\ReaderFeedbackPlugin', '\ReaderFeedbackPlugin');
}
