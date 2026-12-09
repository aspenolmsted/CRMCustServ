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

$e = static fn ($s): string => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$case = $this->case;
$listUrl = Route::_('index.php?option=com_crmcustserv&view=cases');
?>
<div class="com-crmcustserv-case container my-4">
    <p><a href="<?php echo $listUrl; ?>">&larr; <?php echo Text::_('COM_CRMCUSTSERV_MY_CASES'); ?></a></p>

    <?php if (!$this->isLoggedIn) : ?>
        <div class="alert alert-info">
            <?php echo Text::_('COM_CRMCUSTSERV_LOGIN_REQUIRED'); ?>
            <a href="<?php echo Route::_('index.php?option=com_users&view=login&return=' . urlencode(LoginHelper::getReturnUrl(new Registry(), 'login'))); ?>"><?php echo Text::_('COM_CRMCUSTSERV_LOGIN'); ?></a>
        </div>
    <?php elseif (!empty($case)) : ?>
        <?php $isClosed = strcasecmp((string) $case['state'], 'Closed') === 0; ?>
        <div class="d-flex justify-content-between align-items-start mb-3">
            <h1 class="h3 mb-0">#<?php echo $e($case['case_number']); ?> &ndash; <?php echo $e($case['name']); ?></h1>
            <span class="badge bg-<?php echo $isClosed ? 'secondary' : 'success'; ?>"><?php echo $e($case['state']); ?></span>
        </div>
        <p class="text-muted small"><?php echo Text::_('COM_CRMCUSTSERV_OPENED'); ?>: <?php echo $e($case['date_entered']); ?></p>
        <?php if (trim((string) $case['description']) !== '') : ?>
            <div class="card mb-4"><div class="card-body"><?php echo nl2br($e($case['description'])); ?></div></div>
        <?php endif; ?>

        <h2 class="h5"><?php echo Text::_('COM_CRMCUSTSERV_NOTES'); ?></h2>
        <?php if (empty($this->notes)) : ?>
            <p class="text-muted"><?php echo Text::_('COM_CRMCUSTSERV_NO_NOTES'); ?></p>
        <?php endif; ?>
        <?php foreach ($this->notes as $note) : ?>
            <div class="card mb-2">
                <div class="card-body">
                    <div class="small text-muted mb-1"><?php echo $e($note['name']); ?> &middot; <?php echo $e($note['date_entered']); ?></div>
                    <?php echo nl2br($e($note['description'])); ?>
                </div>
            </div>
        <?php endforeach; ?>

        <?php if (!$isClosed) : ?>
            <form class="mt-4" method="post" action="<?php echo Route::_('index.php?option=com_crmcustserv&task=case.addnote'); ?>">
                <label class="form-label" for="note"><?php echo Text::_('COM_CRMCUSTSERV_ADD_NOTE'); ?></label>
                <textarea class="form-control mb-2" id="note" name="note" rows="4" required></textarea>
                <input type="hidden" name="case_id" value="<?php echo $e($case['id']); ?>">
                <button type="submit" class="btn btn-primary"><?php echo Text::_('COM_CRMCUSTSERV_ADD_NOTE_BUTTON'); ?></button>
                <?php echo HTMLHelper::_('form.token'); ?>
            </form>

            <form class="mt-3" method="post" action="<?php echo Route::_('index.php?option=com_crmcustserv&task=case.close'); ?>"
                  onsubmit="return confirm('<?php echo $e(Text::_('COM_CRMCUSTSERV_CLOSE_CONFIRM')); ?>');">
                <input type="hidden" name="case_id" value="<?php echo $e($case['id']); ?>">
                <button type="submit" class="btn btn-outline-danger"><?php echo Text::_('COM_CRMCUSTSERV_CLOSE_CASE'); ?></button>
                <?php echo HTMLHelper::_('form.token'); ?>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</div>
