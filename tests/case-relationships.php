<?php

namespace Joomla\Registry {
    class Registry
    {
        public function get($key, $default = null)
        {
            return $default;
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
        public static array $requests = array();
        public static $handler;

        public function post($url, $data)
        {
            $method = $data['method'];
            $request = json_decode($data['rest_data'], true);
            self::$requests[] = array($method, $request);
            $body = (self::$handler)($method, $request);
            return (object) array('code' => 200, 'body' => json_encode($body));
        }
    }
}

namespace {
    define('_JEXEC', 1);
    require __DIR__ . '/../joomla/com_crmcustserv/site/src/Helper/SuiteCrmClient.php';

    use Alliance\Component\Crmcustserv\Site\Helper\SuiteCrmClient;
    use Joomla\CMS\Http\FakeHttp;
    use Joomla\Registry\Registry;

    function entry(string $id, array $fields = array()): array
    {
        $values = array();
        foreach ($fields as $name => $value) {
            $values[$name] = array('name' => $name, 'value' => $value);
        }
        return array('id' => $id, 'name_value_list' => $values);
    }

    function check(bool $condition, string $message): void
    {
        if (!$condition) {
            throw new \RuntimeException($message);
        }
    }

    function client(): SuiteCrmClient
    {
        return new SuiteCrmClient(new class extends Registry {
            public function get($key, $default = null)
            {
                return $key === 'suitecrm_url' ? 'https://example.test' : $default;
            }
        });
    }

    FakeHttp::$handler = static function ($method, $request) {
        if ($method === 'login') {
            return array('id' => 'session');
        }
        if ($method === 'get_entry_list' && $request['module_name'] === 'Contacts') {
            return array('entry_list' => array(entry('contact-1'), entry('contact-2')));
        }
        if ($method === 'get_relationships') {
            check($request['link_field_name'] === 'cases', 'Wrong relationship');
            $id = $request['module_id'] === 'contact-1' ? 'case-1' : 'case-2';
            $query = $request['related_module_query'];
            return array('entry_list' => $query === '' || $query === "cases.id = '{$id}'"
                ? array(entry($id)) : array());
        }
        if ($method === 'get_entry_list' && $request['module_name'] === 'Cases') {
            check(stripos($request['query'], 'select') === false, 'Case query contains a subquery');
            $entries = array();
            foreach (array('case-1' => '2025-01-01', 'case-2' => '2026-01-01') as $id => $date) {
                if (strpos($request['query'], "'{$id}'") !== false) {
                    $entries[] = entry($id, array('date_entered' => $date, 'state' => 'Open'));
                }
            }
            return array('entry_list' => $entries);
        }
        if ($method === 'set_entry') {
            return array('id' => 'new-case');
        }
        if ($method === 'set_relationship') {
            return array('created' => 1, 'failed' => 0, 'deleted' => 0);
        }
        throw new \RuntimeException('Unexpected request: ' . $method);
    };

    $crm = client();
    $cases = $crm->getCases('customer@example.test');
    check(array_column($cases, 'id') === array('case-2', 'case-1'), 'Cases must include both contacts, ordered newest first');
    check($crm->getOwnedCase('case-1', 'customer@example.test')['id'] === 'case-1', 'Owned case not returned');
    try {
        $crm->getOwnedCase('other-case', 'customer@example.test');
        throw new \RuntimeException('Unowned case accepted');
    } catch (\RuntimeException $e) {
        check($e->getMessage() === 'Case not found.', 'Unexpected ownership error');
    }
    check($crm->createCase('customer@example.test', 'Customer', 'Subject', 'Details') === 'new-case', 'Case creation failed');

    $previous = FakeHttp::$handler;
    FakeHttp::$handler = static function ($method, $request) use ($previous) {
        if ($method === 'set_relationship') {
            return array('created' => 0, 'failed' => 1, 'deleted' => 0);
        }
        return $previous($method, $request);
    };
    try {
        client()->createCase('customer@example.test', 'Customer', 'Subject', 'Details');
        throw new \RuntimeException('Failed relationship reported as success');
    } catch (\RuntimeException $e) {
        check(strpos($e->getMessage(), 'new-case') !== false, 'Missing orphaned case ID');
    }

    FakeHttp::$handler = static function ($method, $request) use ($previous) {
        if ($method === 'get_relationships') {
            return array('name' => 'Access Denied', 'number' => 40, 'description' => 'You do not have access');
        }
        return $previous($method, $request);
    };
    try {
        client()->getCases('customer@example.test');
        throw new \RuntimeException('Access denial reported as success');
    } catch (\RuntimeException $e) {
        check(strpos($e->getMessage(), 'get_relationships for Contacts') !== false, 'Missing API error context');
    }

    FakeHttp::$handler = static function ($method, $request) use ($previous) {
        if ($method === 'get_entry_list' && $request['module_name'] === 'Contacts') {
            return array('entry_list' => array(entry('contact-1')));
        }
        if ($method === 'get_relationships') {
            $entries = array();
            $count = $request['offset'] === 0 ? 200 : ($request['offset'] === 200 ? 1 : 0);
            for ($i = 0; $i < $count; $i++) {
                $entries[] = entry('case-' . ($request['offset'] + $i));
            }
            return array('entry_list' => $entries);
        }
        if ($method === 'get_entry_list' && $request['module_name'] === 'Cases') {
            preg_match_all("/'([^']+)'/", $request['query'], $matches);
            return array('entry_list' => array_map(static function ($id) {
                return entry($id, array('date_entered' => '2025-01-01'));
            }, array_slice($matches[1], $request['offset'], $request['max_results'])));
        }
        return $previous($method, $request);
    };
    check(count(client()->getCases('customer@example.test')) === 201, 'Relationship pagination lost cases');

    echo "Case relationship tests passed.\n";
}
