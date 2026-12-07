<?php

namespace App\Http\Controllers;

use App\Services\MysqlManager;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Throwable;

class DatabaseController extends Controller
{
    public function __construct(private MysqlManager $mysql) {}

    public function index()
    {
        return view('databases.index', [
            'databases' => $this->mysql->databases(),
            'status'    => $this->mysql->status(),
        ]);
    }

    public function show(string $database)
    {
        return view('databases.show', [
            'database' => $database,
            'tables'   => $this->mysql->tables($database),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'     => ['required', 'regex:/^[A-Za-z0-9_]{1,32}$/'],
            'user'     => ['required', 'regex:/^[A-Za-z0-9_]{1,32}$/'],
            'password' => ['required', 'string', 'min:10'],
        ]);

        try {
            $this->mysql->create($data['name'], $data['user'], $data['password']);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['name' => $e->getMessage()]);
        } catch (Throwable $e) {
            report($e);
            return back()->withErrors(['name' => 'Gagal membuat database. Mungkin nama database atau user sudah dipakai.']);
        }

        return redirect()->route('databases.index')->with('ok', 'Database berhasil dibuat.');
    }

    public function destroy(Request $request, string $database)
    {
        $request->validate(['confirm' => ['required', 'in:' . $database]]);

        try {
            $this->mysql->drop($database);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['confirm' => $e->getMessage()]);
        } catch (Throwable $e) {
            report($e);
            return back()->withErrors(['confirm' => 'Gagal menghapus database.']);
        }

        return redirect()->route('databases.index')->with('ok', 'Database dihapus.');
    }
}