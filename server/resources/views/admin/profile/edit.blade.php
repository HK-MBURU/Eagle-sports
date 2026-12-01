@extends('layouts.admin')

@section('title', 'My Profile')
@section('page-title', 'My Profile')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-6 col-md-8">

        {{-- Avatar card --}}
        <div class="card border-0 shadow-sm mb-4" style="border-radius:16px;overflow:hidden">
            <div style="height:6px;background:linear-gradient(135deg,#10284a,#d62835)"></div>
            <div class="card-body p-4 text-center">

                {{-- Avatar circle --}}
                <div class="position-relative d-inline-block mb-3" id="avatarWrap">
                    @if($user->avatar)
                        <img id="avatarImg" src="{{ url('/images/' . $user->avatar) }}"
                             alt="{{ $user->name }}"
                             style="width:110px;height:110px;border-radius:50%;object-fit:cover;border:4px solid #10284a;">
                    @else
                        <div id="avatarInitials"
                             style="width:110px;height:110px;border-radius:50%;background:#10284a;
                                    display:flex;align-items:center;justify-content:center;
                                    font-size:2.5rem;font-weight:900;color:#fff;letter-spacing:-1px;
                                    border:4px solid #10284a;">
                            {{ strtoupper(substr($user->name, 0, 1)) }}
                        </div>
                    @endif

                    {{-- Camera button --}}
                    <button type="button" id="cameraBtn"
                            onclick="document.getElementById('avatarFileInput').click()"
                            title="Change photo"
                            style="position:absolute;bottom:4px;right:4px;width:34px;height:34px;
                                   border-radius:50%;background:#d62835;color:#fff;border:2.5px solid #fff;
                                   display:flex;align-items:center;justify-content:center;
                                   cursor:pointer;box-shadow:0 2px 8px rgba(0,0,0,.25);font-size:.85rem">
                        <i class="bi bi-camera-fill"></i>
                    </button>
                </div>

                <div>
                    <h5 class="fw-bold mb-0" style="color:#10284a">{{ $user->name }}</h5>
                    <p class="text-muted mb-1" style="font-size:.85rem">{{ $user->email }}</p>
                    <span class="badge" style="background:{{ $user->role === 'admin' ? '#d62835' : ($user->role === 'editor' ? '#2563eb' : '#6b7280') }};font-size:.72rem;padding:4px 10px;border-radius:999px">
                        {{ ucfirst($user->role) }}
                    </span>
                </div>

                @if($user->avatar)
                    <form method="POST" action="{{ route('admin.profile.remove-avatar') }}" class="mt-3"
                          onsubmit="return confirm('Remove your profile photo?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger">
                            <i class="bi bi-trash me-1"></i>Remove photo
                        </button>
                    </form>
                @endif
            </div>
        </div>

        {{-- Edit form --}}
        <div class="card border-0 shadow-sm" style="border-radius:16px;overflow:hidden">
            <div class="card-header bg-white border-bottom px-4 py-3">
                <h6 class="fw-bold mb-0" style="color:#10284a"><i class="bi bi-person-gear me-2"></i>Edit Profile</h6>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="{{ route('admin.profile.update') }}" enctype="multipart/form-data" id="profileForm">
                    @csrf

                    {{-- Hidden file input --}}
                    <input type="file" id="avatarFileInput" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif"
                           style="display:none" onchange="previewAvatar(this)">

                    {{-- Name --}}
                    <div class="mb-3">
                        <label for="name" class="form-label fw-semibold">Full Name</label>
                        <input type="text" id="name" name="name"
                               class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name', $user->name) }}" required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Email (read-only) --}}
                    <div class="mb-4">
                        <label class="form-label fw-semibold">Email Address</label>
                        <input type="email" class="form-control bg-light" value="{{ $user->email }}" readonly>
                        <div class="form-text">Contact your system administrator to change your email.</div>
                    </div>

                    {{-- Upload status --}}
                    <div id="uploadStatus" class="alert alert-info border-0 mb-3 py-2 px-3" style="display:none;font-size:.82rem">
                        <i class="bi bi-image me-1"></i>New photo selected — will be saved when you click "Save Changes".
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-check-circle me-2"></i>Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>

@push('styles')
<style>
.btn-primary {
    background: linear-gradient(135deg,#10284a,#1a3a6e);
    border: none;
}
.btn-primary:hover {
    background: linear-gradient(135deg,#0d1e3b,#10284a);
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(16,40,74,.3);
}
.form-control:focus { border-color:#10284a; box-shadow:0 0 0 .2rem rgba(16,40,74,.12); }
</style>
@endpush

@push('scripts')
<script>
function previewAvatar(input) {
    const file = input.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = function(e) {
        const wrap = document.getElementById('avatarWrap');
        const existing = wrap.querySelector('img,#avatarInitials');
        if (existing) existing.style.display = 'none';

        let img = document.getElementById('avatarPreviewNew');
        if (!img) {
            img = document.createElement('img');
            img.id = 'avatarPreviewNew';
            img.style.cssText = 'width:110px;height:110px;border-radius:50%;object-fit:cover;border:4px solid #d62835;';
            wrap.insertBefore(img, wrap.firstChild);
        }
        img.src = e.target.result;
        document.getElementById('uploadStatus').style.display = '';
    };
    reader.readAsDataURL(file);
}
</script>
@endpush
@endsection
