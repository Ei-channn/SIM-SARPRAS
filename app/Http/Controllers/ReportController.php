<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index()
    {
        $reports = auth()->user()
            ->reports()
            ->with('category')
            ->latest()
           ->paginate(10);

        return view('siswa.reports.index', compact('reports'));
    }

    public function create()
    {
        $categories = Category::where('is_active', true)
            ->orderBy('nama_kategori')
            ->get();

        return view('siswa.reports.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => [
                'required',
                'exists:categories,id',
            ],
            'judul' => [
                'required',
                'string',
                'max:150',
            ],
            'deskripsi' => [
                'required',
                'string',
                'max:5000',
            ],
            'lokasi' => [
                'required',
                'string',
                'max:150',
            ],
        ]);

        DB::transaction(function () use ($validated) {
            $report = auth()->user()->reports()->create([
                'category_id' => $validated['category_id'],
                'judul' => $validated['judul'],
                'deskripsi' => $validated['deskripsi'],
                'lokasi' => $validated['lokasi'],
                'status' => 'Menunggu',
            ]);

            // Catat histori awal pengaduan
            $report->updates()->create([
                'admin_id' => null,
                'status' => 'Menunggu',
                'feedback' => 'Pengaduan berhasil dibuat.',
            ]);
        });

        return redirect()
            ->route('siswa.reports.index')
            ->with('success', 'Pengaduan berhasil dikirim.');
    }

    public function show(Report $report)
    {
        abort_unless(
            $report->user_id === auth()->id(),
            403
        );

        $report->load([
            'category',
            'updates.admin',
            'attachments',
        ]);

        return view('siswa.reports.show', compact('report'));
    }
}
