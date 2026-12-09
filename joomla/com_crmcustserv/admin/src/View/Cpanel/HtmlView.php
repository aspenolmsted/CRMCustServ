<?php
/**
 * Copyright (C) 2026 Alliance.biz.
 * Licensed under the GNU General Public License version 2 or later.
 */

namespace Alliance\Component\Crmcustserv\Administrator\View\Cpanel;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

class HtmlView extends BaseHtmlView
{
    public string $suitecrmUrl = '';
    public string $suitecrmUser = '';

    public function display($tpl = null): void
    {
        $params = ComponentHelper::getParams('com_crmcustserv');
        $this->suitecrmUrl = (string) $params->get('suitecrm_url', '');
        $this->suitecrmUser = (string) $params->get('suitecrm_user', '');

        ToolbarHelper::title('CRMCustServ - SuiteCRM Customer Service');
        ToolbarHelper::preferences('com_crmcustserv');

        parent::display($tpl);
    }
}
