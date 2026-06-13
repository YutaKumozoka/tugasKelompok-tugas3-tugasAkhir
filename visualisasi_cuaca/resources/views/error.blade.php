<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kesalahan - Visualisasi Cuaca</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-gray-900 text-white flex items-center justify-center">
    <div class="text-center p-8 bg-gray-800 rounded-xl border border-gray-700 max-w-md">
        <h1 class="text-4xl font-bold text-red-400 mb-4">Kesalahan</h1>
        <p class="text-gray-300 mb-6">{{ $pesan ?? 'Terjadi kesalahan yang tidak diketahui.' }}</p>
        <a href="/" class="inline-block px-6 py-3 bg-blue-600 hover:bg-blue-700 rounded-lg transition-colors">
            Kembali ke Beranda
        </a>
    </div>
</body>
</html>
