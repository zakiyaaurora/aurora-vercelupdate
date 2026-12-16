<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;

class AuditLogController extends Controller
{
    /**
     * GET /api/audit-logs — limit 200
     */
    public function index(): JsonResponse
    {
        return response()->json(
            AuditLog::orderByDesc('created_at')->limit(200)->get()
        );
    }
}
