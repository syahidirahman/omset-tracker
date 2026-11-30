<?php

namespace App\Http\Controllers;

use App\Models\OmsetEntry;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class OmsetController extends Controller
{
    public function index(Request $request)
    {
        $range = $request->query('range', '30');
        $query = OmsetEntry::query();

        if ($range !== 'all') {
            $days = max(1, (int) $range);
            $query->where('date', '>=', now()->subDays($days - 1)->toDateString());
        }

        $entries = $query->orderBy('date')->get();

        return view('omset.index', compact('entries', 'range'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'date'  => 'required|date',
            'omset' => 'required|numeric|min:0',
        ]);

        OmsetEntry::updateOrCreate(
            ['date' => $validated['date']],
            ['omset' => $validated['omset']]
        );

        return redirect()
            ->route('omset.index', ['range' => $request->input('range', '30')])
            ->with('success', 'Data berhasil disimpan.');
    }

    public function destroy(OmsetEntry $entry)
    {
        $entry->delete();
        return redirect()
            ->route('omset.index')
            ->with('success', 'Data berhasil dihapus.');
    }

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
}