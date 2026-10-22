@if (session('status'))
    <p role="status" class="border-s-2 border-green-600 ps-3 text-sm text-green-700 dark:text-green-400">{{ session('status') }}</p>
@endif
@if(session('setup_messages'))
    <ul class="av3-notice" role="status">@foreach(session('setup_messages') as $message)<li>{{ $message }}</li>@endforeach</ul>
@endif
@if ($errors->any())
    <div role="alert" class="border-s-2 border-red-600 ps-3 text-sm text-red-700 dark:text-red-400">
        <p class="font-medium">Periksa kembali isian berikut.</p>
        <ul class="mt-1 list-inside list-disc">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
