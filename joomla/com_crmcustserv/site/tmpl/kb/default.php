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
<div class="com-crmcustserv-kb container my-4">
    <h1 class="h3 mb-3"><?php echo Text::_('COM_CRMCUSTSERV_KB'); ?></h1>

    <form class="row g-2 mb-4" method="get" action="<?php echo Route::_('index.php'); ?>">
        <input type="hidden" name="option" value="com_crmcustserv">
        <input type="hidden" name="view" value="kb">
        <div class="col">
            <input class="form-control" type="search" name="q" value="<?php echo $e($this->search); ?>" placeholder="<?php echo $e(Text::_('COM_CRMCUSTSERV_KB_SEARCH')); ?>">
        </div>
        <div class="col-auto"><button class="btn btn-primary" type="submit"><?php echo Text::_('COM_CRMCUSTSERV_SEARCH'); ?></button></div>
    </form>

    <?php if (empty($this->articles)) : ?>
        <div class="alert alert-info"><?php echo Text::_('COM_CRMCUSTSERV_KB_EMPTY'); ?></div>
    <?php else : ?>
        <div class="list-group">
            <?php foreach ($this->articles as $article) : ?>
                <a class="list-group-item list-group-item-action" href="<?php echo Route::_('index.php?option=com_crmcustserv&view=article&article_id=' . urlencode($article['id'])); ?>">
                    <h2 class="h6 mb-1"><?php echo $e($article['name']); ?></h2>
                    <p class="mb-0 small text-muted"><?php echo $e($article['summary']); ?></p>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
