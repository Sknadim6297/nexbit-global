<?php

declare(strict_types=1);

namespace App\Controllers;

class ClientWebsiteController extends BaseController
{
    public function home()
    {
        if (auth()->loggedIn()) {
            $user = auth()->user();
            if ($user !== null && $user->inGroup('admin')) {
                return redirect()->to(site_url('admin/dashboard'));
            }

            return redirect()->to(site_url('member/dashboard'));
        }

        return $this->renderPage('index.html');
    }

    public function about()
    {
        return $this->renderPage('about.html');
    }

    public function businessPlan()
    {
        return $this->renderPage('businessplan.html');
    }

    public function contact()
    {
        return $this->renderPage('contact.html');
    }

    public function legacyPage(string $page)
    {
        $routes = [
            'index'        => '',
            'about'        => 'about',
            'businessplan' => 'business-plan',
            'contact'      => 'contact',
            'login'        => 'login',
            'register'     => 'register',
        ];

        if (! array_key_exists($page, $routes)) {
            return $this->response->setStatusCode(404)->setBody('Not Found');
        }

        return redirect()->to(site_url($routes[$page]));
    }

    public function file(string $path = '', ?string $filename = null)
    {
        if ($filename !== null) {
            $path .= '/' . $filename;
        }

        $path = rawurldecode(str_replace('\\', '/', $path));
        $legacyPages = [
            'index.html'        => '',
            'about.html'        => 'about',
            'businessplan.html' => 'business-plan',
            'contact.html'      => 'contact',
            'login.html'        => 'login',
            'register.html'     => 'register',
        ];

        if (array_key_exists($path, $legacyPages)) {
            return redirect()->to(site_url($legacyPages[$path]));
        }

        $types = [
            'css'  => 'text/css',
            'js'   => 'application/javascript',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'pdf'  => 'application/pdf',
        ];
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if (! isset($types[$extension])) {
            return $this->response->setStatusCode(404)->setBody('Not Found');
        }

        $contents = $this->readWebsiteFile($path);
        if ($contents === null) {
            return $this->response->setStatusCode(404)->setBody('Not Found');
        }

        return $this->response
            ->setContentType($types[$extension])
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody($contents);
    }

    private function renderPage(string $filename)
    {
        $contents = $this->readWebsiteFile($filename);
        if ($contents === null) {
            return $this->response->setStatusCode(404)->setBody('Not Found');
        }

        $rootUrl  = rtrim(site_url(), '/') . '/';
        $assetUrl = rtrim(base_url('site-assets/'), '/') . '/';
        $contents = preg_replace_callback(
            '/href="(index\.html|about\.html|businessplan\.html|contact\.html|login\.html|register\.html|terms\.html|forgot-password\.html)(#[^"]*)?"/',
            static function (array $matches) use ($rootUrl): string {
                $targets = [
                    'index.html'           => '',
                    'about.html'           => 'about',
                    'businessplan.html'    => 'business-plan',
                    'contact.html'         => 'contact',
                    'login.html'           => 'login',
                    'register.html'        => 'register',
                    'terms.html'           => 'about',
                    'forgot-password.html' => 'forgot-password',
                ];
                $target   = $targets[$matches[1]] ?? '';
                $fragment = $matches[2] ?? '';

                if ($matches[1] === 'terms.html' && $fragment === '') {
                    $fragment = '#terms';
                }

                return 'href="' . $rootUrl . $target . $fragment . '"';
            },
            $contents
        ) ?? $contents;

        $contents = str_replace(
            ['href="/register"', 'href="/login"', 'href="/admin/login"', 'href="/forgot-password"'],
            [
                'href="' . site_url('register') . '"',
                'href="' . site_url('login') . '"',
                'href="' . site_url('admin/login') . '"',
                'href="' . site_url('forgot-password') . '"',
            ],
            $contents
        );

        $contents = str_replace(
            ['href="style.css"', 'src="script.js"'],
            ['href="' . $assetUrl . 'style.css"', 'src="' . $assetUrl . 'script.js"'],
            $contents
        );
        $contents = preg_replace_callback(
            '/(src|href)="(img|pdf)\/([^"]+)"/',
            static fn (array $matches): string => $matches[1] . '="' . $assetUrl . $matches[2] . '/' . $matches[3] . '"',
            $contents
        ) ?? $contents;

        return $this->response
            ->setContentType('text/html')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody($contents);
    }

    private function readWebsiteFile(string $path): ?string
    {
        if ($path === '' || str_contains($path, "\0") || str_contains($path, '\\')) {
            return null;
        }

        $root = realpath(ROOTPATH . 'NextBitGlobal');
        $file = $root === false
            ? false
            : realpath($root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path));

        if ($root === false || $file === false || ! is_file($file)
            || ! str_starts_with(strtolower($file), strtolower($root . DIRECTORY_SEPARATOR))) {
            return null;
        }

        $contents = file_get_contents($file);

        return $contents === false ? null : $contents;
    }
}