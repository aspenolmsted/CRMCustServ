<?php
/**
 * Copyright (C) 2026 Alliance.biz.
 * Licensed under the GNU General Public License version 2 or later.
 */

defined('_JEXEC') or die;

use Joomla\CMS\Router\Route;

$optionsUrl = Route::_('index.php?option=com_config&view=component&component=com_crmcustserv');
$e = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
$notSet = '<span class="badge bg-warning text-dark">Not Configured</span>';
?>
<div class="card">
    <div class="card-body">
        <h3>CRMCustServ SuiteCRM Integration</h3>
        <p>Configure the SuiteCRM 7.14 REST v4_1 connection with the <strong>Options</strong> button.</p>
        <table class="table table-bordered" style="max-width: 700px;">
            <tbody>
                <tr><th style="width: 220px;">SuiteCRM Base URL</th><td><?php echo $this->suitecrmUrl !== '' ? $e($this->suitecrmUrl) : $notSet; ?></td></tr>
                <tr><th>API Username</th><td><?php echo $this->suitecrmUser !== '' ? $e($this->suitecrmUser) : $notSet; ?></td></tr>
                <tr><th>Request info (lead)</th><td><code>index.php?option=com_crmcustserv&amp;view=info</code></td></tr>
                <tr><th>My cases</th><td><code>index.php?option=com_crmcustserv&amp;view=cases</code></td></tr>
                <tr><th>Knowledge base</th><td><code>index.php?option=com_crmcustserv&amp;view=kb</code></td></tr>
            </tbody>
        </table>
        <a href="<?php echo $optionsUrl; ?>" class="btn btn-primary">Configure SuiteCRM API Settings</a>
    </div>
</div>
