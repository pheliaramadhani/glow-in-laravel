<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function dashboard()
    {
        $stats = [
            'total_users' => User::count(),
            'total_postingers' => User::where('role', 'postinger')->count(),
            'total_spesialis' => User::where('role', 'spesialis')->count(),
            'pending_reports' => Report::where('status', 'menunggu')->count(),
            'total_posts' => Post::count(),
        ];
        return view('admin.dashboard', compact('stats'));
    }

    public function reports(Request $request)
    {
        // Filter status seperti PHP Native pages/admin/reports.php.
        $status = (string) $request->query('status', 'all');

        $query = Report::with('reporter')->orderBy('created_at', 'desc');

        if (in_array($status, ['menunggu', 'diproses', 'selesai'], true)) {
            $query->where('status', $status);
        }

        $reports = $query->get();
        $reports->each(function ($r) {
            if ($r->reported_type === 'user') { $t = User::find($r->reported_id); $r->reported_content = $t?->username ?? '(dihapus)'; }
            elseif ($r->reported_type === 'post') { $t = Post::find($r->reported_id); $r->reported_content = $t ? mb_substr($t->content, 0, 100) : '(dihapus)'; }
            elseif ($r->reported_type === 'comment') { $t = Comment::find($r->reported_id); $r->reported_content = $t?->comment_text ?? '(dihapus)'; }
        });
        return view('admin.reports', compact('reports', 'status'));
    }

    public function updateReport(Request $request, $id)
    {
        $validated = $request->validate(['status' => ['required', 'in:menunggu,diproses,selesai']]);
        Report::where('id', $id)->update(['status' => $validated['status']]);
        return back()->with('success', 'Status diperbarui.');
    }

    public function destroyReport($id)
    {
        Report::where('id', $id)->delete();
        return back()->with('success', 'Laporan dihapus.');
    }

    public function destroyReportedContent($id)
    {
        $report = Report::findOrFail($id);
        if ($report->reported_type === 'post') Post::where('id', $report->reported_id)->delete();
        elseif ($report->reported_type === 'comment') Comment::where('id', $report->reported_id)->delete();
        return back()->with('success', 'Konten dihapus.');
    }
}
