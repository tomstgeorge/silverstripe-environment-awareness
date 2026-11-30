<?php

namespace JonoM\EnvironmentAwareness;

use SilverStripe\Control\Controller;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Model\ArrayData;

/**
 * Serves the environment notice for pages that were served from a static cache.
 * Static pages can't know who is viewing them, so a script asks this endpoint instead.
 */
class NoticeController extends Controller
{
    private static $allowed_actions = [];

    public function index(HTTPRequest $request)
    {
        $response = HTTPResponse::create();
        // The response depends on who is logged in, so it must never be cached
        $response->addHeader('Cache-Control', 'no-store, private');
        $response->addHeader('Vary', 'Cookie');

        if (!EnvironmentAwareness::ShowEnvironmentNotice()) {
            return $response->setStatusCode(204);
        }

        $html = ArrayData::create([])
            ->renderWith(['type' => 'Includes', 'JonoM\\EnvironmentAwareness\\EnvironmentNotice'])
            ->getValue();

        $response->addHeader('Content-Type', 'text/html; charset=utf-8');
        $response->setBody($html);

        return $response;
    }
}
