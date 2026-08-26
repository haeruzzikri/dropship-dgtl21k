<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    private const ROLES = ['admin', 'customer'];

    public function index(Request $request): View
    {
        $users = User::query()
            ->withCount('orders')
            ->when($request->filled('search'), function ($query) use ($request) {
                // Binding PDO via Eloquent — aman dari SQL injection.
                $term = '%'.$request->string('search').'%';

                $query->where(function ($inner) use ($term) {
                    $inner->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term);
                });
            })
            ->when($request->filled('role'), function ($query) use ($request) {
                // Whitelist agar nilai tak dikenal diabaikan, bukan error.
                $role = $request->string('role')->toString();

                if (in_array($role, self::ROLES, true)) {
                    $query->where('role', $role);
                }
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'roles' => self::ROLES,
        ]);
    }
}
