<?php

namespace App\Http\Controllers;

use App\Http\Requests\OfflineSyncRequest;
use App\Services\OfflineSnapshotService;
use App\Services\OfflineSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OfflineController extends Controller
{
    public function snapshot(Request $request, OfflineSnapshotService $snapshots): JsonResponse
    {
        return response()->json($snapshots->forUser($request->user()));
    }

    public function sync(OfflineSyncRequest $request, OfflineSyncService $sync): JsonResponse
    {
        $result = $sync->sync($request->user(), $request->validated('entries'));

        return response()->json($result);
    }
}
