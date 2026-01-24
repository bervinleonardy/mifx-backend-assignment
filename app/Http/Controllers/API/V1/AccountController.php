<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\AccountRequest;
use App\Http\Resources\AccountResource;
use App\Models\Account;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function index(Request $request)
    {
        $query = Account::query();

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $sortBy = $request->get('sortBy', 'id');
        $sortDir = $request->get('sortDir', 'asc');
        $query->orderBy($sortBy, $sortDir);

        $perPage = $request->get('per_page', 10);
        $accounts = $query->paginate($perPage);

        return response()->json([
            'status' => 'success',
            'message' => 'Successfully',
            'data' => $accounts
        ]);
    }

    public function store(AccountRequest $request)
    {
        $account = Account::create($request->validated());
        
        return response()->json([
            'status' => 'success',
            'message' => 'Successfully',
            'data' => new AccountResource($account)
        ], 201);
    }

    public function show($id)
    {
        $account = Account::find($id);
        
        if (!$account) {
            return response()->json([
                'status' => 'error',
                'message' => 'Account not found'
            ], 404);
        }
        
        return response()->json([
            'status' => 'success',
            'message' => 'Successfully',
            'data' => new AccountResource($account)
        ]);
    }

    public function update(AccountRequest $request, $id)
    {
        $account = Account::find($id);
        
        if (!$account) {
            return response()->json([
                'status' => 'error',
                'message' => 'Account not found'
            ], 404);
        }
        
        $account->update($request->validated());
        
        return response()->json([
            'status' => 'success',
            'message' => 'Successfully',
            'data' => new AccountResource($account)
        ]);
    }

    public function destroy($id)
    {
        $account = Account::find($id);
        
        if (!$account) {
            return response()->json([
                'status' => 'error',
                'message' => 'Account not found'
            ], 404);
        }
        
        $account->delete();
        
        return response()->json([
            'status' => 'success',
            'message' => 'Successfully',
            'data' => 'ok'
        ]);
    }
}
