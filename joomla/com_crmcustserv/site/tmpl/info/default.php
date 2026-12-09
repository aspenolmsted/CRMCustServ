<?php
/**
 * Copyright (C) 2026 Alliance.biz.
 * Licensed under the GNU General Public License version 2 or later.
 */

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

$e = static fn ($s): string => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$f = $this->form;
?>
<div class="com-crmcustserv-info container my-4">
    <h1 class="h3 mb-3"><?php echo Text::_('COM_CRMCUSTSERV_REQUEST_INFO'); ?></h1>
    <p><?php echo Text::_('COM_CRMCUSTSERV_REQUEST_INFO_INTRO'); ?></p>

    <form action="<?php echo Route::_('index.php?option=com_crmcustserv&task=lead.submit'); ?>" method="post" class="row g-3">
        <div class="col-md-6">
            <label class="form-label" for="first_name"><?php echo Text::_('COM_CRMCUSTSERV_FIRST_NAME'); ?></label>
            <input class="form-control" type="text" id="first_name" name="first_name" maxlength="100" value="<?php echo $e($f['first_name']); ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label" for="last_name"><?php echo Text::_('COM_CRMCUSTSERV_LAST_NAME'); ?> *</label>
            <input class="form-control" type="text" id="last_name" name="last_name" maxlength="100" required value="<?php echo $e($f['last_name']); ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label" for="email"><?php echo Text::_('COM_CRMCUSTSERV_EMAIL'); ?> *</label>
            <input class="form-control" type="email" id="email" name="email" maxlength="255" required value="<?php echo $e($f['email']); ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label" for="phone"><?php echo Text::_('COM_CRMCUSTSERV_PHONE'); ?></label>
            <input class="form-control" type="tel" id="phone" name="phone" maxlength="50" value="<?php echo $e($f['phone']); ?>">
        </div>
        <div class="col-12">
            <label class="form-label" for="company"><?php echo Text::_('COM_CRMCUSTSERV_COMPANY'); ?></label>
            <input class="form-control" type="text" id="company" name="company" maxlength="150" value="<?php echo $e($f['company']); ?>">
        </div>
        <div class="col-12">
            <label class="form-label" for="message"><?php echo Text::_('COM_CRMCUSTSERV_MESSAGE'); ?></label>
            <textarea class="form-control" id="message" name="message" rows="5"><?php echo $e($f['message']); ?></textarea>
        </div>
        <div style="position:absolute;left:-10000px;" aria-hidden="true">
            <label for="website">Website</label>
            <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
        </div>
        <div class="col-12">
            <button class="btn btn-primary" type="submit"><?php echo Text::_('COM_CRMCUSTSERV_SUBMIT'); ?></button>
        </div>
        <?php echo HTMLHelper::_('form.token'); ?>
    </form>
</div>
