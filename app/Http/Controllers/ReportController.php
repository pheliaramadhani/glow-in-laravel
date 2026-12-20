<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function create(Request $request)
    {
        $type = $request->get('type', 'post');
        $id = $request->get('id');
        $reportedContent = null;
        if ($type === 'post' && $id) $reportedContent = Post::find($id);
        elseif ($type === 'comment' && $id) $reportedContent = Comment::find($id);
        elseif ($type === 'user' && $id) $reportedContent = User::find($id);
        return view('report.create', compact('type', 'id', 'reportedContent'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'reported_type' => ['required', 'in:user,post,comment'],
            'reported_id' => ['required', 'integer'],
            'reason' => ['required', 'string', 'max:5000'],
        ]);
        Report::create(array_merge($validated, ['reporter_id' => $request->user()->id, 'status' => 'menunggu']));
        return redirect()->route('home')->with('success', 'Laporan dikirim.');
    }
}
