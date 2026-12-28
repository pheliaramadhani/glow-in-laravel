{{-- Label kategori postingan: pill di kanan header kartu post, sama seperti contoh di landing page.
     Tidak ditampilkan kalau postingan belum punya kategori. --}}
@props(['post'])

@if ($post->category && $post->category->name)
    <span class="post-category-tag">{{ $post->category->name }}</span>
@endif
