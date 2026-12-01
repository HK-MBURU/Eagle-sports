@extends('layouts.admin')

@section('title', 'Photo Gallery Management')
@section('page-title', 'Photo Gallery')

@section('content')
<div class="photos-admin-wrap">

    {{-- Header --}}
    <div class="pg-header">
        <div class="pg-header-left">
            <h1 class="pg-title">Photo Gallery</h1>
            <span class="pg-count">{{ $photos->total() }} photo{{ $photos->total() !== 1 ? 's' : '' }}</span>
        </div>
        <a href="{{ route('admin.photos.create') }}" class="pg-add-btn">
            <i class="bi bi-plus-lg"></i> Add Photos
        </a>
    </div>

    {{-- Alerts --}}
    @if(session('success'))
        <div class="pg-alert pg-alert-success"><i class="bi bi-check-circle"></i> {{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="pg-alert pg-alert-error"><i class="bi bi-exclamation-circle"></i> {{ session('error') }}</div>
    @endif

    {{-- Filters --}}
    <form method="GET" action="{{ route('admin.photos.index') }}" class="pg-filters">
        <input type="text" name="search" value="{{ request('search') }}"
               placeholder="Search photos…" class="pg-filter-input">

        <select name="category" class="pg-filter-select">
            <option value="">All Categories</option>
            @foreach($categories as $key => $label)
                <option value="{{ $key }}" {{ request('category') === $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>

        <select name="source_type" class="pg-filter-select">
            <option value="">All Sources</option>
            <option value="upload"        {{ request('source_type') === 'upload'        ? 'selected' : '' }}>Direct Upload</option>
            <option value="story"         {{ request('source_type') === 'story'         ? 'selected' : '' }}>From Stories</option>
            <option value="women_running" {{ request('source_type') === 'women_running' ? 'selected' : '' }}>Women Athletes</option>
            <option value="race_event"    {{ request('source_type') === 'race_event'    ? 'selected' : '' }}>Race Events</option>
        </select>

        <select name="status" class="pg-filter-select">
            <option value="">All Statuses</option>
            <option value="published" {{ request('status') === 'published' ? 'selected' : '' }}>Published</option>
            <option value="draft"     {{ request('status') === 'draft'     ? 'selected' : '' }}>Draft</option>
        </select>

        <button type="submit" class="pg-filter-btn"><i class="bi bi-search"></i> Filter</button>
        @if(request()->hasAny(['search','category','source_type','status']))
            <a href="{{ route('admin.photos.index') }}" class="pg-clear-btn">Clear</a>
        @endif
    </form>

    {{-- Grid --}}
    @if($photos->isEmpty())
        <div class="pg-empty">
            <i class="bi bi-images" style="font-size:48px;color:#b0bec5;"></i>
            <p>No photos yet. <a href="{{ route('admin.photos.create') }}">Add some photos</a> to get started.</p>
        </div>
    @else
        <div class="pg-grid">
            @foreach($photos as $photo)
            <div class="pg-card {{ $photo->status === 'draft' ? 'pg-card-draft' : '' }}">
                <div class="pg-card-img-wrap">
                    <img src="{{ $photo->display_url }}" alt="{{ $photo->alt_text ?? $photo->title }}"
                         loading="lazy" onerror="this.style.display='none'"
                         onclick="openLightbox({{ $loop->index }})" style="cursor:zoom-in">
                    @if($photo->is_featured)
                        <span class="pg-badge-featured"><i class="bi bi-star-fill"></i></span>
                    @endif
                    @if($photo->status === 'draft')
                        <span class="pg-badge-draft">Draft</span>
                    @endif
                    <div class="pg-card-overlay">
                        <button class="pg-ov-btn" title="View full size" onclick="openLightbox({{ $loop->index }})">
                            <i class="bi bi-arrows-fullscreen"></i>
                        </button>
                        <a href="{{ route('admin.photos.edit', $photo) }}" class="pg-ov-btn" title="Edit">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <form method="POST" action="{{ route('admin.photos.toggleFeatured', $photo) }}" style="display:inline">
                            @csrf @method('PATCH')
                            <button class="pg-ov-btn {{ $photo->is_featured ? 'pg-ov-active' : '' }}" title="{{ $photo->is_featured ? 'Unfeature' : 'Feature' }}">
                                <i class="bi bi-star{{ $photo->is_featured ? '-fill' : '' }}"></i>
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.photos.destroy', $photo) }}"
                              onsubmit="return confirm('Remove this photo from the gallery?')" style="display:inline">
                            @csrf @method('DELETE')
                            <button class="pg-ov-btn pg-ov-danger" title="Delete"><i class="bi bi-trash"></i></button>
                        </form>
                    </div>
                </div>
                <div class="pg-card-body">
                    <p class="pg-card-title" title="{{ $photo->title }}">{{ Str::limit($photo->title, 50) }}</p>
                    <span class="pg-card-cat">{{ $photo->category_name }}</span>
                    <span class="pg-card-source">
                        @if($photo->source_type === 'upload') <i class="bi bi-upload"></i>
                        @elseif($photo->source_type === 'story') <i class="bi bi-newspaper"></i>
                        @elseif($photo->source_type === 'women_running') <i class="bi bi-person"></i>
                        @else <i class="bi bi-calendar-event"></i>
                        @endif
                        {{ ucfirst(str_replace('_', ' ', $photo->source_type)) }}
                    </span>
                </div>
            </div>
            @endforeach
        </div>

        {{-- Infinite scroll sentinel --}}
        <div id="scrollSentinel" style="height:1px;margin-top:16px"></div>
        <div id="loadingSpinner" style="display:none;text-align:center;padding:28px 0">
            <span class="spinner-border spinner-border-sm text-secondary me-2"></span>
            <span style="font-size:13px;color:#667085">Loading more photos…</span>
        </div>
    @endif

</div>

{{-- ── Lightbox ── --}}
<div id="photoLightbox" onclick="closeLightbox(event)" style="
    display:none;position:fixed;inset:0;z-index:9999;
    background:rgba(5,12,25,.92);
    align-items:center;justify-content:center;flex-direction:column;">

    {{-- Top-right controls: Download + Close --}}
    <div style="position:absolute;top:16px;right:20px;display:flex;gap:10px;z-index:10001">
        <button id="lbDownload" title="Download image" style="
            background:rgba(255,255,255,.12);border:1.5px solid rgba(255,255,255,.2);
            color:#fff;width:40px;height:40px;border-radius:50%;
            font-size:1.1rem;cursor:pointer;display:grid;place-items:center;
            transition:background .15s;">
            <i class="bi bi-download"></i>
        </button>
        <button onclick="lbClose()" style="
            background:rgba(255,255,255,.12);border:1.5px solid rgba(255,255,255,.2);
            color:#fff;width:40px;height:40px;border-radius:50%;
            font-size:1.3rem;cursor:pointer;display:grid;place-items:center;
            transition:background .15s;">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    {{-- Prev --}}
    <button id="lbPrev" onclick="lbNav(-1)" style="
        position:absolute;left:14px;top:50%;transform:translateY(-50%);
        background:rgba(255,255,255,.1);border:1.5px solid rgba(255,255,255,.2);
        color:#fff;width:48px;height:48px;border-radius:50%;
        font-size:1.5rem;cursor:pointer;display:grid;place-items:center;
        transition:background .15s;z-index:10001">
        <i class="bi bi-chevron-left"></i>
    </button>

    {{-- Next --}}
    <button id="lbNext" onclick="lbNav(1)" style="
        position:absolute;right:14px;top:50%;transform:translateY(-50%);
        background:rgba(255,255,255,.1);border:1.5px solid rgba(255,255,255,.2);
        color:#fff;width:48px;height:48px;border-radius:50%;
        font-size:1.5rem;cursor:pointer;display:grid;place-items:center;
        transition:background .15s;z-index:10001">
        <i class="bi bi-chevron-right"></i>
    </button>

    {{-- Image --}}
    <div style="max-width:92vw;max-height:82vh;position:relative;display:flex;align-items:center;justify-content:center">
        <img id="lbImg" src="" alt=""
             style="max-width:92vw;max-height:82vh;object-fit:contain;border-radius:6px;
                    box-shadow:0 20px 60px rgba(0,0,0,.7);display:block;opacity:0">
        <div id="lbSpinner" style="position:absolute;inset:0;
             display:none;place-items:center;background:rgba(5,12,25,.5);border-radius:6px">
            <span class="spinner-border text-light"></span>
        </div>
    </div>

    {{-- Caption --}}
    <div style="margin-top:16px;text-align:center;padding:0 60px;pointer-events:none">
        <p id="lbTitle" style="color:#fff;font-size:14px;font-weight:600;margin:0 0 4px"></p>
        <p id="lbCounter" style="color:rgba(255,255,255,.45);font-size:12px;margin:0"></p>
    </div>
</div>

<style>
.photos-admin-wrap { padding: 24px; }
.pg-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:20px; gap:12px; flex-wrap:wrap; }
.pg-header-left { display:flex; align-items:center; gap:12px; }
.pg-title { margin:0; font-size:22px; font-weight:800; color:#10284a; }
.pg-count { background:#e8edf5; color:#5a6a7e; font-size:13px; font-weight:600; padding:4px 10px; border-radius:20px; }
.pg-add-btn { display:inline-flex; align-items:center; gap:6px; background:#10284a; color:#fff; padding:10px 20px; border-radius:8px; text-decoration:none; font-size:13px; font-weight:700; }
.pg-add-btn:hover { background:#d62835; color:#fff; }

.pg-alert { padding:10px 16px; border-radius:8px; margin-bottom:16px; font-size:13px; font-weight:600; display:flex; align-items:center; gap:8px; }
.pg-alert-success { background:#e8f5e9; color:#2e7d32; border:1px solid #a5d6a7; }
.pg-alert-error { background:#ffebee; color:#c62828; border:1px solid #ef9a9a; }

.pg-filters { display:flex; flex-wrap:wrap; gap:10px; margin-bottom:24px; align-items:center; }
.pg-filter-input { padding:8px 14px; border:1.5px solid #dde3eb; border-radius:8px; font-size:13px; min-width:200px; flex:1 1 180px; }
.pg-filter-select { padding:8px 14px; border:1.5px solid #dde3eb; border-radius:8px; font-size:13px; background:#fff; cursor:pointer; }
.pg-filter-btn { padding:8px 18px; background:#10284a; color:#fff; border:none; border-radius:8px; font-size:13px; font-weight:700; cursor:pointer; display:inline-flex; align-items:center; gap:6px; }
.pg-clear-btn { padding:8px 14px; background:#f4f6f9; color:#5a6a7e; border-radius:8px; text-decoration:none; font-size:13px; font-weight:600; }

.pg-empty { text-align:center; padding:64px 24px; color:#667085; }
.pg-empty p { margin:12px 0 0; font-size:14px; }
.pg-empty a { color:#d62835; font-weight:700; }

.pg-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(200px,1fr)); gap:16px; }
.pg-card { border-radius:10px; overflow:hidden; background:#fff; box-shadow:0 1px 4px rgba(0,0,0,.08); border:1.5px solid #e8edf5; }
.pg-card-draft { opacity:.75; }
.pg-card-img-wrap { position:relative; aspect-ratio:4/3; overflow:hidden; background:#dde3eb; }
.pg-card-img-wrap img { width:100%; height:100%; object-fit:cover; display:block; transition:transform .2s; }
.pg-card:hover .pg-card-img-wrap img { transform:scale(1.04); }
.pg-badge-featured { position:absolute; top:8px; right:8px; background:#f59e0b; color:#fff; border-radius:50%; width:26px; height:26px; display:grid; place-items:center; font-size:12px; z-index:2; }
.pg-badge-draft { position:absolute; top:8px; left:8px; background:#64748b; color:#fff; border-radius:4px; font-size:10px; font-weight:700; padding:2px 6px; z-index:2; }
.pg-card-overlay { position:absolute; inset:0; background:rgba(10,25,47,.65); display:flex; align-items:center; justify-content:center; gap:8px; opacity:0; transition:opacity .15s; z-index:3; }
.pg-card:hover .pg-card-overlay { opacity:1; }
.pg-ov-btn { background:rgba(255,255,255,.15); border:1.5px solid rgba(255,255,255,.4); color:#fff; width:36px; height:36px; border-radius:8px; display:grid; place-items:center; cursor:pointer; font-size:14px; transition:background .15s; }
.pg-ov-btn:hover { background:rgba(255,255,255,.3); }
.pg-ov-active { background:#f59e0b !important; border-color:#f59e0b !important; }
.pg-ov-danger:hover { background:#ef4444 !important; border-color:#ef4444 !important; }
.pg-card-body { padding:10px 12px; }
.pg-card-title { margin:0 0 5px; font-size:12px; font-weight:700; color:#10284a; line-height:1.3; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.pg-card-cat { display:inline-block; font-size:10px; background:#e8edf5; color:#5a6a7e; border-radius:4px; padding:2px 7px; font-weight:600; margin-right:4px; }
.pg-card-source { display:inline-flex; align-items:center; gap:3px; font-size:10px; color:#9aa5b4; }
.pg-pagination { margin-top:28px; display:flex; justify-content:center; }

/* Lightbox hover states */
#lbPrev:hover, #lbNext:hover { background:rgba(255,255,255,.22) !important; }
#photoLightbox button:hover { background:rgba(255,255,255,.22) !important; }
#lbDownload:hover { background:rgba(255,255,255,.25) !important; border-color:rgba(255,255,255,.5) !important; }
#lbSpinner { display:none; }
</style>

@push('scripts')
<script>
(function () {
// ── Lightbox ───────────────────────────────────────────────────────────────
let lbPhotos = @json($photos->map(fn($p) => ['url' => $p->display_url, 'title' => $p->title]));
let lbIndex  = 0;
const preloadCache = {};

function preload(url) {
    if (!url || preloadCache[url]) return;
    const i = new Image();
    i.src = url;
    preloadCache[url] = i;
}

window.openLightbox = function (idx) {
    lbIndex = idx;
    document.getElementById('photoLightbox').style.display = 'flex';
    document.body.style.overflow = 'hidden';
    renderLb();
};

function renderLb() {
    const p       = lbPhotos[lbIndex];
    const img     = document.getElementById('lbImg');
    const spinner = document.getElementById('lbSpinner');

    // If the browser already has this URL decoded (grid thumbnail), show instantly
    if (img.src === p.url && img.complete && img.naturalWidth > 0) {
        img.style.opacity = '1';
        spinner.style.display = 'none';
    } else {
        img.style.opacity = '0';
        img.style.transition = '';
        spinner.style.display = 'grid';

        img.onload = () => {
            img.style.transition = 'opacity .15s';
            img.style.opacity    = '1';
            spinner.style.display = 'none';
        };
        img.onerror = () => {
            img.style.opacity    = '1';
            spinner.style.display = 'none';
        };

        img.src = p.url;
    }

    img.alt = p.title || '';
    document.getElementById('lbTitle').textContent   = p.title || '';
    document.getElementById('lbCounter').textContent = `${lbIndex + 1} / ${lbPhotos.length}`;
    document.getElementById('lbPrev').style.visibility = lbIndex === 0                   ? 'hidden' : 'visible';
    document.getElementById('lbNext').style.visibility = lbIndex === lbPhotos.length - 1 ? 'hidden' : 'visible';

    // Wire download button for the current photo
    const dlBtn = document.getElementById('lbDownload');
    dlBtn.onclick = (e) => { e.stopPropagation(); downloadLbImage(p.url, p.title); };

    // Preload neighbours so next/prev feels instant
    if (lbPhotos[lbIndex + 1]) preload(lbPhotos[lbIndex + 1].url);
    if (lbPhotos[lbIndex - 1]) preload(lbPhotos[lbIndex - 1].url);
}

function downloadLbImage(url, title) {
    const filename = (title || 'photo').replace(/[^a-z0-9_\-\s]/gi, '_').trim() + '.jpg';
    // Fetch as blob so browser triggers Save As instead of opening in a tab
    fetch(url)
        .then(r => r.blob())
        .then(blob => {
            const a = document.createElement('a');
            a.href     = URL.createObjectURL(blob);
            a.download = filename;
            a.click();
            setTimeout(() => URL.revokeObjectURL(a.href), 10000);
        })
        .catch(() => {
            // Fallback: open in new tab if fetch blocked (cross-origin)
            window.open(url, '_blank');
        });
}

window.lbNav = function (dir) {
    lbIndex = Math.max(0, Math.min(lbPhotos.length - 1, lbIndex + dir));
    renderLb();
};

window.lbClose = function () {
    document.getElementById('photoLightbox').style.display = 'none';
    document.body.style.overflow = '';
};

window.closeLightbox = function (e) {
    if (e.target === document.getElementById('photoLightbox')) lbClose();
};

document.addEventListener('keydown', e => {
    if (document.getElementById('photoLightbox').style.display !== 'flex') return;
    if (e.key === 'Escape')     lbClose();
    if (e.key === 'ArrowLeft')  lbNav(-1);
    if (e.key === 'ArrowRight') lbNav(1);
});

// ── Infinite scroll ────────────────────────────────────────────────────────
const grid     = document.querySelector('.pg-grid');
const sentinel = document.getElementById('scrollSentinel');
const spinner  = document.getElementById('loadingSpinner');

if (!grid || !sentinel) return;

let nextPage = {{ $photos->currentPage() + 1 }};
const lastPage = {{ $photos->lastPage() }};
let loading = false;

// Re-bind lightbox onclick by card position (called after new cards inserted)
function reindex() {
    grid.querySelectorAll('.pg-card').forEach((card, idx) => {
        const img = card.querySelector('.pg-card-img-wrap img');
        if (img) img.onclick = () => openLightbox(idx);
        const viewBtn = card.querySelector('.pg-card-overlay button:first-child');
        if (viewBtn) viewBtn.onclick = () => openLightbox(idx);
    });
}
reindex(); // bind initial cards (server-rendered onclick already works, this is harmless)

const observer = new IntersectionObserver(entries => {
    if (!entries[0].isIntersecting || loading || nextPage > lastPage) return;
    loading = true;
    spinner.style.display = '';

    const url = new URL(window.location.href);
    url.searchParams.set('page', nextPage);

    fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(r => r.text())
        .then(html => {
            const doc  = new DOMParser().parseFromString(html, 'text/html');
            const cards = [...doc.querySelectorAll('.pg-card')];

            // Extract photo data from fetched cards' images
            const newPhotos = [...doc.querySelectorAll('.pg-card-img-wrap img')].map(img => ({
                url:   img.getAttribute('src'),
                title: img.getAttribute('alt') || ''
            }));

            cards.forEach(c => grid.insertBefore(c, sentinel));
            lbPhotos = lbPhotos.concat(newPhotos);
            reindex();

            nextPage++;
            loading = false;
            spinner.style.display = 'none';
            if (nextPage > lastPage) observer.disconnect();
        })
        .catch(() => { loading = false; spinner.style.display = 'none'; });
}, { rootMargin: '300px' });

observer.observe(sentinel);
})();
</script>
@endpush
@endsection
