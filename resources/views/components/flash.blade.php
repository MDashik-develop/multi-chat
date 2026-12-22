@if (session('ok'))
    <p role="status" class="rounded-md bg-whatsapp/10 px-4 py-3 text-whatsapp">{{ session('ok') }}</p>
@endif
@if ($errors->any())
    <div role="alert" class="rounded-md bg-red-50 px-4 py-3 text-red-800">
        @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
    </div>
@endif
