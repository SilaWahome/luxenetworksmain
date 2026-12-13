@extends('layouts.admin')

@section('title', 'Manage Blogs')

@section('content')
<div class="flex items-center md:justify-between flex-wrap gap-2 mb-6">
    <h4 class="text-default-900 text-lg font-semibold">Blogs Management</h4>

    <div class="md:flex hidden items-center gap-3 text-sm font-semibold">
        <a href="{{ route('admin.dashboard') }}" class="text-sm font-medium text-default-700">Luxenet</a>
        <i class="ti ti-chevron-right text-lg flex-shrink-0 text-default-500 rtl:rotate-180"></i>
        <a href="#" class="text-sm font-medium text-default-700" aria-current="page">Blogs</a>
    </div>
</div>

<div class="card mb-6">
    <div class="card-header border-b border-default-200 flex justify-between items-center">
        <h4 class="card-title">All Blogs</h4>
        <a href="{{ route('admin.blogs.create') }}" class="btn bg-primary text-white py-2 px-4 rounded-md font-bold text-xs uppercase">Write New Blog</a>
    </div>
    <div class="card-body p-0">
        @if(session('success'))
            <div class="bg-green-100 text-green-700 p-3 m-4 rounded text-xs font-bold">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="bg-red-100 text-red-700 p-3 m-4 rounded text-xs font-bold">
                {{ session('error') }}
            </div>
        @endif

        <div class="overflow-x-auto">
            <table class="table-auto w-full border-collapse text-xs">
                <thead class="bg-default-100 border-b border-default-200">
                    <tr>
                        <th class="px-4 py-3 text-left">Title</th>
                        <th class="px-4 py-3 text-left">Author</th>
                        <th class="px-4 py-3 text-left">Status</th>
                        <th class="px-4 py-3 text-left">Date</th>
                        <th class="px-4 py-3 text-left">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-default-200">
                    @forelse($blogs as $blog)
                    <tr class="hover:bg-default-50 transition-all">
                        <td class="px-4 py-3 font-semibold">{{ $blog->title }}</td>
                        <td class="px-4 py-3">{{ $blog->author ? $blog->author->name : 'Unknown' }}</td>
                        <td class="px-4 py-3">
                            @if($blog->is_published)
                                <span class="bg-green-100 text-green-700 px-2 py-1 rounded text-[10px] font-bold">Published</span>
                            @else
                                <span class="bg-yellow-100 text-yellow-700 px-2 py-1 rounded text-[10px] font-bold">Draft</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $blog->created_at->format('M d, Y') }}</td>
                        <td class="px-4 py-3 flex gap-2">
                            <a href="{{ route('admin.blogs.edit', $blog) }}" class="text-blue-500 hover:text-blue-700 transition-all"><i class="ti ti-edit size-5"></i> Edit</a>
                            <form action="{{ route('admin.blogs.destroy', $blog) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this blog?');">
                                @csrf @method('DELETE')
                                <button class="text-red-500 hover:text-red-700 transition-all"><i class="ti ti-trash size-5"></i> Delete</button>
                            </form>
                            <a href="{{ route('blogs.show', $blog->slug) }}" target="_blank" class="text-gray-500 hover:text-gray-700 transition-all"><i class="ti ti-external-link size-5"></i> View</a>
                            <button type="button" onclick="openShareModal('{{ $blog->id }}', '{{ addslashes($blog->title) }}')" class="text-green-500 hover:text-green-700 transition-all flex items-center gap-1" title="Share with Mailing List in Batches">
                                <i class="ti ti-share-2 size-5"></i> Share
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-default-500">No blogs written yet.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Share Blog Modal -->
<div id="shareModal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-black/60 flex items-center justify-center p-4">
    <div class="bg-white rounded-lg shadow-xl w-full max-w-lg overflow-hidden border border-default-200">
        <div class="px-6 py-4 border-b border-default-200 flex justify-between items-center bg-primary/5">
            <div class="flex items-center gap-2">
                <i class="ti ti-mail-forward text-primary text-xl"></i>
                <h3 class="font-bold text-default-900 text-base">Share with Mailing List</h3>
            </div>
            <button type="button" onclick="closeShareModal()" class="text-gray-400 hover:text-gray-600">
                <i class="ti ti-x text-xl"></i>
            </button>
        </div>

        <form id="shareModalForm" method="POST" action="" onsubmit="return confirmModalSend();">
            @csrf
            <div class="p-6 space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-default-500 uppercase mb-1">Blog Post</label>
                    <p id="modalBlogTitle" class="font-bold text-default-800 text-sm bg-default-50 p-2.5 rounded border border-default-200"></p>
                </div>

                <div class="flex items-center justify-between text-xs bg-amber-50 text-amber-800 p-2.5 rounded border border-amber-200">
                    <span class="flex items-center gap-1 font-medium">
                        <i class="ti ti-clock-hour-4 text-amber-600"></i>
                        Daily Quota Limit: <strong>100 emails/day</strong>
                    </span>
                    <span>Total Subscribers: <strong>{{ $totalSubscribers ?? 0 }}</strong></span>
                </div>

                <div>
                    <label class="block text-sm font-medium text-default-700 mb-1">Select Batch to Send <span class="text-red-500">*</span></label>
                    <select name="batch" id="modalBatchSelect" class="form-input w-full border border-gray-300 rounded p-2 text-sm bg-white" onchange="toggleModalCustomRange(this.value)">
                        @php
                            $totalSubs = $totalSubscribers ?? 0;
                            $batchSize = 100;
                            $numBatches = max(1, (int) ceil($totalSubs / $batchSize));
                        @endphp
                        @for($i = 0; $i < $numBatches; $i++)
                            @php
                                $start = ($i * $batchSize) + 1;
                                $end = min(($i + 1) * $batchSize, $totalSubs);
                                $count = max(0, $end - $start + 1);
                            @endphp
                            <option value="{{ $i * $batchSize }}">
                                Batch {{ $i + 1 }}: Subscribers #{{ $start }} to #{{ $end }} ({{ $count }} users)
                                @if($i == 0) — Day 1 (Recommended) @else — Day {{ $i + 1 }} @endif
                            </option>
                        @endfor
                        <option value="custom">Custom Range (Specify start & count)...</option>
                        <option value="all">All Subscribers ({{ $totalSubs }} users) — Warning: Exceeds 100 limit if > 100</option>
                    </select>
                </div>

                <!-- Custom Range inputs in Modal -->
                <div id="modalCustomRangeFields" class="hidden bg-gray-50 border border-gray-200 rounded p-3">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1">Start at #</label>
                            <input type="number" name="custom_start" value="1" min="1" max="{{ $totalSubs }}" class="form-input w-full border border-gray-300 rounded p-1.5 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1">How many users (max 100)</label>
                            <input type="number" name="custom_limit" value="100" min="1" max="500" class="form-input w-full border border-gray-300 rounded p-1.5 text-xs">
                        </div>
                    </div>
                </div>
            </div>

            <div class="px-6 py-3 bg-default-50 border-t border-default-200 flex justify-end gap-2">
                <button type="button" onclick="closeShareModal()" class="px-4 py-2 border border-gray-300 rounded text-xs font-bold text-gray-700 hover:bg-gray-100">Cancel</button>
                <button type="submit" class="btn bg-primary text-white py-2 px-4 rounded text-xs font-bold uppercase flex items-center gap-1 hover:opacity-90 transition">
                    <i class="ti ti-send"></i> Send Batch
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openShareModal(blogId, blogTitle) {
        const modal = document.getElementById('shareModal');
        const titleEl = document.getElementById('modalBlogTitle');
        const form = document.getElementById('shareModalForm');

        titleEl.textContent = blogTitle;
        form.action = "{{ url('admin/blogs') }}/" + blogId + "/share-google";

        modal.classList.remove('hidden');
    }

    function closeShareModal() {
        document.getElementById('shareModal').classList.add('hidden');
    }

    function toggleModalCustomRange(val) {
        const fields = document.getElementById('modalCustomRangeFields');
        if (val === 'custom') {
            fields.classList.remove('hidden');
        } else {
            fields.classList.add('hidden');
        }
    }

    function confirmModalSend() {
        const select = document.getElementById('modalBatchSelect');
        const selectedText = select.options[select.selectedIndex].text;
        return confirm("Are you sure you want to queue emails for:\n" + selectedText.trim() + "?");
    }
</script>
@endsection
