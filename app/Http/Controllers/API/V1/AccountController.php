<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\AccountRequest;
use App\Http\Resources\AccountResource;
use App\Models\Account;
use Illuminate\Http\Request;

/**
 * Controller untuk mengelola CRUD operations Account
 * 
 * Account merepresentasikan akun trading yang memiliki:
 * - name: Nama akun
 * - balance: Saldo akun untuk trading
 */
class AccountController extends Controller
{
    /**
     * Menampilkan daftar account dengan fitur search, sort, dan pagination
     * 
     * @param Request $request - Request dengan parameter query optional
     * @return JsonResponse - Daftar account dalam format JSON
     */
    public function index(Request $request)
    {
        $query = Account::query();

        // Fitur pencarian berdasarkan nama account
        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        // Fitur sorting dengan default id ascending
        $sortBy = $request->get('sortBy', 'id');
        $sortDir = $request->get('sortDir', 'asc');
        $query->orderBy($sortBy, $sortDir);

        // Pagination dengan default 10 item per halaman
        $perPage = $request->get('per_page', 10);
        $accounts = $query->paginate($perPage);

        return response()->json([
            'status' => 'success',
            'message' => 'Successfully',
            'data' => $accounts
        ]);
    }

    /**
     * Membuat account baru
     * 
     * @param AccountRequest $request - Request yang sudah divalidasi
     * @return JsonResponse - Data account yang baru dibuat
     */
    public function store(AccountRequest $request)
    {
        // Buat account baru dengan data yang sudah divalidasi
        $account = Account::create($request->validated());
        
        return response()->json([
            'status' => 'success',
            'message' => 'Successfully',
            'data' => new AccountResource($account)
        ], 201);
    }

    /**
     * Menampilkan detail account berdasarkan ID
     * 
     * @param int $id - ID account
     * @return JsonResponse - Detail account atau error 404
     */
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

    /**
     * Update data account
     * 
     * @param AccountRequest $request - Request yang sudah divalidasi
     * @param int $id - ID account yang akan diupdate
     * @return JsonResponse - Data account yang sudah diupdate atau error 404
     */
    public function update(AccountRequest $request, $id)
    {
        $account = Account::find($id);
        
        if (!$account) {
            return response()->json([
                'status' => 'error',
                'message' => 'Account not found'
            ], 404);
        }
        
        // Update dengan data yang sudah divalidasi
        $account->update($request->validated());
        
        return response()->json([
            'status' => 'success',
            'message' => 'Successfully',
            'data' => new AccountResource($account)
        ]);
    }

    /**
     * Menghapus account
     * 
     * @param int $id - ID account yang akan dihapus
     * @return JsonResponse - Konfirmasi penghapusan atau error 404
     */
    public function destroy($id)
    {
        $account = Account::find($id);
        
        if (!$account) {
            return response()->json([
                'status' => 'error',
                'message' => 'Account not found'
            ], 404);
        }
        
        // Hapus account dari database
        $account->delete();
        
        return response()->json([
            'status' => 'success',
            'message' => 'Successfully',
            'data' => 'ok'
        ]);
    }
}
