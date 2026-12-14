<?php

namespace App\Http\Controllers\AuditLog;

use App\Http\Controllers\Controller;
use App\Http\Requests\AuditLog\IndexAuditLogRequest;
use App\Http\Resources\AuditLog\IndexAuditLogResource;
use App\Interfaces\Repositories\AuditLogRepositoryInterface;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AuditLogController extends Controller
{
    public function index(IndexAuditLogRequest $request, AuditLogRepositoryInterface $logs): AnonymousResourceCollection
    {
        return IndexAuditLogResource::collection($logs->paginate($request->filters()));
    }
}
