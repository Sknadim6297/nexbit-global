<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class ClientDemoFilter implements FilterInterface
{
    private const MESSAGE = 'This feature will be available soon.';

    public function before(RequestInterface $request, $arguments = null)
    {
        if (! config('ClientDemo')->enabled) {
            return null;
        }

        $path = trim(uri_string(), '/');
        $method = strtoupper($request->getMethod());

        $isClientSiteFile = preg_match('#^(?:index|about|businessplan|contact|login|register)\.html$#', $path) === 1
            || preg_match('#^NextBitGlobal/(?:index|about|businessplan|contact|login|register)\.html$#', $path) === 1
            || preg_match('#^(?:site-assets|NextBitGlobal)/(?:style\.css|script\.js|img/[\w.-]+|pdf/[\w.-]+)$#', $path) === 1;

        if ($method === 'GET' && $isClientSiteFile) {
            return null;
        }

        $allowed = [
            'GET' => [
                '', 'about', 'business-plan', 'contact', 'login', 'admin/login', 'admin/dashboard', 'admin/members',
                'admin/members/active', 'admin/members/inactive', 'admin/members/create',
                'member/dashboard', 'member/profile',
            ],
            'POST' => [
                'login', 'admin/login', 'admin/members', 'member/profile', 'api/sponsor-lookup',
            ],
        ];

        $allowedMemberDetails = $method === 'GET'
            && preg_match('#^admin/members/[^/]+$#', $path) === 1;

        if ($allowedMemberDetails
            || in_array($path, $allowed[$method] ?? [], true)
            || (in_array($method, ['GET', 'POST'], true) && in_array($path, ['logout', 'admin/logout'], true))) {
            return null;
        }

        if (str_contains(strtolower($request->getHeaderLine('Accept')), 'application/json') || $request->isAJAX()) {
            return service('response')->setStatusCode(403)->setJSON(['message' => self::MESSAGE]);
        }

        $target = str_starts_with($path, 'admin/') ? 'admin/dashboard' : 'member/dashboard';

        return redirect()->to(site_url($target))->with('warning', self::MESSAGE);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}