<?php

namespace Joomla\Registry {
    class Registry
    {
        private array $values;

        public function __construct(array $values = array())
        {
            $this->values = $values;
        }

        public function get($key, $default = null)
        {
            return $this->values[$key] ?? $default;
        }
    }
}

namespace Joomla\CMS\Http {
    class HttpFactory
    {
        public function getHttp()
        {
            return new FakeHttp();
        }
    }

    class FakeHttp
    {
        public function post($url, $data)
        {
            $request = json_decode($data['rest_data'], true);
            if ($data['method'] === 'login') {
                $result = array('id' => 'session');
            } elseif ($data['method'] === 'get_entry_list' && $request['module_name'] === 'AOK_KnowledgeBase') {
                $query = $request['query'];
                if (!preg_match("/aok_knowledgebase\\.status = '([^']+)'/", $query, $status)) {
                    throw new \RuntimeException('Missing status filter');
                }
                preg_match("/aok_knowledgebase\\.id = '([^']+)'/", $query, $id);
                preg_match("/aok_knowledgebase\\.name LIKE '%([^']*)%'/", $query, $titleSearch);
                preg_match("/aok_knowledgebase\\.description LIKE '%([^']*)%'/", $query, $descriptionSearch);
                $articles = array(
                    array('id' => 'public-1', 'status' => 'published_public', 'name' => 'Getting started', 'description' => 'Installation help'),
                    array('id' => 'private-1', 'status' => 'published_private', 'name' => 'Private help', 'description' => 'Internal installation'),
                    array('id' => 'draft-1', 'status' => 'Draft', 'name' => 'Draft help', 'description' => 'Installation draft'),
                    array('id' => 'custom-1', 'status' => 'published', 'name' => 'Custom help', 'description' => 'Custom article'),
                );
                $entries = array();
                foreach ($articles as $article) {
                    if ($article['status'] !== $status[1]
                        || (!empty($id) && $article['id'] !== $id[1])
                        || ((!empty($titleSearch) || !empty($descriptionSearch))
                            && (empty($titleSearch) || stripos($article['name'], $titleSearch[1]) === false)
                            && (empty($descriptionSearch) || stripos($article['description'], $descriptionSearch[1]) === false))) {
                        continue;
                    }
                    $fields = array();
                    foreach ($article as $name => $value) {
                        $fields[$name] = array('name' => $name, 'value' => $value);
                    }
                    $entries[] = array('id' => $article['id'], 'name_value_list' => $fields);
                }
                $result = array('entry_list' => $entries);
            } else {
                throw new \RuntimeException('Unexpected API request');
            }

            return (object) array('code' => 200, 'body' => json_encode($result));
        }
    }
}

namespace {
    define('_JEXEC', 1);
    require __DIR__ . '/../joomla/com_crmcustserv/site/src/Helper/SuiteCrmClient.php';

    use Alliance\Component\Crmcustserv\Site\Helper\SuiteCrmClient;
    use Joomla\Registry\Registry;

    function check(bool $condition, string $message): void
    {
        if (!$condition) {
            throw new \RuntimeException($message);
        }
    }

    $crm = new SuiteCrmClient(new Registry(array('suitecrm_url' => 'https://example.test')));
    check(array_column($crm->getArticles(), 'id') === array('public-1'), 'List must include only public articles');
    check(array_column($crm->getArticles('started'), 'id') === array('public-1'), 'Title search failed');
    check(array_column($crm->getArticles('installation'), 'id') === array('public-1'), 'Description search exposed private articles or missed public ones');
    check($crm->getArticles('missing') === array(), 'Unexpected search results');
    check($crm->getArticle('public-1')['id'] === 'public-1', 'Public article not found');
    foreach (array('private-1', 'draft-1') as $id) {
        try {
            $crm->getArticle($id);
            throw new \RuntimeException('Non-public article was accessible');
        } catch (\RuntimeException $e) {
            check($e->getMessage() === 'Article not found.', 'Unexpected article access result');
        }
    }

    $custom = new SuiteCrmClient(new Registry(array('suitecrm_url' => 'https://example.test', 'kb_status' => 'published')));
    check(array_column($custom->getArticles('custom'), 'id') === array('custom-1'), 'Explicit custom status was not preserved');
    check($custom->getArticle('custom-1')['id'] === 'custom-1', 'Custom status article not found');
    echo "Knowledge base tests passed.\n";
}
