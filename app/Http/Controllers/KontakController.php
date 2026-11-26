<?php

namespace App\Http\Controllers;

use App\Models\Kontak;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class KontakController extends Controller
{
    public function index(): View
    {
        $kontak = Kontak::latest()->get();

        return view('kontak.index', compact('kontak'));
    }

    public function create(): View
    {
        return view('kontak.create');
    }

public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => 'required|max:255',
            'email' => 'required|email|max:255|unique:kontak,email', 
            'pesan' => 'required'
        ], [
            'nama.required' => 'Nama wajib diisi.',
            'nama.max' => 'Nama maksimal 255 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan.',
            'pesan.required' => 'Pesan wajib diisi.'
        ]);

        Kontak::create($validated);
        
        return redirect()
            ->route('kontak.index')
            ->with('sukses', 'Pesan kontak berhasil dikirim.');
    }

    public function show($id)
    {
        $kontak = Kontak::findOrFail($id);

        return view('kontak.show', compact('kontak'));
    }

    public function edit($id)
    {
        $kontak = Kontak::findOrFail($id);

        return view('kontak.edit', compact('kontak'));
    }

    public function update(Request $request, $id)
    {

        $validated = $request->validate([
            'nama' => 'required|max:255',
            'email' => 'required|email|max:255|unique:kontak,email,' . $id,
            'pesan' => 'required'
        ], [
            'nama.required' => 'Nama wajib diisi.',
            'nama.max' => 'Nama maksimal 255 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan.',
            'pesan.required' => 'Pesan wajib diisi.'
        ]);

        $kontak = Kontak::findOrFail($id);
        $kontak->update($validated);

        return redirect()
            ->route('kontak.index')
            ->with('sukses', 'Pesan kontak berhasil diperbarui.');
    }
    public function destroy($id)
    {
        $kontak = Kontak::findOrFail($id);
        $kontak->delete();

        return redirect()
            ->route('kontak.index')
            ->with('sukses', 'Pesan kontak berhasil dihapus.');
    }
}
