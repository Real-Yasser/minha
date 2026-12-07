<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $users = User::query()->where('role', User::ROLE_STUDENT)
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('email', 'like', '%'.addcslashes($q, '%_\\').'%')
                ->orWhere('name', 'like', '%'.addcslashes($q, '%_\\').'%')))
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('admin.users.index', compact('users', 'q'));
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        abort_if($user->isAdmin(), 403);

        $data = $request->validate(['password' => ['nullable', Password::min(8)->letters()->numbers()]]);
        $generated = empty($data['password']);
        $plain = $generated ? Str::password(12, symbols: false) : $data['password'];

        $user->forceFill(['password' => $plain, 'remember_token' => Str::random(60)])->save();
        DB::table('sessions')->where('user_id', $user->id)->delete();
        Log::info('Admin reset a student password', ['admin_id' => $request->user()->id, 'user_id' => $user->id]);

        $back = back()->with('status', __('Password changed for :email. Tell the student to sign in and change it.', ['email' => $user->email]));

        return $generated ? $back->with('generated_password', $plain) : $back;
    }
}
