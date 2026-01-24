<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SymbolRequest;
use App\Http\Resources\SymbolResource;
use App\Models\Symbol;
use Illuminate\Http\Request;

/**
 * Controller CRUD untuk Symbol - instrumen trading
 * Mengelola data symbol dengan contract size dan rounding strategy
 */
class SymbolController extends Controller
{
    // List symbols dengan search, sort, pagination
    public function index(Request $request)
    {
        $query = Symbol::query();

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $sortBy = $request->get('sortBy', 'id');
        $sortDir = $request->get('sortDir', 'asc');
        $query->orderBy($sortBy, $sortDir);

        $perPage = $request->get('per_page', 10);
        $symbols = $query->paginate($perPage);

        return response()->json([
            'status' => 'success',
            'message' => 'Successfully',
            'data' => $symbols
        ]);
    }

    // Buat symbol baru
    public function store(SymbolRequest $request)
    {
        $symbol = Symbol::create($request->validated());
        
        return response()->json([
            'status' => 'success',
            'message' => 'Successfully',
            'data' => new SymbolResource($symbol)
        ], 201);
    }

    // Detail symbol by ID
    public function show($id)
    {
        $symbol = Symbol::find($id);
        
        if (!$symbol) {
            return response()->json([
                'status' => 'error',
                'message' => 'Symbol not found'
            ], 404);
        }
        
        return response()->json([
            'status' => 'success',
            'message' => 'Successfully',
            'data' => new SymbolResource($symbol)
        ]);
    }

    // Update symbol
    public function update(SymbolRequest $request, $id)
    {
        $symbol = Symbol::find($id);
        
        if (!$symbol) {
            return response()->json([
                'status' => 'error',
                'message' => 'Symbol not found'
            ], 404);
        }
        
        $symbol->update($request->validated());
        
        return response()->json([
            'status' => 'success',
            'message' => 'Successfully',
            'data' => new SymbolResource($symbol)
        ]);
    }

    // Hapus symbol
    public function destroy($id)
    {
        $symbol = Symbol::find($id);
        
        if (!$symbol) {
            return response()->json([
                'status' => 'error',
                'message' => 'Symbol not found'
            ], 404);
        }
        
        $symbol->delete();
        
        return response()->json([
            'status' => 'success',
            'message' => 'Successfully',
            'data' => 'ok'
        ]);
    }
}
