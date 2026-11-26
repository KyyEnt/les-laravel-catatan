<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Catatan;
use Illuminate\Support\Facades\Storage;

class CatatanController extends Controller
{
    public function index(Request $request)
    {
        $query = Catatan::where('user_id', auth()->id())
                        ->where('is_archived', false);

        // Handle pencarian
        if ($request->filled('cari')) {
            $keyword = '%' . $request->cari . '%';
            $query->where(function($q) use ($keyword) {
                $q->where('judul', 'like', $keyword)
                ->orWhere('isi', 'like', $keyword);
            });
        }

        // Handle pengurutan
        $urut = $request->get('urut', 'terbaru'); // default: terbaru
        if ($urut == 'terlama') {
            $query->orderBy('created_at', 'asc');
        } else {
            $query->orderBy('created_at', 'desc');
        }

        $catatan = $query->paginate(2);

        $jumlah_aktif = Catatan::where('user_id', auth()->id())->where('is_archived', false)->count();

        return view('catatan.index', compact('catatan', 'jumlah_aktif'));
    }
    public function create()
    {
        return view('catatan.create');
    }
    public function store(Request $request)
    {
        $request->validate([
            'judul' => 'required|max:255',
            'isi' => 'required',
            'lampiran' => 'nullable|file|mimes:jpg,jpeg,png,pdf,txt|max:2048'
        ]);

        $data = $request->only(['judul', 'isi']);
        $data['user_id'] = auth()->id();
        
        if ($request->hasFile('lampiran')) {
            $file = $request->file('lampiran');

            $filename = time() . '_' . $file->hashName();

            $file->storeAs('lampiran', $filename, 'public');

            $data['lampiran'] = 'lampiran/' . $filename;
        }

        Catatan::create($data);
        return redirect('/catatan')->with('sukses', 'Catatan berhasil disimpan!');
    }

    public function show($id)
    {
        $catatan = Catatan::where('id', $id)->where('user_id', auth()->id())->firstOrFail();
        return view('catatan.show', compact('catatan'));
    }

    public function edit($id)
    {
        $catatan = Catatan::where('id', $id)->where('user_id', auth()->id())->firstOrFail();
        return view('catatan.edit', compact('catatan'));
    }

    public function update(Request $request, $id)
    {
        $catatan = Catatan::where('id', $id)->where('user_id', auth()->id())->firstOrFail();

        $request->validate([
            'judul' => 'required|max:255',
            'isi' => 'required',
            'lampiran' => 'nullable|file|mimes:jpg,jpeg,png,pdf,txt|max:2048'
        ]);

        $catatan = Catatan::findOrFail($id);

        $data = $request->only(['judul', 'isi']);

        if ($request->hasFile('lampiran')) {

            // Hapus file lama
            if ($catatan->lampiran) {
                Storage::disk('public')->delete($catatan->lampiran);
            }

            // Upload file baru
            $file = $request->file('lampiran');

            $filename = time() . '_' . $file->hashName();

            $file->storeAs('lampiran', $filename, 'public');

            $data['lampiran'] = 'lampiran/' . $filename;
        }

        $catatan->update($data);

        return redirect("/catatan/{$catatan->id}")
            ->with('sukses', 'Catatan berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $catatan = Catatan::where('id', $id)->where('user_id', auth()->id())->firstOrFail();
        if ($catatan->lampiran) {
                if ($catatan->lampiran) {
                    Storage::disk('public')->delete($catatan->lampiran);
        }
            }
        $catatan->delete();
        return redirect('/catatan')->with('sukses', 'Catatan berhasil dihapus.');
    }

    public function arsip(Request $request)
    {
        $query = Catatan::where('user_id', auth()->id())
                        ->where('is_archived', true);

        if ($request->filled('cari')) {
            $keyword = '%' . $request->cari . '%';
            $query->where(function($q) use ($keyword) {
                $q->where('judul', 'like', $keyword)
                ->orWhere('isi', 'like', $keyword);
            });
        }

        $urut = $request->get('urut', 'terbaru');
        if ($urut == 'terlama') {
            $query->orderBy('created_at', 'asc');
        } else {
            $query->orderBy('created_at', 'desc');
        }

        $catatan = $query->paginate(2);
        $jumlah_arsip = Catatan::where('user_id', auth()->id())->where('is_archived', true)->count();

    return view('catatan.arsip', compact('catatan', 'jumlah_arsip'));

    }
    public function archive($id)
    {
        $catatan = Catatan::where('id', $id)
                        ->where('user_id', auth()->id())
                        ->firstOrFail();
        $catatan->is_archived = true;
        $catatan->save();
        return redirect('/catatan')->with('sukses', 'Catatan telah diarsipkan.');
    }

    public function unarchive($id)
    {
        $catatan = Catatan::where('id', $id)
                        ->where('user_id', auth()->id())
                        ->firstOrFail();
        $catatan->is_archived = false;
        $catatan->save();
        return redirect('/catatan')->with('sukses', 'Catatan dipulihkan dari arsip.');
    }



public function export()
{
    $catatan = Catatan::where('user_id', auth()->id())
        ->where('is_archived', false)
        ->orderBy('created_at', 'desc')
        ->get();

    $filename = 'catatan_aktif_' . date('Y-m-d') . '.xls';

    $headers = [
        'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
        'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        'Cache-Control' => 'no-cache, no-store, must-revalidate',
    ];

    return response()->stream(function () use ($catatan) {

        // UTF-8 BOM agar karakter Indonesia terbaca dengan benar
        echo "\xEF\xBB\xBF";

        echo '
        <html>
        <head>
            <meta charset="UTF-8">
        </head>

        <body style="font-family: Arial, sans-serif;">

            <table border="1" cellpadding="8" cellspacing="0"
                style="
                    border-collapse: collapse;
                    width: auto;
                ">

                <!-- Judul Laporan -->
                <tr>
                    <th colspan="4" style="
                        background-color: #1E40AF;
                        color: #FFFFFF;
                        font-size: 18px;
                        padding: 15px;
                        text-align: center;
                    ">
                        LAPORAN CATATAN AKTIF
                    </th>
                </tr>

                <!-- Tanggal Ekspor -->
                <tr>
                    <td colspan="4" style="
                        background-color: #EFF6FF;
                        color: #475569;
                        font-size: 11px;
                        text-align: right;
                        padding: 10px;
                    ">
                        Tanggal Ekspor: ' . date('d-m-Y H:i') . '
                    </td>
                </tr>

                <!-- Header Tabel -->
                <tr>
                    <th width="50" style="
                        background-color: #2563EB;
                        color: #FFFFFF;
                        text-align: center;
                        font-weight: bold;
                    ">No</th>

                    <th width="200" style="
                        background-color: #2563EB;
                        color: #FFFFFF;
                        text-align: center;
                        font-weight: bold;
                    ">Judul Catatan</th>

                    <th width="500" style="
                        background-color: #2563EB;
                        color: #FFFFFF;
                        text-align: center;
                        font-weight: bold;
                    ">Isi Catatan</th>

                    <th width="160" style="
                        background-color: #2563EB;
                        color: #FFFFFF;
                        text-align: center;
                        font-weight: bold;
                    ">Tanggal Dibuat</th>
                </tr>
        ';

        // Data Catatan
        foreach ($catatan as $index => $item) {

            $no = $index + 1;

            $judul = e((string) $item->judul);

            $isi = nl2br(e((string) $item->isi));

            $tanggal = e(
                optional($item->created_at)->format('d-m-Y H:i') ?? '-'
            );

            // Warna selang-seling hanya pada sel tabel
            $background = $index % 2 == 0
                ? '#FFFFFF'
                : '#F1F5F9';

            echo "
                <tr>
                    <td style='
                        background-color: {$background};
                        text-align: center;
                        vertical-align: top;
                    '>{$no}</td>

                    <td style='
                        background-color: {$background};
                        vertical-align: top;
                    '>{$judul}</td>

                    <td style='
                        background-color: {$background};
                        vertical-align: top;
                    '>{$isi}</td>

                    <td style='
                        background-color: {$background};
                        text-align: center;
                        vertical-align: top;
                    '>{$tanggal}</td>
                </tr>
            ";
        }

        // Total Catatan
        echo '
                <tr>
                    <td colspan="4" style="
                        background-color: #DBEAFE;
                        color: #1E3A8A;
                        font-weight: bold;
                        text-align: right;
                        padding: 10px;
                    ">
                        Total Catatan Aktif: ' . $catatan->count() . '
                    </td>
                </tr>

            </table>

        </body>
        </html>
        ';

    }, 200, $headers);
}



    public function importForm()
    {
    return view('catatan.import');
}

    public function import(Request $request)
{
    $request->validate([
        'file' => 'required|mimes:csv,txt|max:2048'
    ]);

    $file = $request->file('file');
    $handle = fopen($file->getPathname(), 'r');

    // Lewati header
    fgetcsv($handle);

    $jumlah = 0;
    while (($row = fgetcsv($handle)) !== false) {
        if (count($row) >= 2) {
            Catatan::create([
                'user_id' => auth()->id(),
                'judul' => $row[0],
                'isi' => $row[1],
                'is_archived' => false,
                'created_at' => $row[2] ?? now(),
                'updated_at' => now()
            ]);
            $jumlah++;
        }
    }

    fclose($handle);

    return redirect('/catatan')->with('sukses', "Berhasil mengimpor {$jumlah} catatan.");
}
}