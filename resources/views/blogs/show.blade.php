<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $blog->title }} | Luxenet Blog</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="theme-color" content="#060d14">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Luxenet">
    <link rel="apple-touch-icon" href="{{ asset('images/app-icon.png') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { background-color: #060d14; color: white; }
        .article-container { max-width: 900px; margin: 0 auto; padding: 120px 5% 60px; }
        
        .article-header { text-align: center; margin-bottom: 40px; }
        .article-meta { color: var(--primary); font-size: 14px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: 20px; }
        .article-title { font-size: 3.5rem; font-weight: 800; line-height: 1.1; margin-bottom: 30px; }
        
        .article-cover { width: 100%; height: auto; max-height: 500px; object-fit: cover; border-radius: 24px; margin-bottom: 40px; border: 1px solid rgba(255, 255, 255, 0.1); }
        
        /* Typography for Rich Text Content from TinyMCE */
        .article-content { font-size: 1.125rem; line-height: 1.8; color: #d1d5db; }
        .article-content h1, .article-content h2, .article-content h3, .article-content h4 { color: white; font-weight: 700; margin-top: 2.5em; margin-bottom: 1em; }
        .article-content h2 { font-size: 2rem; }
        .article-content h3 { font-size: 1.5rem; }
        .article-content p { margin-bottom: 1.5em; }
        .article-content a { color: var(--primary); text-decoration: underline; text-underline-offset: 4px; }
        .article-content ul, .article-content ol { margin-bottom: 1.5em; padding-left: 2em; }
        .article-content ul { list-style-type: disc; }
        .article-content ol { list-style-type: decimal; }
        .article-content li { margin-bottom: 0.5em; }
        .article-content blockquote { border-left: 4px solid var(--primary); padding-left: 1.5em; margin: 2em 0; font-style: italic; color: #9ca3af; background: rgba(255, 255, 255, 0.02); padding: 1.5em; border-radius: 0 12px 12px 0; }
        .article-content img { max-width: 100%; height: auto; border-radius: 12px; margin: 2em auto; display: block; }
        .article-content pre, .article-content code { background: #111827; color: #e5e7eb; padding: 0.2em 0.4em; border-radius: 4px; font-family: monospace; font-size: 0.9em; }
        .article-content pre { padding: 1.5em; overflow-x: auto; margin: 2em 0; }

        .related-card {
            background: rgba(255, 255, 255, 0.03); 
            border: 1px solid rgba(255, 255, 255, 0.1); 
            border-radius: 16px;
            padding: 24px;
            transition: all 0.3s ease;
        }
        .related-card:hover { border-color: var(--primary); transform: translateY(-3px); }
    </style>
</head>
<body>

    <nav>
        <a href="{{ url('/') }}" class="logo">
            <img src="{{ asset('images/logo-light.png') }}" alt="Luxenet" style="height: 36px;">
        </a>
        <div class="nav-links hide-tablet">
            <a href="{{ url('/') }}">Home</a>
            <a href="{{ route('blogs.index') }}" style="color: var(--primary);">Blog</a>
            <a href="{{ url('/#services') }}">Services</a>
        </div>
        <a href="{{ route('blogs.index') }}" class="btn-login"><i class="fas fa-arrow-left mr-2"></i> All Blogs</a>
    </nav>

    <main class="article-container">
        <article>
            <header class="article-header">
                @php
                    $wordCount = str_word_count(strip_tags($blog->content));
                    $readTime = max(1, ceil($wordCount / 200));
                @endphp
                <div class="article-meta">
                    <i class="fas fa-calendar mr-1"></i> {{ $blog->published_at->format('F d, Y') }} 
                    @if($blog->author)
                        <span class="mx-3 text-gray-600">|</span> 
                        <i class="fas fa-user-edit mr-1"></i> By {{ $blog->author->name }}
                    @endif
                    <span class="mx-3 text-gray-600">|</span> 
                    <i class="fas fa-clock mr-1"></i> {{ $readTime }} min read
                </div>
                <h1 class="article-title">{{ $blog->title }}</h1>
                <p class="text-sm text-gray-400 mt-2"><i class="fas fa-eye mr-1"></i> Views: {{ $blog->read_count }}</p>
            </header>

            @if($blog->image)
                <img src="{{ asset('storage/' . $blog->image) }}" alt="{{ $blog->title }}" class="article-cover shadow-2xl">
            @endif

            <div class="article-content">
                {!! $blog->content !!}
            </div>
        </article>

<script>
if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
        navigator.serviceWorker.register("{{ asset('service-worker.js') }}")
            .then(reg => console.log('ServiceWorker registered', reg.scope))
            .catch(err => console.error('ServiceWorker registration failed:', err));
    });
}
</script>
            <div class="mt-24 pt-12 border-t border-white/10">
                <h3 class="text-2xl font-bold mb-8 flex items-center"><i class="fas fa-book-open text-primary mr-3"></i> Related Insights</h3>
                <div class="grid md:grid-cols-3 gap-6">
                    @foreach($relatedBlogs as $related)
                        <a href="{{ route('blogs.show', $related->slug) }}" class="related-card block">
                            <div class="text-[10px] text-primary font-bold uppercase tracking-widest mb-2">{{ $related->published_at->format('M d, Y') }}</div>
                            <h4 class="text-lg font-bold text-white mb-2 leading-tight">{{ $related->title }}</h4>
                            <p class="text-sm text-gray-400 line-clamp-2">{{ strip_tags($related->content) }}</p>
                        </a>
                    @endforeach
                </div>
            </div>
        
    </main>

    <footer class="py-12 border-t border-white/5 mt-10 text-center">
        <p class="text-gray-600 text-sm">© {{ date('Y') }} Luxenet. All rights reserved.</p>
    </footer>

</body>
</html>
