<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(\App\Http\Middleware\SecurityHeaders::class);
        $middleware->encryptCookies(except: ['nav_group']); // la escribe el menú en el navegador
        $middleware->web(append: [\App\Http\Middleware\AuditRequest::class, \App\Http\Middleware\RequirePasswordChange::class, \App\Http\Middleware\SendPresheetReminders::class]);
        $middleware->prependToPriorityList(\Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class, \App\Http\Middleware\AuditRequest::class);
        $middleware->alias([
            'admin' => \App\Http\Middleware\AdminOnly::class,
            'chat' => \App\Http\Middleware\ChatAccessMiddleware::class,
            'department' => \App\Http\Middleware\DepartmentMiddleware::class,
            'impersonation-preview' => \App\Http\Middleware\ImpersonationPreviewMiddleware::class,
            'module' => \App\Http\Middleware\ModuleActionMiddleware::class,
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'section' => \App\Http\Middleware\SectionAccessMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
