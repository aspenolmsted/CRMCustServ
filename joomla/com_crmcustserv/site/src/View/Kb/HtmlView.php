<?php
/**
 * Copyright (C) 2026 Alliance.biz.
 * Licensed under the GNU General Public License version 2 or later.
 */

namespace Alliance\Component\Crmcustserv\Site\View\Kb;

defined('_JEXEC') or die;

use Alliance\Component\Crmcustserv\Site\Helper\SuiteCrmClient;
use Joomla\CMS\Factory;
use Joomla\CMS\Filter\InputFilter;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

class HtmlView extends BaseHtmlView
{
    public string $search = '';
    public array $articles = array();

    public function display($tpl = null): void
    {
        $app = Factory::getApplication();
        $this->search = trim($app->getInput()->getString('q', ''));

        try {
            $filter = InputFilter::getInstance();
            foreach ((new SuiteCrmClient())->getArticles($this->search) as $article) {
                $text = trim(preg_replace('/\s+/', ' ', strip_tags($filter->clean(html_entity_decode((string) $article['description'], ENT_QUOTES, 'UTF-8'), 'html'))));
                $article['summary'] = mb_strlen($text) > 200 ? mb_substr($text, 0, 200) . '…' : $text;
                $this->articles[] = $article;
            }
        } catch (\Throwable $e) {
            $app->enqueueMessage($e->getMessage(), 'error');
        }

        parent::display($tpl);
    }
}
