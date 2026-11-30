<?php

namespace App\Http\Controllers;

use App\Models\OmsetEntry;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class OmsetController extends Controller
{
    /**
     * Menampilkan halaman utama (Dashboard)
     */
    public function index(Request $request)
    {
        $range = $request->query('range', '30');
        $query = OmsetEntry::query();

        // Filter berdasarkan rentang waktu
        if ($range !== 'all') {
            $days = max(1, (int) $range);
            $query->where('date', '>=', now()->subDays($days - 1)->toDateString());
        }

        $entries = $query->orderBy('date')->get();
        
        // Ambil semua user untuk ditampilkan di list "Akun Terdaftar"
        $users = User::orderBy('name')->get();

        return view('omset.index', compact('entries', 'range', 'users'));
    }

    /**
     * Menyimpan data omset baru
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'date'  => 'required|date',
            'omset' => 'required|numeric|min:0',
        ]);

        // Jika tanggal sudah ada, update. Jika belum, buat baru.
        OmsetEntry::updateOrCreate(
            ['date' => $validated['date']],
            ['omset' => $validated['omset']]
        );

        return redirect()
            ->route('omset.index', ['range' => $request->input('range', '30')])
            ->with('success', 'Data omset berhasil disimpan.');
    }

    /**
     * Menghapus data omset
     */
    public function destroy(OmsetEntry $entry)
    {
        $entry->delete();
        
        return redirect()
            ->route('omset.index')
            ->with('success', 'Data omset berhasil dihapus.');
    }

    /**
     * Mendaftarkan akun user baru
     */
    public function storeUser(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('omset.index')->with('success', 'Akun baru berhasil ditambahkan!');
    }

    /**
     * Menghapus akun user
     */
    public function destroyUser(User $user)
    {
        // Cegah user menghapus akunnya sendiri yang sedang login
        if (auth()->id() === $user->id) {
            return redirect()->back()->with('error', 'Anda tidak bisa menghapus akun Anda sendiri.');
        }

        $user->delete();
        
        return redirect()->route('omset.index')->with('success', 'Akun berhasil dihapus.');
    }
}