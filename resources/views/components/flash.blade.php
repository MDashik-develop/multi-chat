@if (session('ok'))
    <p role="status" class="rounded-md bg-whatsapp/10 px-4 py-3 text-whatsapp">{{ session('ok') }}</p>
@endif
@if ($errors->any())
    <div role="alert" class="rounded-md bg-danger-soft px-4 py-3 text-danger">
        @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
    </div>
@endif
