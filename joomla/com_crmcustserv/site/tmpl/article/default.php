<?php
/**
 * Copyright (C) 2026 Alliance.biz.
 * Licensed under the GNU General Public License version 2 or later.
 */

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

$e = static fn ($s): string => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
?>
<div class="com-crmcustserv-article container my-4">
    <p><a href="<?php echo Route::_('index.php?option=com_crmcustserv&view=kb'); ?>">&larr; <?php echo Text::_('COM_CRMCUSTSERV_KB'); ?></a></p>
    <?php if (!empty($this->article)) : ?>
        <h1 class="h3"><?php echo $e($this->article['name']); ?></h1>
        <p class="text-muted small"><?php echo $e($this->article['date_modified']); ?></p>
        <div class="kb-body"><?php echo $this->body; ?></div>
    <?php endif; ?>
</div>
