<?php
/**
 * Copyright (C) 2026 Alliance.biz.
 * Licensed under the GNU General Public License version 2 or later.
 */

namespace Alliance\Component\Crmcustserv\Site\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Http\HttpFactory;
use Joomla\Registry\Registry;

class SuiteCrmClient
{
    public const PORTAL_NOTE_PREFIX = '[Portal] ';

    private Registry $params;
    private ?string $sessionId = null;

    public function __construct(?Registry $params = null)
    {
        $this->params = $params ?: ComponentHelper::getParams('com_crmcustserv');
    }

    // ---------------------------------------------------------------- transport

    private function getBaseUrl(): string
    {
        $rawUrl = trim((string) $this->params->get('suitecrm_url', ''));
        $baseUrl = preg_replace('#/(index\.php|service/v4_1/rest\.php)$#i', '', rtrim($rawUrl, '/'));
        if ($baseUrl === '') {
            throw new \RuntimeException('SuiteCRM URL is not configured in CRMCustServ component options.');
        }
        return $baseUrl;
    }

    private function call(string $method, array $restData): array
    {
        $http = (new HttpFactory())->getHttp();
        $response = $http->post($this->getBaseUrl() . '/service/v4_1/rest.php', array(
            'method'        => $method,
            'input_type'    => 'JSON',
            'response_type' => 'JSON',
            'rest_data'     => json_encode($restData),
        ));

        if ($response->code !== 200) {
            throw new \RuntimeException('SuiteCRM API HTTP error ' . $response->code);
        }

        $decoded = json_decode((string) $response->body, true);
        if (!is_array($decoded)) {
            throw new \RuntimeException('Invalid JSON response from SuiteCRM.');
        }

        if (isset($decoded['name'], $decoded['number']) && !isset($decoded['id']) && !isset($decoded['entry_list'])) {
            $module = isset($restData['module_name']) ? ' for ' . $restData['module_name'] : '';
            throw new \RuntimeException(
                'SuiteCRM API error while calling ' . $method . $module . ': ' . ($decoded['description'] ?? $decoded['name'])
            );
        }

        return $decoded;
    }

    private function login(): string
    {
        if ($this->sessionId !== null) {
            return $this->sessionId;
        }

        $res = $this->call('login', array(
            'user_auth' => array(
                'user_name' => (string) $this->params->get('suitecrm_user', ''),
                'password'  => md5((string) $this->params->get('suitecrm_password', '')),
            ),
            'application_name' => 'Joomla_CRMCustServ',
        ));

        if (empty($res['id'])) {
            throw new \RuntimeException('Failed to authenticate with SuiteCRM.');
        }

        return $this->sessionId = (string) $res['id'];
    }

    private function flattenEntryList(array $apiResponse): array
    {
        $rows = array();
        foreach ($apiResponse['entry_list'] ?? array() as $entry) {
            $item = array('id' => (string) ($entry['id'] ?? ''));
            foreach ($entry['name_value_list'] ?? array() as $field => $meta) {
                $item[$field] = $meta['value'] ?? '';
            }
            $rows[] = $item;
        }
        return $rows;
    }

    private function getEntryList(string $module, string $query, array $fields, string $orderBy = ''): array
    {
        $session = $this->login();
        $rows = array();
        $offset = 0;

        do {
            $res = $this->call('get_entry_list', array(
                'session'                   => $session,
                'module_name'               => $module,
                'query'                     => $query,
                'order_by'                  => $orderBy,
                'offset'                    => $offset,
                'select_fields'             => $fields,
                'link_name_to_fields_array' => array(),
                'max_results'               => 200,
                'deleted'                   => 0,
            ));

            $page = $this->flattenEntryList($res);
            $rows = array_merge($rows, $page);
            $nextOffset = isset($res['next_offset']) ? (int) $res['next_offset'] : $offset + count($page);

            if (count($page) < 200 || $nextOffset <= $offset) {
                break;
            }
            $offset = $nextOffset;
        } while (true);

        return $rows;
    }

    /** Creates or updates a record and returns its id. */
    private function setEntry(string $module, array $values): string
    {
        $nameValues = array();
        foreach ($values as $name => $value) {
            $nameValues[] = array('name' => $name, 'value' => (string) $value);
        }

        $res = $this->call('set_entry', array(
            'session'         => $this->login(),
            'module_name'     => $module,
            'name_value_list' => $nameValues,
        ));

        if (empty($res['id'])) {
            throw new \RuntimeException('SuiteCRM did not return an id when saving ' . $module . '.');
        }

        return (string) $res['id'];
    }

    // ---------------------------------------------------------------- helpers

    private function safeId(string $id): string
    {
        return preg_replace('/[^a-zA-Z0-9\-]/', '', $id);
    }

    private function sqlEscape(string $value): string
    {
        return str_replace(array('\\', "'"), array('\\\\', "''"), $value);
    }

    private function idList(array $ids): string
    {
        return "'" . implode("','", array_map(array($this, 'safeId'), $ids)) . "'";
    }

    private function validateEmail(string $email): string
    {
        $email = trim($email);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException('A valid email address is required.');
        }
        return $email;
    }

    // ---------------------------------------------------------------- leads

    /**
     * @param array{first_name?:string,last_name:string,email:string,phone?:string,company?:string,message?:string} $payload
     */
    public function createLead(array $payload): string
    {
        $email = $this->validateEmail((string) ($payload['email'] ?? ''));
        $lastName = trim((string) ($payload['last_name'] ?? ''));
        if ($lastName === '') {
            throw new \RuntimeException('Last name is required.');
        }

        return $this->setEntry('Leads', array(
            'first_name'   => trim((string) ($payload['first_name'] ?? '')),
            'last_name'    => $lastName,
            'email1'       => $email,
            'phone_work'   => trim((string) ($payload['phone'] ?? '')),
            'account_name' => trim((string) ($payload['company'] ?? '')),
            'description'  => trim((string) ($payload['message'] ?? '')),
            'lead_source'  => (string) $this->params->get('lead_source', 'Web Site'),
            'status'       => (string) $this->params->get('lead_status', 'New'),
        ));
    }

    // ---------------------------------------------------------------- contacts

    /** @return string[] */
    public function getContactIdsByEmail(string $email): array
    {
        $email = $this->validateEmail($email);
        $caps = $this->sqlEscape(strtoupper($email));

        $rows = $this->getEntryList(
            'Contacts',
            "contacts.id IN (
                SELECT eabr.bean_id
                FROM email_addr_bean_rel eabr
                INNER JOIN email_addresses ea ON ea.id = eabr.email_address_id
                WHERE eabr.bean_module = 'Contacts'
                    AND eabr.deleted = 0
                    AND ea.deleted = 0
                    AND ea.email_address_caps = '{$caps}'
            )",
            array('id')
        );

        return array_values(array_filter(array_column($rows, 'id')));
    }

    private function findOrCreateContact(string $email, string $fullName): string
    {
        $ids = $this->getContactIdsByEmail($email);
        if (!empty($ids)) {
            return $ids[0];
        }

        $fullName = trim($fullName);
        $parts = preg_split('/\s+/', $fullName, 2) ?: array();
        $first = count($parts) > 1 ? $parts[0] : '';
        $last = count($parts) > 1 ? $parts[1] : ($fullName !== '' ? $fullName : $email);

        return $this->setEntry('Contacts', array(
            'first_name'  => $first,
            'last_name'   => $last,
            'email1'      => $email,
            'lead_source' => (string) $this->params->get('lead_source', 'Web Site'),
        ));
    }

    // ---------------------------------------------------------------- cases

    private function getRelatedCaseIds(array $contactIds, string $caseId = ''): array
    {
        $ids = array();
        foreach ($contactIds as $contactId) {
            $offset = 0;
            do {
                $response = $this->call('get_relationships', array(
                    'session' => $this->login(),
                    'module_name' => 'Contacts',
                    'module_id' => $contactId,
                    'link_field_name' => 'cases',
                    'related_module_query' => $caseId === '' ? '' : "cases.id = '{$caseId}'",
                    'related_fields' => array('id'),
                    'related_module_link_name_to_fields_array' => array(),
                    'deleted' => 0,
                    'order_by' => 'cases.id ASC',
                    'offset' => $offset,
                    'limit' => 200,
                ));
                if (!isset($response['entry_list']) || !is_array($response['entry_list'])) {
                    throw new \RuntimeException('Invalid SuiteCRM case relationship response.');
                }
                $page = $this->flattenEntryList($response);
                foreach ($page as $case) {
                    $id = (string) $case['id'];
                    if ($id === '' || $this->safeId($id) !== $id) {
                        throw new \RuntimeException('Invalid SuiteCRM case ID in relationship response.');
                    }
                    $ids[$id] = $id;
                }
                $offset += count($page);
            } while (count($page) === 200);
        }

        return array_values($ids);
    }

    private function caseFields(): array
    {
        return array('id', 'case_number', 'name', 'description', 'status', 'state', 'priority', 'date_entered', 'date_modified');
    }

    public function getCases(string $email): array
    {
        $contactIds = $this->getContactIdsByEmail($email);
        if (empty($contactIds)) {
            return array();
        }

        $caseIds = $this->getRelatedCaseIds($contactIds);
        $cases = array();
        foreach (array_chunk($caseIds, 200) as $ids) {
            $cases = array_merge($cases, $this->getEntryList(
                'Cases',
                'cases.id IN (' . $this->idList($ids) . ')',
                $this->caseFields(),
                'cases.date_entered DESC'
            ));
        }
        usort($cases, static function (array $a, array $b): int {
            return strcmp((string) ($b['date_entered'] ?? ''), (string) ($a['date_entered'] ?? ''));
        });

        return $cases;
    }

    /** Returns the case only when it belongs to a contact with this email. */
    public function getOwnedCase(string $caseId, string $email): array
    {
        if ($caseId === '' || $this->safeId($caseId) !== $caseId) {
            throw new \RuntimeException('Case not found.');
        }
        $contactIds = $this->getContactIdsByEmail($email);
        if (empty($contactIds) || !in_array($caseId, $this->getRelatedCaseIds($contactIds, $caseId), true)) {
            throw new \RuntimeException('Case not found.');
        }

        $rows = $this->getEntryList(
            'Cases',
            "cases.id = '{$caseId}'",
            $this->caseFields()
        );
        if (empty($rows)) {
            throw new \RuntimeException('Case not found.');
        }

        return $rows[0];
    }

    public function createCase(string $email, string $fullName, string $subject, string $description): string
    {
        $email = $this->validateEmail($email);
        $subject = trim($subject);
        if ($subject === '') {
            throw new \RuntimeException('A subject is required.');
        }

        $contactId = $this->findOrCreateContact($email, $fullName);
        $caseId = $this->setEntry('Cases', array(
            'name'        => $subject,
            'description' => trim($description),
            'status'      => 'Open_New',
            'state'       => 'Open',
            'priority'    => (string) $this->params->get('default_priority', 'P2'),
        ));

        try {
            $relationship = $this->call('set_relationship', array(
                'session'         => $this->login(),
                'module_name'     => 'Cases',
                'module_id'       => $caseId,
                'link_field_name' => 'contacts',
                'related_ids'     => array($contactId),
                'name_value_list' => array(),
                'delete'          => 0,
            ));
        } catch (\Throwable $e) {
            throw new \RuntimeException(
                'The case was created but its contact link could not be confirmed. Contact support with case ID ' . $caseId . '.',
                0,
                $e
            );
        }
        if (!isset($relationship['created'], $relationship['failed'])
            || (int) $relationship['created'] !== 1 || (int) $relationship['failed'] !== 0) {
            throw new \RuntimeException(
                'The case was created but could not be linked to your contact. Contact support with case ID ' . $caseId . '.'
            );
        }

        return $caseId;
    }

    public function closeCase(string $caseId, string $email): void
    {
        $case = $this->getOwnedCase($caseId, $email);
        if (strcasecmp((string) $case['state'], 'Closed') === 0) {
            return;
        }

        $this->setEntry('Cases', array(
            'id'     => $case['id'],
            'status' => 'Closed_Closed',
            'state'  => 'Closed',
        ));
    }

    // ---------------------------------------------------------------- notes

    public function getNotes(string $caseId, string $email): array
    {
        $case = $this->getOwnedCase($caseId, $email);

        $query = "notes.parent_type = 'Cases' AND notes.parent_id = '" . $this->safeId($case['id']) . "'";
        if ((string) $this->params->get('note_visibility', 'portal_only') !== 'all') {
            $query .= " AND notes.name LIKE '" . $this->sqlEscape(self::PORTAL_NOTE_PREFIX) . "%'";
        }

        $notes = $this->getEntryList('Notes', $query, array('id', 'name', 'description', 'date_entered'), 'notes.date_entered ASC');
        foreach ($notes as &$note) {
            if (strpos((string) $note['name'], self::PORTAL_NOTE_PREFIX) === 0) {
                $note['name'] = substr((string) $note['name'], strlen(self::PORTAL_NOTE_PREFIX));
            }
        }

        return $notes;
    }

    public function addNote(string $caseId, string $email, string $fullName, string $text): string
    {
        $text = trim($text);
        if ($text === '') {
            throw new \RuntimeException('A note cannot be empty.');
        }

        $case = $this->getOwnedCase($caseId, $email);
        if (strcasecmp((string) $case['state'], 'Closed') === 0) {
            throw new \RuntimeException('Notes cannot be added to a closed case.');
        }

        $contactIds = $this->getContactIdsByEmail($email);

        return $this->setEntry('Notes', array(
            'name'        => self::PORTAL_NOTE_PREFIX . ($fullName !== '' ? $fullName : $email),
            'description' => $text,
            'parent_type' => 'Cases',
            'parent_id'   => $case['id'],
            'contact_id'  => $contactIds[0] ?? '',
        ));
    }

    // ---------------------------------------------------------------- knowledge base

    private function kbStatusQuery(): string
    {
        $status = $this->sqlEscape((string) $this->params->get('kb_status', 'published_public'));
        return "aok_knowledgebase.status = '{$status}'";
    }

    public function getArticles(string $search = ''): array
    {
        $query = $this->kbStatusQuery();
        $search = trim($search);
        if ($search !== '') {
            $like = str_replace(array('%', '_'), array('\\%', '\\_'), $this->sqlEscape($search));
            $query .= " AND (aok_knowledgebase.name LIKE '%{$like}%' OR aok_knowledgebase.description LIKE '%{$like}%')";
        }

        return $this->getEntryList('AOK_KnowledgeBase', $query, array('id', 'name', 'description', 'date_modified'), 'aok_knowledgebase.name ASC');
    }

    public function getArticle(string $id): array
    {
        $id = $this->safeId($id);
        $rows = $id === '' ? array() : $this->getEntryList(
            'AOK_KnowledgeBase',
            "aok_knowledgebase.id = '{$id}' AND " . $this->kbStatusQuery(),
            array('id', 'name', 'description', 'date_modified')
        );
        if (empty($rows)) {
            throw new \RuntimeException('Article not found.');
        }

        return $rows[0];
    }
}
