<?php
/**
 * @file plugins/generic/readerFeedback/ReaderFeedbackPageHandler.php
 *
 * Copyright (c) 2026 Bugles (shaoyinzi654-source)
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class ReaderFeedbackPageHandler
 *
 * @brief Page handler for the readerFeedback plugin (/index.php/journal/reader-feedback/...).
 */

namespace APP\plugins\generic\readerFeedback;

use APP\template\TemplateManager;
use PKP\handler\PKPHandler;
class ReaderFeedbackPageHandler extends \PKP\handler\PKPHandler
{
    /** @var ReaderFeedbackPlugin */
    protected $_plugin;

    public function __construct($plugin)
    {
        $this->_plugin = $plugin;
    }

    /**
     * POST: store one reader report.
     */
    public function submit($args, $request)
    {
        header('Content-Type: application/json; charset=utf-8');
        if ($request->getRequestMethod() !== 'POST' || $request->getUserVar('csrfToken') !== $request->getSession()->token()) {
            echo json_encode(['error' => 'Invalid request']);
            return;
        }
        $context = $request->getContext();
        if (!$context) {
            echo json_encode(['error' => 'No context']);
            return;
        }
        if ((bool) $this->_plugin->setting($request, 'require_login') && !$request->getUser()) {
            echo json_encode(['error' => (string) __('plugins.generic.readerFeedback.ui.back')]);
            return;
        }
        $maxLength = max(50, (int) ($this->_plugin->setting($request, 'max_length') ?: 1000));
        $message = trim((string) $request->getUserVar('message'));
        if ($message === '') {
            echo json_encode(['error' => 'Empty message']);
            return;
        }
        if (mb_strlen($message) > $maxLength) {
            $message = mb_substr($message, 0, $maxLength);
        }
        try {
            $this->_plugin->ensureTable();
            \Illuminate\Support\Facades\DB::table('reader_feedback')->insert([
                'context_id' => $context->getId(),
                'submission_id' => (int) $request->getUserVar('submissionId'),
                'name' => mb_substr(trim((string) $request->getUserVar('name')), 0, 120),
                'email' => mb_substr(trim((string) $request->getUserVar('email')), 0, 190),
                'message' => $message,
                'handled' => 0,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            echo json_encode(['ok' => true, 'message' => (string) __('plugins.generic.readerFeedback.ui.thanks')]);
        } catch (\Throwable $e) {
            echo json_encode(['error' => 'Storage error']);
        }
    }

    /**
     * Editor inbox.
     */
    public function admin($args, $request)
    {
        if (!$this->isEditor($request)) {
            return $this->forbidden();
        }
        $this->_plugin->ensureTable();
        $handleId = (int) $request->getUserVar('handle');
        $deleteId = (int) $request->getUserVar('delete');
        if ($handleId) {
            \Illuminate\Support\Facades\DB::table('reader_feedback')->where('id', $handleId)->update(['handled' => 1]);
        }
        if ($deleteId) {
            \Illuminate\Support\Facades\DB::table('reader_feedback')->where('id', $deleteId)->delete();
        }
        $rows = \Illuminate\Support\Facades\DB::table('reader_feedback')->orderByDesc('id')->limit(200)->get();
        $templateMgr = TemplateManager::getManager($request);
        $templateMgr->assign([
            'rows' => $rows,
            'adminUrl' => $request->getBaseUrl() . '/reader-feedback/admin',
            'backUrl' => $request->getBaseUrl(),
        ]);
        echo $templateMgr->fetch($this->_plugin->getTemplateResource('adminInbox.tpl'));
    }
    public function isEditor($request): bool
    {
        $user = $request->getUser();
        $context = $request->getContext();
        if (!$user || !$context) {
            return false;
        }
        $roleDao = \PKP\db\DAORegistry::getDAO('RoleDAO');
        return $roleDao->userHasRole($context->getId(), $user->getId(), [\PKP\security\Role::ROLE_ID_MANAGER, \PKP\security\Role::ROLE_ID_SUB_EDITOR]);
    }

    public function forbidden()
    {
        http_response_code(403);
        echo '403 Forbidden';
    }
}
