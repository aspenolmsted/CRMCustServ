<?php
/**
 * Copyright (C) 2026 Alliance.biz.
 * Licensed under the GNU General Public License version 2 or later.
 */

namespace Alliance\Component\Crmcustserv\Site\Controller;

defined('_JEXEC') or die;

use Alliance\Component\Crmcustserv\Site\Helper\SuiteCrmClient;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;

class CaseController extends BaseController
{
    private function requireUser(): \Joomla\CMS\User\User
    {
        Session::checkToken() or jexit(Text::_('JINVALID_TOKEN'));

        $user = Factory::getApplication()->getIdentity();
        if ($user->guest) {
            throw new \RuntimeException(Text::_('COM_CRMCUSTSERV_LOGIN_REQUIRED'));
        }
        return $user;
    }

    private function caseUrl(string $caseId): string
    {
        return Route::_('index.php?option=com_crmcustserv&view=supportcase&case_id=' . urlencode($caseId), false);
    }

    public function create(): void
    {
        $listUrl = Route::_('index.php?option=com_crmcustserv&view=cases', false);

        try {
            $user = $this->requireUser();
            $input = Factory::getApplication()->getInput();
            $caseId = (new SuiteCrmClient())->createCase(
                (string) $user->email,
                (string) $user->name,
                $input->getString('subject', ''),
                $input->getString('description', '')
            );
            $this->setRedirect($this->caseUrl($caseId), Text::_('COM_CRMCUSTSERV_CASE_CREATED'), 'success');
        } catch (\Throwable $e) {
            $this->setRedirect(Route::_('index.php?option=com_crmcustserv&view=newcase', false), $e->getMessage(), 'error');
        }
    }

    public function close(): void
    {
        $caseId = $this->input->getString('case_id', '');

        try {
            $user = $this->requireUser();
            (new SuiteCrmClient())->closeCase($caseId, (string) $user->email);
            $this->setRedirect($this->caseUrl($caseId), Text::_('COM_CRMCUSTSERV_CASE_CLOSED'), 'success');
        } catch (\Throwable $e) {
            $this->setRedirect($this->caseUrl($caseId), $e->getMessage(), 'error');
        }
    }

    public function addnote(): void
    {
        $caseId = $this->input->getString('case_id', '');

        try {
            $user = $this->requireUser();
            (new SuiteCrmClient())->addNote(
                $caseId,
                (string) $user->email,
                (string) $user->name,
                $this->input->getString('note', '')
            );
            $this->setRedirect($this->caseUrl($caseId), Text::_('COM_CRMCUSTSERV_NOTE_ADDED'), 'success');
        } catch (\Throwable $e) {
            $this->setRedirect($this->caseUrl($caseId), $e->getMessage(), 'error');
        }
    }
}
