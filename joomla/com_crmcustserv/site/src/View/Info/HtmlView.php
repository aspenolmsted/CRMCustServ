<?php
/**
 * Copyright (C) 2026 Alliance.biz.
 * Licensed under the GNU General Public License version 2 or later.
 */

namespace Alliance\Component\Crmcustserv\Site\View\Info;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

class HtmlView extends BaseHtmlView
{
    public array $form = array();

    public function display($tpl = null): void
    {
        $app = Factory::getApplication();
        $user = $app->getIdentity();
        $saved = $app->getUserState('com_crmcustserv.lead', array());
        $app->setUserState('com_crmcustserv.lead', null);

        $name = trim((string) $user->name);
        $parts = $name === '' ? array() : (preg_split('/\s+/', $name, 2) ?: array());
        $this->form = array_merge(array(
            'first_name' => count($parts) > 1 ? $parts[0] : '',
            'last_name'  => count($parts) > 1 ? $parts[1] : $name,
            'email'      => $user->guest ? '' : (string) $user->email,
            'phone'      => '',
            'company'    => '',
            'message'    => '',
        ), is_array($saved) ? $saved : array());

        parent::display($tpl);
    }
}
