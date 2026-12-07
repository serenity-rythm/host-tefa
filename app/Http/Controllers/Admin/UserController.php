<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index()
    {
        return view('admin.users.index', [
            'users' => User::withCount('services')->latest()->paginate(20),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate(['customer_type' => ['required', 'in:public,internal']]);

        $user->forceFill($data)->save();

        return back()->with('success', 'Tipe pelanggan diperbarui.');
    }
}
