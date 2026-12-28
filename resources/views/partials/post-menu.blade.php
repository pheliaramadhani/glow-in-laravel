{{-- Menu titik tiga di kartu post: Edit + Delete, hanya untuk user yang membuat post ini sendiri --}}
@php
    $canEditPost = auth()->id() === $post->user_id && auth()->user()->isPostinger();
@endphp
@if ($canEditPost)
    <div class="post-dropdown" onclick="event.stopPropagation();">
        <button type="button" class="post-dropdown-btn" aria-label="Menu postingan" onclick="this.nextElementSibling.classList.toggle('show');">
            <i class="fa-solid fa-ellipsis"></i>
        </button>
        <div class="post-dropdown-content">
            <a href="{{ route('posts.edit', $post->id) }}"><i class="fa-solid fa-pen-to-square"></i> Edit</a>
            <form action="{{ route('posts.destroy', $post->id) }}" method="POST" style="margin:0;" onsubmit="return confirm('Hapus postingan ini?');">
                @csrf
                @method('DELETE')
                <button type="submit"><i class="fa-solid fa-trash"></i> Delete</button>
            </form>
        </div>
    </div>
@endif
