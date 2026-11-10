@props([
    'name',
    'id' => null,
    'label' => null,
    'placeholder' => 'Sélectionner...',
    'options' => [],
    'selected' => null,
    'required' => false,
    'disabled' => false,
])

@php
    $id = $id ?? $name;
    $selectedValue = old($name, $selected);
@endphp

<div class="space-y-1.5">
    @if ($label)
        <label for="{{ $id }}" class="block text-xs font-extrabold text-slate-700 uppercase tracking-wider">
            {{ $label }} @if ($required) <span class="text-red-500">*</span> @endif
        </label>
    @endif

    <select id="{{ $id }}" name="{{ $name }}" {{ $required ? 'required' : '' }} {{ $disabled ? 'disabled' : '' }}
        data-searchable
        {{ $attributes->merge(['class' => 'w-full text-sm font-bold border-slate-300 rounded-xl shadow-xs']) }}>
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif

        @if (!empty($options))
            @foreach ($options as $key => $opt)
                @php
                    $val = is_array($opt) ? ($opt['value'] ?? $key) : (is_object($opt) ? ($opt->id ?? $opt->value ?? $key) : $key);
                    $text = is_array($opt) ? ($opt['label'] ?? $opt['name'] ?? $val) : (is_object($opt) ? ($opt->name ?? $opt->label ?? $val) : $opt);
                @endphp
                <option value="{{ $val }}" {{ (string)$selectedValue === (string)$val ? 'selected' : '' }}>
                    {{ $text }}
                </option>
            @endforeach
        @else
            {{ $slot }}
        @endif
    </select>

    @error($name)
        <span class="text-xs text-red-600 mt-1 block font-bold">{{ $message }}</span>
    @enderror
</div>

