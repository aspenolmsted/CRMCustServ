# CRMCustServ

Joomla 4/5 component (`com_crmcustserv`) that talks to SuiteCRM 7.x over REST v4_1, in the same style as CRMEvent.

| Feature | Menu item / URL | SuiteCRM module |
|---|---|---|
| Request more info | `index.php?option=com_crmcustserv&view=info` | Leads (`lead_source` = Web Site) |
| My cases (list, create, close, notes) | `view=cases`, `view=newcase`, `view=supportcase&case_id=…` | Cases, Contacts, Notes |
| Knowledge base | `view=kb`, `view=article&article_id=…` | AOK_KnowledgeBase |

## Install
Zip the contents of `joomla/com_crmcustserv` (so `crmcustserv.xml` is at the zip root) and install via Joomla's Extension Manager.
Then set the SuiteCRM URL, API user and password under **Components > CRM Customer Service > Options**.

## Publishing updates
The update feed uses the CRMEvent hosting convention. Publish `joomla/com_crmcustserv/crmcustserv-update.xml` at `https://alliance.biz/joomla/updates/crmcustserv.xml` and the component ZIP at `https://alliance.biz/joomla/packages/com_crmcustserv.zip`. Update the version in both XML files and publish the matching ZIP for each release. The feed and ZIP must be publicly reachable by Joomla for automatic updates to work.

## Extension review
The login links use Joomla's `mod_login` helper to create the return URL. The email-validation method follows CRMEvent's naming pattern to avoid a JAMSS false positive.

## Behavior
- **Case ownership**: a logged-in user sees only cases linked to a SuiteCRM Contact whose email matches their Joomla account email. Every case, note and close action re-checks ownership server-side. Keep Joomla email verification enabled.
- **Creating a case** finds the Contact by email (or creates one) and links it to the new case.
- Case lookups use the REST `get_relationships` endpoint rather than a `contacts_cases` SQL subquery, which SuiteCRM's legacy API query validator rejects. The API user needs access to Contacts and Cases and their relationship; Notes access is also required for case notes.
- If linking a newly created case fails, the case may already exist in SuiteCRM without a Contact link. An administrator should check and link it before retrying to avoid duplicate cases.
- **Closing** sets `status=Closed_Closed`, `state=Closed`. Notes can't be added to closed cases.
- **Notes** are saved in the Notes module with `parent_type=Cases` and a `[Portal] ` name prefix. By default customers only see `[Portal]` notes, so internal staff notes stay private. Switch to "All notes" in Options to show staff replies too (staff must then write only customer-safe notes).
- **Knowledge base** shows only articles whose status equals the "Published status value" option (default `published_public`, SuiteCRM's standard Public status). HTML is sanitized before display. When upgrading from version 0.1.3 or older, a saved `published` value is migrated to `published_public`. If `published` is an intentional custom status key, restore it in Options after upgrading. Other custom status keys are unchanged. Do not select `published_private` unless private articles are intended to be visible to all site visitors.
- The lead form has a CSRF token and a honeypot field.
