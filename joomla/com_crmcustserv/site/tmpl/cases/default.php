<?php
/**
 * Copyright (C) 2026 Alliance.biz.
 * Licensed under the GNU General Public License version 2 or later.
 */

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\Module\Login\Site\Helper\LoginHelper;
use Joomla\Registry\Registry;

$e = static fn ($s): string => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
?>
<div class="com-crmcustserv-cases container my-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0"><?php echo Text::_('COM_CRMCUSTSERV_MY_CASES'); ?></h1>
        <?php if ($this->isLoggedIn) : ?>
            <a class="btn btn-primary" href="<?php echo Route::_('index.php?option=com_crmcustserv&view=newcase'); ?>"><?php echo Text::_('COM_CRMCUSTSERV_NEW_CASE'); ?></a>
        <?php endif; ?>
    </div>

    <?php if (!$this->isLoggedIn) : ?>
        <div class="alert alert-info">
            <?php echo Text::_('COM_CRMCUSTSERV_LOGIN_REQUIRED'); ?>
            <a href="<?php echo Route::_('index.php?option=com_users&view=login&return=' . urlencode(LoginHelper::getReturnUrl(new Registry(), 'login'))); ?>"><?php echo Text::_('COM_CRMCUSTSERV_LOGIN'); ?></a>
        </div>
    <?php elseif (empty($this->cases)) : ?>
        <div class="alert alert-info"><?php echo Text::_('COM_CRMCUSTSERV_NO_CASES'); ?></div>
    <?php else : ?>
        <table class="table table-striped align-middle">
            <thead>
                <tr>
                    <th>#</th>
                    <th><?php echo Text::_('COM_CRMCUSTSERV_SUBJECT'); ?></th>
                    <th><?php echo Text::_('COM_CRMCUSTSERV_STATUS'); ?></th>
                    <th><?php echo Text::_('COM_CRMCUSTSERV_OPENED'); ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($this->cases as $case) : ?>
                <tr>
                    <td><?php echo $e($case['case_number']); ?></td>
                    <td><a href="<?php echo Route::_('index.php?option=com_crmcustserv&view=supportcase&case_id=' . urlencode($case['id'])); ?>"><?php echo $e($case['name']); ?></a></td>
                    <td><span class="badge bg-<?php echo strcasecmp($case['state'], 'Closed') === 0 ? 'secondary' : 'success'; ?>"><?php echo $e($case['state']); ?></span></td>
                    <td><?php echo $e($case['date_entered']); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
