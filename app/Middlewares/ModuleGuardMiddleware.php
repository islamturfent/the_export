<?php

declare(strict_types=1);

namespace App\Middlewares;

use Core\Auth;
use Core\I18n;
use Core\Middleware;
use Core\Request;
use Core\Response;
use Core\ShadowConfig;
use Core\View;

class ModuleGuardMiddleware implements Middleware
{
    public function handle(Request $request, callable $next): mixed
    {
        $uri = $request->getUri();
        $moduleKey = ShadowConfig::resolveModuleForUri($uri);

        if ($moduleKey !== null && !ShadowConfig::isModuleEnabled($moduleKey)) {
            $modules = ShadowConfig::getAllModulesWithMeta();
            $meta = $modules[$moduleKey] ?? null;
            $locale = I18n::getLocale();
            $moduleName = $meta
                ? ($locale === 'tr' ? $meta['name_tr'] : $meta['name_en'])
                : ucfirst($moduleKey);

            if ($request->isAjax() || str_starts_with('/' . trim($uri, '/'), '/api/')) {
                Response::json([
                    'success' => false,
                    'error' => 'Module disabled',
                    'module' => $moduleKey,
                ], 503);
                return null;
            }

            if (!headers_sent()) {
                http_response_code(503);
            }

            $layout = Auth::check() ? 'layouts/app' : 'layouts/main';
            View::render('errors/module_disabled', [
                'title' => ($locale === 'tr' ? 'Modül Devre Dışı' : 'Module Disabled') . ' | ' . __('app_name'),
                'moduleKey' => $moduleKey,
                'moduleName' => $moduleName,
            ], $layout);

            if (php_sapi_name() !== 'cli') {
                exit;
            }
            return null;
        }

        return $next($request);
    }
}
