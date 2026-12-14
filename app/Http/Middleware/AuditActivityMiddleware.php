<?php

namespace App\Http\Middleware;

use App\Services\AuditLogService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuditActivityMiddleware
{
    public function __construct(private AuditLogService $auditLogService) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $method = $request->method();
        if (! in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return $response;
        }

        $path = trim($request->path(), '/');
        $parts = explode('/', preg_replace('/^api\/admin\//', '', $path));
        $resource = $parts[0] ?? 'admin';
        $verb = match ($method) {
            'POST' => (($parts[1] ?? '') === 'restore' ? 'restore' : 'create'),
            'PUT', 'PATCH' => (($parts[1] ?? '') === 'users' ? 'assign_users' : 'update'),
            'DELETE' => (($parts[1] ?? '') === 'users' ? 'remove_user' : 'delete'),
        };
        $action = $resource.'.'.$verb;
        $status = $response->getStatusCode();
        $message = $status < 400 ? 'Opération effectuée : '.$action : 'Échec de l’opération : '.$action;

        if ($status >= 400) {
            $this->auditLogService->logWarning($request, $action, $message, $request->user(), null, null, $status);
        } else {
            $this->auditLogService->logSuccess($request, $action, $message, $request->user(), null, null, $status);
        }

        return $response;
    }
}
