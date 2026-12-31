<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminReportController extends Controller
{
    public function index(Request $request)
    {
        $reports = Report::with(['user', 'category'])
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->when($request->filled('category_id'), function ($query) use ($request) {
                $query->where('category_id', $request->category_id);
            })
            ->when($request->filled('tanggal'), function ($query) use ($request) {
                $query->whereDate('created_at', $request->tanggal);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $categories = Category::orderBy('nama_kategori')->get();

        return view('admin.reports.index', compact(
            'reports',
            'categories'
        ));
    }

    public function show(Report $report)
    {
        $report->load([
            'user',
            'category',
            'updates.admin',
            'attachments',
        ]);

        return view('admin.reports.show', compact('report'));
    }

    public function update(Request $request, Report $report)
    {
        $validated = $request->validate([
            'status' => [
                'required',
                'in:Menunggu,Proses,Selesai',
            ],
            'feedback' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ]);

        DB::transaction(function () use ($validated, $report) {

            $report->update([
                'status' => $validated['status'],
                'resolved_at' => $validated['status'] === 'Selesai'
                    ? ($report->resolved_at ?? now())
                    : null,
            ]);

            $report->updates()->create([
                'admin_id' => auth()->id(),
                'status' => $validated['status'],
                'feedback' => $validated['feedback'] ?? null,
            ]);
        });

        return redirect()
            ->route('admin.reports.show', $report)
            ->with('success', 'Pengaduan berhasil diperbarui.');
    }
}
