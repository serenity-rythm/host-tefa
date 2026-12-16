<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\AccountCreatedNotification;
use App\Rules\CampusEmail;
use App\Support\Search;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class UserController extends Controller
{
    private const IMPORT_LIMIT = 200;

    public function index(Request $request): View
    {
        $q = Search::clean($request->query('q'));
        $role = in_array($request->query('role'), array_keys(User::ROLES), true) ? $request->query('role') : null;

        $query = User::query()->withCount('projects')->orderBy('name');

        if ($q !== '') {
            Search::apply($query, $q, ['users.name', 'users.email', 'users.nim_or_nidn', 'users.group_default']);
        }
        if ($role) {
            $query->where('role', $role);
        }

        return view('admin.users.index', [
            'users' => $query->paginate(20)->withQueryString(),
            'q' => $q,
            'role' => $role,
            'campusDomains' => CampusEmail::domains(),
        ]);
    }

    public function create(): View
    {
        return view('admin.users.create', [
            'campusDomains' => CampusEmail::domains(),
            'maxImport' => self::IMPORT_LIMIT,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'nim_or_nidn' => ['nullable', 'string', 'max:40'],
            'group_default' => ['nullable', 'string', 'max:120'],
            'password' => ['nullable', 'string', 'min:8', 'max:100'],
        ]);

        if ($data['role'] === 'student' && ! CampusEmail::passes($data['email'])) {
            return back()->withInput()->withErrors(['email' => 'Akun mahasiswa wajib memakai email kampus (@'.implode(', @', CampusEmail::domains()).').']);
        }

        $account = $this->createAccount($data, $data['password'] ?? null);

        return redirect()->route('admin.users.index')
            ->with('success', 'Akun '.$account['email'].' berhasil dibuat.')
            ->with('created_accounts', [$account]);
    }

    /**
     * Tambah banyak mahasiswa sekaligus. Satu baris per mahasiswa:
     * Nama; email kampus; NIM (opsional); Kelompok (opsional)  — pemisah ; , atau tab.
     */
    public function import(Request $request): RedirectResponse
    {
        $request->validate(['bulk_text' => ['required', 'string', 'max:50000']]);

        $lines = preg_split('/\R/u', (string) $request->input('bulk_text'));
        $lines = array_values(array_filter(array_map('trim', $lines), fn ($l) => $l !== ''));

        if (count($lines) > self::IMPORT_LIMIT) {
            return back()->withInput()->withErrors(['bulk_text' => 'Maksimal '.self::IMPORT_LIMIT.' baris per impor.']);
        }

        $created = [];
        $problems = [];
        $seen = [];

        foreach ($lines as $i => $line) {
            $n = $i + 1;
            $cols = array_map('trim', preg_split('/[;\t,]/u', $line));
            [$name, $email, $nim, $group] = array_pad($cols, 4, '');
            $email = strtolower($email);

            $validator = Validator::make(
                ['name' => $name, 'email' => $email, 'nim_or_nidn' => $nim ?: null, 'group_default' => $group ?: null],
                [
                    'name' => ['required', 'string', 'max:120'],
                    'email' => ['required', 'email', 'max:160', 'unique:users,email', new CampusEmail],
                    'nim_or_nidn' => ['nullable', 'string', 'max:40'],
                    'group_default' => ['nullable', 'string', 'max:120'],
                ]
            );

            if ($validator->fails()) {
                $problems[] = "Baris {$n}: ".$validator->errors()->first();
                continue;
            }
            if (isset($seen[$email])) {
                $problems[] = "Baris {$n}: email {$email} muncul dua kali.";
                continue;
            }
            $seen[$email] = true;

            $created[] = $this->createAccount([
                'name' => $name,
                'email' => $email,
                'role' => 'student',
                'nim_or_nidn' => $nim ?: null,
                'group_default' => $group ?: null,
            ], null);
        }

        $redirect = redirect()->route('admin.users.index');
        if ($problems) {
            $redirect->with('import_problems', $problems);
        }
        if ($created) {
            $redirect->with('created_accounts', $created);
        }

        return $redirect->with(
            $created ? 'success' : 'error',
            count($created).' akun dibuat'.($problems ? ', '.count($problems).' baris dilewati.' : '.')
        );
    }

    /**
     * Admin mengganti password pengguna secara langsung (kosong = acak). Password baru ditampilkan sekali.
     */
    public function updatePassword(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['nullable', 'string', 'min:8', 'max:100'],
        ]);

        $password = $data['password'] ?? null ?: Str::password(12, symbols: false);

        $user->forceFill([
            'password' => $password,
            'remember_token' => Str::random(60),
        ])->save();

        // Cabut sesi aktif pengguna lain agar password lama tidak lagi berlaku.
        if (config('session.driver') === 'database' && ! $user->is($request->user())) {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

        return back()
            ->with('success', 'Password '.$user->email.' berhasil diganti.')
            ->with('created_accounts', [['name' => $user->name, 'email' => $user->email, 'role' => $user->role, 'password' => $password]]);
    }

    /**
     * Admin mengubah peran pengguna: Admin, Mahasiswa, atau User.
     */
    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate(['role' => ['required', Rule::in(array_keys(User::ROLES))]]);

        if ($user->is($request->user())) {
            return back()->with('error', 'Anda tidak dapat mengubah peran akun Anda sendiri.');
        }

        if ($user->role === $data['role']) {
            return back()->with('success', 'Peran '.$user->email.' tidak berubah.');
        }

        $user->forceFill(['role' => $data['role']])->save();
        $user->forceFill([
            'account_type' => $data['role'] === 'student' ? 'mahasiswa' : 'umum',
        ])->save();

        // Cabut sesi aktif pengguna agar izin lama tidak terbawa.
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

        return back()->with('success', 'Peran '.$user->email.' diubah menjadi '.$user->roleLabel().'.');
    }

    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['delete', 'send_reset'])],
            'ids' => ['required', 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer'],
        ], [
            'ids.required' => 'Pilih minimal satu pengguna.',
            'ids.min' => 'Pilih minimal satu pengguna.',
        ]);

        $users = User::withCount('projects')->whereIn('id', $data['ids'])->get();
        $me = $request->user();
        $done = 0;
        $skipped = [];

        foreach ($users as $user) {
            if ($data['action'] === 'delete') {
                if ($user->is($me)) {
                    $skipped[] = $user->email.' (akun Anda sendiri)';
                } elseif ($user->isAdmin()) {
                    $skipped[] = $user->email.' (admin tidak dapat dihapus massal)';
                } elseif ($user->projects_count > 0) {
                    $skipped[] = $user->email.' (masih punya proyek; hapus proyeknya dahulu)';
                } else {
                    $user->delete();
                    $done++;
                }
                continue;
            }

            try {
                $status = Password::sendResetLink(['email' => $user->email]);
                if ($status === Password::RESET_LINK_SENT) {
                    $done++;
                } else {
                    $skipped[] = $user->email.' (dibatasi throttle, coba lagi nanti)';
                }
            } catch (Throwable $e) {
                Log::error('Gagal kirim reset massal: '.$e->getMessage());
                $skipped[] = $user->email.' (email gagal terkirim)';
            }
        }

        $label = $data['action'] === 'delete' ? 'akun dihapus' : 'tautan reset password dikirim';
        $redirect = back()->with($done ? 'success' : 'error', "{$done} {$label}".($skipped ? ', '.count($skipped).' dilewati.' : '.'));

        return $skipped ? $redirect->with('import_problems', $skipped) : $redirect;
    }

    /**
     * @param  array{name: string, email: string, role: string, nim_or_nidn?: ?string, group_default?: ?string}  $data
     * @return array{name: string, email: string, role: string, password: string}
     */
    private function createAccount(array $data, ?string $password): array
    {
        $password = $password ?: Str::password(12, symbols: false);

        // Akun buatan admin dianggap terverifikasi (tanpa OTP).
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'account_type' => $data['role'] === 'student' ? 'mahasiswa' : 'umum',
            'mock_verified_email' => true,
            'nim_or_nidn' => $data['nim_or_nidn'] ?? null,
            'group_default' => $data['group_default'] ?? null,
            'password' => $password,
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();

        try {
            $user->notify(new AccountCreatedNotification);
        } catch (Throwable $e) {
            Log::error('Gagal mengirim email akun baru: '.$e->getMessage());
        }

        return ['name' => $user->name, 'email' => $user->email, 'role' => $user->role, 'password' => $password];
    }
}
