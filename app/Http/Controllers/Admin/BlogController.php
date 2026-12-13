<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Models\User;
use App\Mail\BlogSharedMail;
use Illuminate\Support\Facades\Mail;

class BlogController extends Controller
{
    public function index()
    {
        $blogs = Blog::latest()->get();
        $totalSubscribers = \App\Models\Subscriber::count();
        return view('admin.blogs.index', compact('blogs', 'totalSubscribers'));
    }

    public function create()
    {
        return view('admin.blogs.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:10240',
        ]);

        $data = $request->except('image');
        $data['slug'] = Str::slug($request->title) . '-' . time();
        $data['author_id'] = auth()->id();
        $data['is_published'] = $request->has('is_published');
        $data['published_at'] = $data['is_published'] ? now() : null;

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('blogs', 'public');
        }

        Blog::create($data);

        return redirect()->route('admin.blogs.index')->with('success', 'Blog created successfully.');
    }

    public function edit(Blog $blog)
    {
        return view('admin.blogs.edit', compact('blog'));
    }

    public function update(Request $request, Blog $blog)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:10240',
        ]);

        $data = $request->except('image');
        $data['is_published'] = $request->has('is_published');
        if ($data['is_published'] && !$blog->published_at) {
            $data['published_at'] = now();
        } elseif (!$data['is_published']) {
            $data['published_at'] = null;
        }

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('blogs', 'public');
        }

        $blog->update($data);

        return redirect()->route('admin.blogs.index')->with('success', 'Blog updated successfully.');
    }

    public function destroy(Blog $blog)
    {
        $blog->delete();
        return redirect()->route('admin.blogs.index')->with('success', 'Blog deleted successfully.');
    }

    /**
     * Share a blog post with subscribers based on daily quota batch.
     */
    public function shareWithGoogle(Request $request, Blog $blog)
    {
        $query = \App\Models\Subscriber::orderBy('id', 'asc');
        $total = $query->count();

        if ($total === 0) {
            return back()->with('error', 'No subscribers found to share with.');
        }

        $batch = $request->input('batch', '0');
        $batchSize = max(1, min(500, (int) $request->input('batch_size', 100)));

        if ($batch === 'all') {
            $subscribers = $query->get();
            $rangeDesc = "all {$subscribers->count()} subscribers";
        } elseif ($batch === 'custom') {
            $start = max(1, (int) $request->input('custom_start', 1));
            $limit = max(1, min(500, (int) $request->input('custom_limit', $batchSize)));
            $offset = $start - 1;
            $subscribers = $query->skip($offset)->take($limit)->get();
            $end = $offset + $subscribers->count();
            $rangeDesc = "subscribers #{$start} to #{$end} ({$subscribers->count()} total)";
        } else {
            // standard numeric offset, e.g. 0 (1-100), 100 (101-200), 200 (201-300)...
            $offset = max(0, (int) $batch);
            $limit = $batchSize;
            $subscribers = $query->skip($offset)->take($limit)->get();
            $start = $offset + 1;
            $end = $offset + $subscribers->count();
            $rangeDesc = "subscribers #{$start} to #{$end} ({$subscribers->count()} total)";
        }

        if ($subscribers->isEmpty()) {
            return back()->with('error', 'No subscribers found in the selected batch/range.');
        }

        try {
            foreach ($subscribers as $sub) {
                Mail::to($sub->email)->queue(new BlogSharedMail($blog, $sub->id));
            }

            return back()->with('success', "Blog '{$blog->title}' queued successfully for {$rangeDesc}.");
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Failed to dispatch blog newsletter: ' . $e->getMessage(), [
                'exception' => $e,
            ]);

            return back()->with('error', 'Failed to dispatch email: ' . $e->getMessage());
        }
    }
}
