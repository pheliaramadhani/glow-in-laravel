<x-app-layout>
    @push('styles')
        <link rel="stylesheet" href="{{ asset('assets/CSS/post.css') }}">
    @endpush

    <x-top-header title="Edit Post" />

    @php $isAnon = (bool) old('is_anonymous', $post->is_anonymous); $img = old('image', $post->image); @endphp

    <div class="container">
        <form id="post-form" action="{{ route('posts.update', $post) }}" method="POST" class="post-card">
            @csrf
            @method('PUT')

            <div class="post-header post-header-flex">
                <img src="{{ auth()->user()->profile_pic ?: 'https://ui-avatars.com/api/?name=' . urlencode(auth()->user()->name ?: auth()->user()->username) . '&background=ff6b00&color=ffffff' }}" class="avatar" alt="Avatar">
                <div>
                    <div class="post-user-row">
                        <span class="name">{{ auth()->user()->name ?: auth()->user()->username }}</span>
                        {{-- Pilihan Public / Anonim (sama dengan pages/edit_post.php Native) --}}
                        <div class="post-dropdown ml-14" onclick="event.stopPropagation();">
                            <button type="button" id="visibility-dropdown-btn" class="post-visibility-btn" onclick="this.nextElementSibling.classList.toggle('show');">
                                <span id="visibility-label">{{ $isAnon ? '🕵️ Anonim' : '🌐 Public' }}</span> <i class="fa-solid fa-chevron-down text-xs"></i>
                            </button>
                            <div class="post-dropdown-content dropdown-left-menu">
                                <button type="button" onclick="selectVisibility(0, '🌐 Public')">🌐 Public</button>
                                <button type="button" onclick="selectVisibility(1, '🕵️ Anonim')">🕵️ Anonim</button>
                            </div>
                        </div>
                        <input type="hidden" id="post-visibility" name="is_anonymous" value="{{ $isAnon ? 1 : 0 }}">
                    </div>
                    <div class="handle">{{ '@' . auth()->user()->username }}</div>
                </div>
            </div>

            <textarea id="post-content" name="content" class="post-textarea" placeholder="What's on your mind?" required>{{ old('content', $post->content) }}</textarea>
            @error('content')
                <p class="field-error">{{ $message }}</p>
            @enderror

            <input type="hidden" id="post-image" name="image" value="{{ $img }}">
            <div class="upload-box clickable-card" onclick="openImagePicker('post-image', 'onPostImagePicked')" style="cursor: pointer; border: 2px dashed #E5E7EB; padding: 16px; border-radius: 12px; text-align: center; margin: 12px 0;">
                <i class="fa-regular fa-image" style="color: #FF6B00; font-size: 20px;"></i>
                <span style="font-weight: 600; color: #374151; margin-left: 8px;">Pilih foto dari folder IMG / URL</span>
            </div>
            <div id="post-image-preview" class="tweet-media {{ $img ? '' : 'd-none' }}" style="position: relative; margin-bottom: 16px;">
                <img id="preview-img-tag" src="{{ $img }}" style="width: 100%; max-height: 300px; object-fit: cover; border-radius: 16px;" alt="Preview">
                <button type="button" onclick="removePostImage()" style="position: absolute; top: 12px; right: 12px; background: rgba(0,0,0,0.7); color: white; border: none; border-radius: 50%; width: 32px; height: 32px; cursor: pointer; font-size: 16px;">&times;</button>
            </div>

            <div class="post-actions">
                <a href="{{ route('posts.show', $post) }}" class="btn cancel">Cancel</a>
                <button type="submit" class="btn btn-primary submit">Update Post</button>
            </div>
        </form>
    </div>

    @include('partials.image-picker')

    @push('scripts')
    <script>
        function onPostImagePicked(url) {
            if (!url) return;
            const prev = document.getElementById('post-image-preview');
            const tag = document.getElementById('preview-img-tag');
            if (prev && tag) {
                tag.src = url;
                prev.classList.remove('d-none');
            }
        }

        function removePostImage() {
            const inp = document.getElementById('post-image');
            if (inp) inp.value = '';
            const prev = document.getElementById('post-image-preview');
            if (prev) prev.classList.add('d-none');
        }

        function selectVisibility(val, text) {
            const hiddenEl = document.getElementById('post-visibility');
            const labelEl = document.getElementById('visibility-label');
            if (hiddenEl) hiddenEl.value = val;
            if (labelEl) labelEl.textContent = text;
            document.querySelectorAll('.post-dropdown-content.show').forEach(el => el.classList.remove('show'));
        }
    </script>
    @endpush
</x-app-layout>
