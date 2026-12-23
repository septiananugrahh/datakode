<?php

namespace App\Http\Controllers;

use App\Models\Code;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function login(Request $request)
    {
        if ($request->session()->get('admin_logged_in')) {
            return redirect()->route('admin.index');
        }

        if ($request->isMethod('post')) {
            $username = $request->input('username');
            $password = $request->input('password');

            $expectedUsername = env('AUTH_ADMIN_USERNAME', 'admin');
            $expectedPassword = env('AUTH_ADMIN_PASSWORD', 'adminadmin');

            if ($username === $expectedUsername && $password === $expectedPassword) {
                $request->session()->regenerate();
                $request->session()->put('admin_logged_in', true);

                return redirect()->route('admin.index');
            }

            return view('admin.login', ['error' => 'Login gagal. Periksa username/password.']);
        }

        return view('admin.login');
    }

    public function logout(Request $request)
    {
        $request->session()->invalidate();

        return redirect()->route('admin.login');
    }

    public function index(Request $request)
    {
        $query = $request->get('q', '');
        $editId = $request->get('edit', 0);

        $codes = Code::when($query, function ($q) use ($query) {
            return $q->where('code', 'like', '%'.$query.'%');
        })
            ->orderBy('code', 'asc')
            ->limit(1000)
            ->get();

        $total = Code::count();
        $editCode = $editId ? Code::find($editId)?->code : '';

        return view('admin.index', compact('codes', 'total', 'query', 'editId', 'editCode'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:100|unique:codes,code',
        ], [
            'code.unique' => 'Kode tersebut sudah ada.',
            'code.required' => 'Kode tidak boleh kosong.',
        ]);

        Code::create(['code' => strtoupper(trim($validated['code']))]);

        return redirect()->route('admin.index')->with('notice', 'Kode berhasil ditambahkan.');
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'id' => 'required|integer|exists:codes,id',
            'code' => 'required|string|max:100|unique:codes,code,'.$request->input('id'),
        ], [
            'code.unique' => 'Kode tersebut sudah ada.',
            'code.required' => 'Kode tidak boleh kosong.',
        ]);

        Code::where('id', $validated['id'])->update([
            'code' => strtoupper(trim($validated['code'])),
        ]);

        return redirect()->route('admin.index')->with('notice', 'Kode berhasil diperbarui.');
    }

    public function destroy(Request $request)
    {
        $request->validate(['id' => 'required|integer|exists:codes,id']);

        Code::destroy($request->input('id'));

        return redirect()->route('admin.index')->with('notice', 'Kode berhasil dihapus.');
    }

    public function import(Request $request)
    {
        $raw = trim($request->input('bulk_codes', ''));
        $items = preg_split('/[\r\n,;\t ]+/', $raw, -1, PREG_SPLIT_NO_EMPTY);

        $count = 0;
        foreach ($items as $item) {
            $item = strtoupper(trim($item));
            if ($item !== '' && preg_match('/^[A-Z0-9][A-Z0-9._-]*$/', $item)) {
                try {
                    Code::create(['code' => $item]);
                    $count++;
                } catch (\Exception $e) {
                    // duplicate, skip
                }
            }
        }

        return redirect()->route('admin.index')
            ->with('notice', "$count kode baru berhasil diimpor (duplikat dilewati).");
    }
}
