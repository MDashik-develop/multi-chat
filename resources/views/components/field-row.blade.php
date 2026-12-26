@props(['index', 'row' => []])
@php($name = "fields[$index]")
<li class="grid gap-3 rounded-lg border border-line p-3 sm:grid-cols-[5fr_3fr_6fr_auto] sm:items-end">
    <label class="block text-sm text-soft">API-তে নাম<input class="field mt-1 font-mono text-sm" name="{{ $name }}[path]" value="{{ $row['path'] ?? '' }}" maxlength="200" placeholder="data.*.title" spellcheck="false" required></label>
    <label class="block text-sm text-soft">কী ধরনের
        <select class="field mt-1 text-base" name="{{ $name }}[kind]">
            <option value="data" @selected(($row['kind'] ?? '') === 'data')>তথ্য</option>
            <option value="image" @selected(($row['kind'] ?? '') === 'image')>ছবি</option>
            <option value="price" @selected(($row['kind'] ?? '') === 'price')>কাস্টমারের দাম</option>
        </select>
    </label>
    <label class="block text-sm text-soft">মানে<input class="field mt-1 text-base" name="{{ $name }}[meaning]" value="{{ $row['meaning'] ?? '' }}" maxlength="300" placeholder="প্রোডাক্টের নাম" required></label>
    <button type="button" class="icon-btn hover:text-danger max-sm:justify-self-end" data-field-remove aria-label="এই তথ্য বাদ দিন" title="বাদ দিন"><x-icon name="trash" /></button>
</li>
