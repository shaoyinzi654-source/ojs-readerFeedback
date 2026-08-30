<?php
/**
 * @file plugins/generic/readerFeedback/ReaderFeedbackSettingsForm.php
 *
 * Copyright (c) 2026 Bugles (shaoyinzi654-source)
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class ReaderFeedbackSettingsForm
 *
 * @brief Settings form for the readerFeedback plugin.
 */

namespace APP\plugins\generic\readerFeedback;

use APP\template\TemplateManager;
use PKP\form\Form;

class ReaderFeedbackSettingsForm extends Form
{
    /** @var int */
    public $_contextId;

    /** @var object */
    public $_plugin;

    public function __construct($plugin, $contextId)
    {
        $this->_contextId = $contextId;
        $this->_plugin = $plugin;

        parent::__construct($plugin->getTemplateResource('settingsForm.tpl'));

		$this->addCheck(new \PKP\form\validation\FormValidatorCustom($this, 'max_length', 'optional', function ($v) { return is_numeric($v); }));
        $this->addCheck(new \PKP\form\validation\FormValidatorPost($this));
        $this->addCheck(new \PKP\form\validation\FormValidatorCSRF($this));
    }

    public function initData()
    {
        $this->_data = [
			'require_login' => (bool) $this->_plugin->getSetting($this->_contextId, 'require_login'),
			'max_length' => (int) ($this->_plugin->getSetting($this->_contextId, 'max_length') ?: 1000),
			'button_label' => (string) $this->_plugin->getSetting($this->_contextId, 'button_label'),
        ];
        parent::initData();
    }

    public function readInputData()
    {
        $this->readUserVars([
			'require_login',
			'max_length',
			'button_label',
        ]);
    }

    public function fetch($request, $template = null, $display = false)
    {
        $templateMgr = TemplateManager::getManager($request);
        $templateMgr->assign('pluginName', $this->_plugin->getName());
        return parent::fetch($request, $template, $display);
    }

    public function execute(...$functionArgs)
    {
			$this->_plugin->updateSetting($this->_contextId, 'require_login', (bool) $this->getData('require_login'), 'bool');
			$this->_plugin->updateSetting($this->_contextId, 'max_length', max(1, (int) $this->getData('max_length')), 'int');
			$this->_plugin->updateSetting($this->_contextId, 'button_label', trim((string) $this->getData('button_label')), 'string');
        parent::execute(...$functionArgs);
    }
}

if (!PKP_STRICT_MODE) {
    class_alias('\APP\plugins\generic\readerFeedback\ReaderFeedbackSettingsForm', '\ReaderFeedbackSettingsForm');
}
