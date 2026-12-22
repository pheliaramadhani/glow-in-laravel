<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories - Glow-in Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-[#f8f6f2] text-stone-800 min-h-screen">
    <div class="max-w-5xl mx-auto py-8 px-4 space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <a href="{{ url('/admin/dashboard') }}" class="text-sm text-stone-500 hover:text-stone-800">&larr; Kembali ke Dashboard</a>
                <h1 class="text-2xl font-bold mt-1">Manage Categories</h1>
                <p class="text-sm text-stone-500">Kelola kategori topik curhatan untuk pengguna Glow-in.</p>
            </div>
        </div>

        @if (session('success'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700">
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Form Tambah Kategori --}}
        <form action="{{ route('admin.categories.store') }}" method="POST" class="bg-white rounded-2xl border border-stone-200 p-5 shadow-sm space-y-4">
            @csrf
            <h2 class="font-semibold text-base">Tambah Kategori Baru</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Nama Kategori</label>
                    <input type="text" name="name" value="{{ old('name') }}" required
                        placeholder="Contoh: Kesehatan Mental"
                        class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm focus:outline-none focus:border-amber-500">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Deskripsi</label>
                    <input type="text" name="description" value="{{ old('description') }}"
                        placeholder="Deskripsi singkat topik"
                        class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm focus:outline-none focus:border-amber-500">
                </div>
            </div>
            <button type="submit" class="rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-sm font-medium px-4 py-2">
                Simpan Kategori
            </button>
        </form>

        {{-- Tabel Kategori --}}
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
            <table class="w-full text-sm text-left">
                <thead class="bg-stone-50 border-b border-stone-200 text-stone-600">
                    <tr>
                        <th class="py-3 px-4">ID</th>
                        <th class="py-3 px-4">Nama &amp; Deskripsi</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($categories as $category)
                        <tr class="align-top">
                            <td class="py-3 px-4 text-stone-500">#{{ $category->id }}</td>
                            <td class="py-3 px-4">
                                <form action="{{ route('admin.categories.update', $category) }}" method="POST" class="space-y-2">
                                    @csrf
                                    @method('PUT')
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                                        <input type="text" name="name" value="{{ $category->name }}" required
                                            class="rounded-lg border border-stone-300 px-2.5 py-1.5 text-sm">
                                        <input type="text" name="description" value="{{ $category->description }}"
                                            class="rounded-lg border border-stone-300 px-2.5 py-1.5 text-sm">
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <button type="submit" class="rounded-lg bg-stone-800 hover:bg-stone-900 text-white text-xs px-3 py-1.5">
                                            Update
                                        </button>
                                    </div>
                                </form>
                            </td>
                            <td class="py-3 px-4 text-right">
                                <form action="{{ route('admin.categories.destroy', $category) }}" method="POST"
                                    onsubmit="return confirm('Hapus kategori ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 text-xs px-3 py-1.5">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="py-6 px-4 text-center text-stone-500">Belum ada kategori.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>