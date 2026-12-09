<?php
/**
 * Copyright (C) 2026 Alliance.biz.
 * Licensed under the GNU General Public License version 2 or later.
 */

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\Module\Login\Site\Helper\LoginHelper;
use Joomla\Registry\Registry;
?>
<div class="com-crmcustserv-newcase container my-4">
    <h1 class="h3 mb-3"><?php echo Text::_('COM_CRMCUSTSERV_NEW_CASE'); ?></h1>

    <?php if (!$this->isLoggedIn) : ?>
        <div class="alert alert-info">
            <?php echo Text::_('COM_CRMCUSTSERV_LOGIN_REQUIRED'); ?>
            <a href="<?php echo Route::_('index.php?option=com_users&view=login&return=' . urlencode(LoginHelper::getReturnUrl(new Registry(), 'login'))); ?>"><?php echo Text::_('COM_CRMCUSTSERV_LOGIN'); ?></a>
        </div>
    <?php else : ?>
        <form method="post" action="<?php echo Route::_('index.php?option=com_crmcustserv&task=case.create'); ?>">
            <div class="mb-3">
                <label class="form-label" for="subject"><?php echo Text::_('COM_CRMCUSTSERV_SUBJECT'); ?> *</label>
                <input class="form-control" type="text" id="subject" name="subject" maxlength="255" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="description"><?php echo Text::_('COM_CRMCUSTSERV_DESCRIPTION'); ?></label>
                <textarea class="form-control" id="description" name="description" rows="6"></textarea>
            </div>
            <button type="submit" class="btn btn-primary"><?php echo Text::_('COM_CRMCUSTSERV_SUBMIT'); ?></button>
            <a class="btn btn-link" href="<?php echo Route::_('index.php?option=com_crmcustserv&view=cases'); ?>"><?php echo Text::_('JCANCEL'); ?></a>
            <?php echo HTMLHelper::_('form.token'); ?>
        </form>
    <?php endif; ?>
</div>
