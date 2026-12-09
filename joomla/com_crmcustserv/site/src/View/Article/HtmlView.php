<?php
/**
 * Copyright (C) 2026 Alliance.biz.
 * Licensed under the GNU General Public License version 2 or later.
 */

namespace Alliance\Component\Crmcustserv\Site\View\Article;

defined('_JEXEC') or die;

use Alliance\Component\Crmcustserv\Site\Helper\SuiteCrmClient;
use Joomla\CMS\Factory;
use Joomla\CMS\Filter\InputFilter;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

class HtmlView extends BaseHtmlView
{
    public array $article = array();
    public string $body = '';

    public function display($tpl = null): void
    {
        $app = Factory::getApplication();

        try {
            $this->article = (new SuiteCrmClient())->getArticle($app->getInput()->getString('article_id', ''));
            $html = html_entity_decode((string) $this->article['description'], ENT_QUOTES, 'UTF-8');
            $this->body = InputFilter::getInstance(array(), array(), 1, 1)->clean($html, 'html');
        } catch (\Throwable $e) {
            $app->enqueueMessage($e->getMessage(), 'error');
        }

        parent::display($tpl);
    }
}
