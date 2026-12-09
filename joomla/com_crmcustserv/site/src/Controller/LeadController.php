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

class LeadController extends BaseController
{
    public function submit(): void
    {
        Session::checkToken() or jexit(Text::_('JINVALID_TOKEN'));

        $app = Factory::getApplication();
        $input = $app->getInput();
        $back = Route::_('index.php?option=com_crmcustserv&view=info', false);

        // Honeypot: real users never fill this hidden field.
        if ($input->getString('website', '') !== '') {
            $this->setRedirect($back);
            return;
        }

        $payload = array(
            'first_name' => $input->getString('first_name', ''),
            'last_name'  => $input->getString('last_name', ''),
            'email'      => $input->getString('email', ''),
            'phone'      => $input->getString('phone', ''),
            'company'    => $input->getString('company', ''),
            'message'    => $input->getString('message', ''),
        );

        try {
            (new SuiteCrmClient())->createLead($payload);
            $this->setRedirect($back, Text::_('COM_CRMCUSTSERV_INFO_THANKS'), 'success');
        } catch (\Throwable $e) {
            $app->setUserState('com_crmcustserv.lead', $payload);
            $this->setRedirect($back, $e->getMessage(), 'error');
        }
    }
}
