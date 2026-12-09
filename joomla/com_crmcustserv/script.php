<?php
/**
 * Copyright (C) 2026 Alliance.biz.
 * Licensed under the GNU General Public License version 2 or later.
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

class Com_CrmcustservInstallerScript
{
    private bool $migrateStatus = false;

    public function preflight(string $type, $adapter): bool
    {
        if ($type !== 'update') {
            return true;
        }

        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select($db->quoteName('manifest_cache'))
            ->from($db->quoteName('#__extensions'))
            ->where($db->quoteName('type') . ' = ' . $db->quote('component'))
            ->where($db->quoteName('element') . ' = ' . $db->quote('com_crmcustserv'));
        $manifest = $db->setQuery($query)->loadResult();
        if (!is_string($manifest) || $manifest === '') {
            throw new \RuntimeException('Cannot determine the installed CRMCustServ version.');
        }
        $metadata = json_decode($manifest, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($metadata) || !isset($metadata['version']) || !is_string($metadata['version'])) {
            throw new \RuntimeException('Invalid installed CRMCustServ version information.');
        }
        $this->migrateStatus = version_compare($metadata['version'], '0.1.3', '<=');

        return true;
    }

    public function postflight(string $type, $adapter): bool
    {
        if ($type !== 'update' || !$this->migrateStatus) {
            return true;
        }

        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select($db->quoteName('params'))
            ->from($db->quoteName('#__extensions'))
            ->where($db->quoteName('type') . ' = ' . $db->quote('component'))
            ->where($db->quoteName('element') . ' = ' . $db->quote('com_crmcustserv'));
        $raw = $db->setQuery($query)->loadResult();
        if (!is_string($raw)) {
            throw new \RuntimeException('Cannot read CRMCustServ settings.');
        }
        $params = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($params)) {
            throw new \RuntimeException('Invalid CRMCustServ settings.');
        }
        if (($params['kb_status'] ?? null) !== 'published') {
            return true;
        }

        $params['kb_status'] = 'published_public';
        $query = $db->getQuery(true)
            ->update($db->quoteName('#__extensions'))
            ->set($db->quoteName('params') . ' = ' . $db->quote(json_encode($params, JSON_THROW_ON_ERROR)))
            ->where($db->quoteName('type') . ' = ' . $db->quote('component'))
            ->where($db->quoteName('element') . ' = ' . $db->quote('com_crmcustserv'));
        $db->setQuery($query)->execute();

        return true;
    }

}
