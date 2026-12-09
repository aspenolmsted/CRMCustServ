<?php
/**
 * Copyright (C) 2026 Alliance.biz.
 * Licensed under the GNU General Public License version 2 or later.
 */

namespace Alliance\Component\Crmcustserv\Site\View\Supportcase;

defined('_JEXEC') or die;

use Alliance\Component\Crmcustserv\Site\Helper\SuiteCrmClient;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

class HtmlView extends BaseHtmlView
{
    public bool $isLoggedIn = false;
    public array $case = array();
    public array $notes = array();

    public function display($tpl = null): void
    {
        $app = Factory::getApplication();
        $user = $app->getIdentity();
        $this->isLoggedIn = !$user->guest;

        if ($this->isLoggedIn) {
            try {
                $client = new SuiteCrmClient();
                $caseId = $app->getInput()->getString('case_id', '');
                $this->case = $client->getOwnedCase($caseId, (string) $user->email);
                $this->notes = $client->getNotes($caseId, (string) $user->email);
            } catch (\Throwable $e) {
                $app->enqueueMessage($e->getMessage(), 'error');
            }
        }

        parent::display($tpl);
    }
}
