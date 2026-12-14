<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'permission' => \App\Http\Middleware\CheckPermission::class,
            'audit.trail' => \App\Http\Middleware\RecordAuditTrail::class,
            'student.api' => \App\Http\Middleware\EnsureStudentApiAccount::class,
            'platform.admin' => \App\Http\Middleware\EnsurePlatformAdmin::class,
            'mobile.feature' => \App\Http\Middleware\EnsureMobileFeatureAvailable::class,
        ]);

        $middleware->appendToGroup('web', \App\Http\Middleware\SetLocale::class);
        $middleware->appendToGroup('web', \App\Http\Middleware\RecordAuditTrail::class);
        $middleware->appendToGroup('api', \App\Http\Middleware\RecordAuditTrail::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
