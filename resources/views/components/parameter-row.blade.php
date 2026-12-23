@props(['index', 'row' => []])
@php($name = "parameters[$index]")
@php($type = $row['type'] ?? 'text')
<li class="parameter rounded-lg border border-line p-4" data-type="{{ $type }}">
    <div class="grid gap-3 sm:grid-cols-[1fr_1fr_auto]">
        <label class="block text-sm text-soft">Query-র নাম<input class="field mt-1 font-mono text-base" name="{{ $name }}[name]" value="{{ $row['name'] ?? '' }}" maxlength="60" placeholder="search" spellcheck="false" required></label>
        <label class="block text-sm text-soft">মানের ধরন
            <select class="field mt-1 text-base" name="{{ $name }}[type]" data-parameter-type>
                @foreach (App\Enums\ParameterType::cases() as $case)<option value="{{ $case->value }}" @selected($type === $case->value)>{{ $case->label() }}</option>@endforeach
            </select>
        </label>
        <button type="button" class="icon-btn self-end hover:text-danger max-sm:justify-self-end" data-parameter-remove aria-label="এই query বাদ দিন" title="বাদ দিন"><x-icon name="trash" /></button>
    </div>
    <label class="for-ask mt-3 block text-sm text-soft">মানে কী, কখন কী বসাবে<textarea class="field mt-1 text-base [field-sizing:content]" name="{{ $name }}[meaning]" rows="2" maxlength="500" placeholder="যেমন: প্রোডাক্টের নাম। কাস্টমার “নীল শার্ট” চাইলে blue shirt বসাবে।">{{ $row['meaning'] ?? '' }}</textarea></label>
    <label class="for-choice mt-3 block text-sm text-soft">কোন কোন মান হতে পারে, কমা দিয়ে<input class="field mt-1 text-base" name="{{ $name }}[choices]" value="{{ $row['choices'] ?? '' }}" maxlength="1000" placeholder="S, M, L, XL"></label>
    <label class="for-fixed mt-3 block text-sm text-soft">যে মানটা সবসময় যাবে (AI এটা দেখবে না)<input class="field mt-1 text-base" name="{{ $name }}[value]" value="{{ $row['value'] ?? '' }}" maxlength="1000" placeholder="5"></label>
    <label class="for-ask mt-3 flex items-center gap-2 text-sm"><input type="checkbox" class="accent-brand" name="{{ $name }}[required]" value="1" @checked($row['required'] ?? false)> এটা ছাড়া খোঁজা যাবে না</label>
</li>
