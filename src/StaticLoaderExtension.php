<?php

namespace JonoM\EnvironmentAwareness;

use SilverStripe\Control\Controller;
use SilverStripe\Control\Director;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Core\Convert;
use SilverStripe\Core\Extension;
use SilverStripe\Core\Manifest\ModuleLoader;
use SilverStripe\ORM\FieldType\DBHTMLText;

/**
 * When the static publisher (silverstripe/staticpublishqueue) builds a page there is no logged in user,
 * so the notice can't be rendered. Add a loader script that fetches it for whoever views the page.
 */
class StaticLoaderExtension extends Extension
{
    /**
     * @config
     * @var bool
     */
    private static $static_cache_support = true;

    /**
     * User agent sent by the static publisher when it builds pages
     * @config
     * @var string
     */
    private static $static_publisher_user_agent = 'silverstripe/staticpublishqueue';

    public function afterCallActionHandler($request, $action, $result)
    {
        $isHtmlResponse = $result instanceof DBHTMLText ||
            $result instanceof HTTPResponse && strpos((string)$result->getHeader('content-type'), 'text/html') !== false;

        if (!$isHtmlResponse || !$this->isStaticBuild() || !EnvironmentAwareness::EnvironmentLabel()) {
            return $result;
        }

        $module = ModuleLoader::getModule('jonom/silverstripe-environment-awareness');
        $loader = sprintf(
            '<script src="%s" data-environment-notice-url="%s" async></script>',
            Convert::raw2att($module->getResource('javascript/environment-notice-static.js')->getURL()),
            Convert::raw2att(Controller::join_links(Director::baseURL(), 'environment-awareness/notice'))
        );

        $html = $result instanceof DBHTMLText ? $result->getValue() : $result->getBody();
        $html = preg_replace('/(<\/body[^>]*>)/i', $loader . '\\1', $html ?? '');
        if ($result instanceof DBHTMLText) {
            $result->setValue($html);
        } else {
            $result->setBody($html);
        }

        return $result;
    }

    private function isStaticBuild()
    {
        if (!$this->owner->config()->get('static_cache_support')) {
            return false;
        }
        $agent = $this->owner->config()->get('static_publisher_user_agent');

        return $agent && ($_SERVER['HTTP_USER_AGENT'] ?? '') === $agent;
    }
}
