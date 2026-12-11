<?php

use App\Exceptions\ApiException;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureValidatedDevice;
use App\Http\Middleware\RequestId;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(prepend: [RequestId::class]);

       
        // Security headers on every response (web + api)
        $middleware->append(SecurityHeaders::class);

        // Only when the server is behind nginx / Cloudflare / a load balancer, remove the // below.
        // Without this, every user looks like the same IP address.
        // $middleware->trustProxies(at: '*');

        $middleware->alias([
            'active' => EnsureAccountIsActive::class,
            'device' => EnsureValidatedDevice::class,
            'admin' => EnsureAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReport(ApiException::class);
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());

        $exceptions->render(fn (ApiException $e) => response()->json(['message' => $e->getMessage()], $e->status));

        $exceptions->render(fn (ValidationException $e) => response()->json(['message' => $e->validator->errors()->first()], 400));

        $exceptions->render(fn (AuthenticationException $e) => response()->json(['message' => 'Please sign in first.'], 401));

        // MySQL "duplicate entry" -> 409, message chosen by constraint name
        $exceptions->render(function (QueryException $e) {
            if (($e->errorInfo[1] ?? null) !== 1062) {
                return null;
            }

            $messages = [
                'uq_employees_device' => 'This phone is already registered to another employee. Please contact your administrator.',
                'uq_one_sign_in_out_per_day' => 'This action has already been recorded.',
                'uq_one_active_leave_per_date' => 'You already have a leave request for this date',
                'uq_one_pending_device_request' => 'You already have a pending device change request.',
                'uq_employees_username' => 'This username is already taken.',
            ];

            foreach ($messages as $constraint => $message) {
                if (str_contains($e->getMessage(), $constraint)) {
                    return response()->json(['message' => $message], 409);
                }
            }

            return response()->json(['message' => 'This record already exists.'], 409);
        });

        $exceptions->render(function (HttpExceptionInterface $e) {
            $message = $e instanceof NotFoundHttpException || $e->getStatusCode() === 405
                ? 'Route not found'
                : ($e->getMessage() ?: 'Request failed');

            return response()->json(['message' => $message], $e->getStatusCode());
        });

        // Everything else: 500. The real error goes to storage/logs.
        $exceptions->render(function (Throwable $e) {
            if (config('app.debug')) {
                return null; // show the full error in development
            }

            return response()->json(['message' => 'Something went wrong on the server'], 500);
        });
    })->create();