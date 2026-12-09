<?php

namespace Joomla\Registry {
    class Registry
    {
    }
}

namespace Joomla\Module\Login\Site\Helper {
    class LoginHelper
    {
        public static function getReturnUrl($params, $type)
        {
            if (!$params instanceof \Joomla\Registry\Registry || $type !== 'login') {
                throw new \RuntimeException('Unexpected login helper arguments');
            }
            return base64_encode('https://example.test/joomla/index.php?option=com_crmcustserv&view=cases&name=~');
        }
    }
}

namespace Joomla\CMS\Router {
    class Route
    {
        public static function _($url) { return $url; }
    }
}

namespace Joomla\CMS\Language {
    class Text
    {
        public static function _($text) { return $text; }
    }
}

namespace {
    define('_JEXEC', 1);
    class GuestView
    {
        public bool $isLoggedIn = false;
        public array $case = array();

        public function render(string $template): string
        {
            ob_start();
            require $template;
            return ob_get_clean();
        }
    }

    foreach (array('cases', 'newcase', 'supportcase') as $view) {
        $html = (new GuestView())->render(__DIR__ . '/../joomla/com_crmcustserv/site/tmpl/' . $view . '/default.php');
        if (!preg_match('/href="([^"]*view=login[^"]*)"/', $html, $match)) {
            throw new \RuntimeException('Missing login link in ' . $view);
        }
        parse_str(parse_url(html_entity_decode($match[1]), PHP_URL_QUERY), $query);
        $return = base64_decode($query['return'] ?? '', true);
        if ($return !== 'https://example.test/joomla/index.php?option=com_crmcustserv&view=cases&name=~') {
            throw new \RuntimeException('Invalid login return URL in ' . $view);
        }
    }
    echo "Login link tests passed.\n";
}
