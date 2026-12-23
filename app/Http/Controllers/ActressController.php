<?php

namespace App\Http\Controllers;

use App\Jobs\ScanActressJob;
use App\Models\Actress;
use Illuminate\Http\Request;

class ActressController extends Controller
{
    public function index()
    {
        $actresses = Actress::orderBy('nama_actress')->get();

        return view('admin.actresses', compact('actresses'));
    }

    public function scan()
    {
        dispatch(new ScanActressJob());
        return back()->with('notice', 'Scan actress diterkirim ke queue.');
    }

    public function clear()
    {
        Actress::query()->delete();

        return back()->with('notice', 'Semua data actress dihapus.');
    }
}
