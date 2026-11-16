<?php

use App\Http\Middleware\EnsureAdminAccess;
use App\Services\Blog\Blog;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin.access' => EnsureAdminAccess::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Old URLs that DD Management redirects (renamed blog posts and manual redirects) are answered before the 404 page.
        $exceptions->render(function (NotFoundHttpException $exception, Request $request) {
            return app(Blog::class)->redirectFor($request);
        });
    })->create();
