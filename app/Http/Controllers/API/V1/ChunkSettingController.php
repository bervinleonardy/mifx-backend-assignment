<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChunkSettingRequest;
use App\Http\Resources\ChunkSettingResource;
use App\Models\ChunkSetting;
use Illuminate\Http\Request;

/**
 * Controller CRUD untuk ChunkSetting - konfigurasi pembagian trade
 * Mengatur delay dan volume maksimum per chunk untuk setiap account-symbol
 */
class ChunkSettingController extends Controller
{
    // List chunk settings dengan relasi account & symbol
    public function index(Request $request)
    {
        $query = ChunkSetting::with(['account', 'symbol']);

        if ($request->filled('search')) {
            $query->whereHas('account', function($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%');
            });
        }

        $sortBy = $request->get('sortBy', 'id');
        $sortDir = $request->get('sortDir', 'asc');
        $query->orderBy($sortBy, $sortDir);

        $perPage = $request->get('per_page', 10);
        $chunkSettings = $query->paginate($perPage);

        return response()->json([
            'status' => 'success',
            'message' => 'Successfully',
            'data' => $chunkSettings
        ]);
    }

    // Buat chunk setting baru
    public function store(ChunkSettingRequest $request)
    {
        $chunkSetting = ChunkSetting::create($request->validated());
        $chunkSetting->load(['account', 'symbol']);
        
        return response()->json([
            'status' => 'success',
            'message' => 'Successfully',
            'data' => new ChunkSettingResource($chunkSetting)
        ], 201);
    }

    // Detail chunk setting by ID
    public function show($id)
    {
        $chunkSetting = ChunkSetting::with(['account', 'symbol'])->find($id);
        
        if (!$chunkSetting) {
            return response()->json([
                'status' => 'error',
                'message' => 'ChunkSetting not found'
            ], 404);
        }
        
        return response()->json([
            'status' => 'success',
            'message' => 'Successfully',
            'data' => new ChunkSettingResource($chunkSetting)
        ]);
    }

    // Update chunk setting
    public function update(ChunkSettingRequest $request, $id)
    {
        $chunkSetting = ChunkSetting::find($id);
        
        if (!$chunkSetting) {
            return response()->json([
                'status' => 'error',
                'message' => 'ChunkSetting not found'
            ], 404);
        }
        
        $chunkSetting->update($request->validated());
        $chunkSetting->load(['account', 'symbol']);
        
        return response()->json([
            'status' => 'success',
            'message' => 'Successfully',
            'data' => new ChunkSettingResource($chunkSetting)
        ]);
    }

    // Hapus chunk setting
    public function destroy($id)
    {
        $chunkSetting = ChunkSetting::find($id);
        
        if (!$chunkSetting) {
            return response()->json([
                'status' => 'error',
                'message' => 'ChunkSetting not found'
            ], 404);
        }
        
        $chunkSetting->delete();
        
        return response()->json([
            'status' => 'success',
            'message' => 'Successfully',
            'data' => 'ok'
        ]);
    }
}
