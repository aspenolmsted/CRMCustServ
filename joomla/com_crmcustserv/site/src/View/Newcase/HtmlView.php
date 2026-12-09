<?php
/**
 * Copyright (C) 2026 Alliance.biz.
 * Licensed under the GNU General Public License version 2 or later.
 */

namespace Alliance\Component\Crmcustserv\Site\View\Newcase;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

class HtmlView extends BaseHtmlView
{
    public bool $isLoggedIn = false;

    public function display($tpl = null): void
    {
        $this->isLoggedIn = !Factory::getApplication()->getIdentity()->guest;

        parent::display($tpl);
    }
}
