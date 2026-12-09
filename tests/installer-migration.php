<?php

namespace Joomla\CMS\Installer {
    class InstallerAdapter
    {
    }

}

namespace Joomla\Database {
    interface DatabaseInterface
    {
    }
}

namespace Joomla\CMS {
    class Factory
    {
        public static $db;

        public static function getContainer()
        {
            return new class {
                public function get($name)
                {
                    return Factory::$db;
                }
            };
        }
    }
}

namespace {
    define('_JEXEC', 1);
    require __DIR__ . '/../joomla/com_crmcustserv/script.php';
    use Joomla\CMS\Factory;
    use Joomla\CMS\Installer\InstallerAdapter;

    class FakeQuery
    {
        public string $column = '';
        public string $value = '';

        public function select($column) { $this->column = $column; return $this; }
        public function from($table) { return $this; }
        public function where($condition) { return $this; }
        public function update($table) { return $this; }
        public function set($value) { $this->value = $value; return $this; }
    }

    class FakeDb
    {
        public string $version = '0.1.3';
        public string $params = '{}';
        public int $writes = 0;
        private FakeQuery $query;

        public function quoteName($value) { return $value; }
        public function quote($value) { return "'" . str_replace("'", "''", $value) . "'"; }
        public function getQuery($new) { return new FakeQuery(); }
        public function setQuery($query) { $this->query = $query; return $this; }
        public function loadResult()
        {
            return $this->query->column === 'manifest_cache'
                ? json_encode(array('version' => $this->version))
                : $this->params;
        }
        public function execute()
        {
            $this->params = str_replace("''", "'", substr($this->query->value, strlen("params = '"), -1));
            $this->writes++;
        }
    }

    function check(bool $condition, string $message): void
    {
        if (!$condition) {
            throw new \RuntimeException($message);
        }
    }

    function runMigration(string $version, array $params, string $type = 'update'): FakeDb
    {
        $db = new FakeDb();
        $db->version = $version;
        $db->params = json_encode($params);
        Factory::$db = $db;
        $installer = new Com_CrmcustservInstallerScript();
        $adapter = new InstallerAdapter();
        $installer->preflight($type, $adapter);
        $installer->postflight($type, $adapter);
        return $db;
    }

    $db = runMigration('0.1.3', array('kb_status' => 'published', 'suitecrm_url' => 'https://example.test'));
    $params = json_decode($db->params, true);
    check($params['kb_status'] === 'published_public', 'Old default was not migrated');
    check($params['suitecrm_url'] === 'https://example.test', 'Unrelated settings changed');
    check($db->writes === 1, 'Expected one migration write');
    check(runMigration('0.1.3', array('kb_status' => 'custom_public'))->writes === 0, 'Custom status changed');
    check(runMigration('0.1.3', array())->writes === 0, 'Missing status changed');
    check(runMigration('0.1.4', array('kb_status' => 'published'))->writes === 0, 'Migration reran on later upgrade');
    check(runMigration('0.1.3', array('kb_status' => 'published'), 'install')->writes === 0, 'Fresh install migrated');
    echo "Installer migration tests passed.\n";
}
