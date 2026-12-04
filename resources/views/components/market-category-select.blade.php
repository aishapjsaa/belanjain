@props(['name' => 'category', 'selected' => '', 'type' => 'product', 'label' => 'Kategori'])
@php
    $options = $type === 'shop'
        ? ['Sayuran & Bumbu','Sayuran','Buah-buahan','Daging & Ayam','Ikan & Seafood','Telur & Susu','Sembako','Beras & Kacang','Bumbu Dapur & Rempah','Tahu & Tempe','Jajanan Pasar','Makanan & Minuman','Kebutuhan Rumah Tangga']
        : ['Sayuran','Bumbu','Bumbu Dapur & Rempah','Buah','Buah-buahan','Daging','Ayam & Unggas','Ikan','Seafood','Telur & Susu','Sembako','Beras & Kacang','Tahu & Tempe','Makanan Olahan','Jajanan Pasar','Minuman','Bahan Kue','Perlengkapan Rumah Tangga'];
    $selected = (string) $selected;
    $isCustom = $selected !== '' && !in_array($selected, $options, true);
@endphp
<div class="field bl-category-widget" data-bl-category-widget>
    <label>{{ $label }}</label>
    <select data-bl-category-preset required aria-label="Pilih {{ strtolower($label) }}">
        <option value="">-- Pilih kategori dagangan --</option>
        @foreach($options as $option)
            <option value="{{ $option }}" @selected(!$isCustom && $selected === $option)>{{ $option }}</option>
        @endforeach
        <option value="__other__" @selected($isCustom)>Lainnya — Isi sendiri</option>
    </select>
    <div class="bl-category-custom" data-bl-category-other-wrap @if(!$isCustom) hidden @endif>
        <label>Kategori lainnya</label>
        <input data-bl-category-other type="text" maxlength="60" value="{{ $isCustom ? $selected : '' }}" placeholder="Contoh: Bahan jamu tradisional" @if($isCustom) required @endif>
        <small class="muted">Tulis nama dagangan yang belum ada pada pilihan.</small>
    </div>
    <input type="hidden" name="{{ $name }}" data-bl-category-result value="{{ $selected }}">
</div>
<script>
(function () {
    // Skrip ditempatkan tepat setelah komponen, agar komponen bekerja tanpa build JS.
    const root = document.currentScript.previousElementSibling;
    const preset = root.querySelector('[data-bl-category-preset]');
    const otherWrap = root.querySelector('[data-bl-category-other-wrap]');
    const other = root.querySelector('[data-bl-category-other]');
    const result = root.querySelector('[data-bl-category-result]');
    const sync = function () {
        const isOther = preset.value === '__other__';
        otherWrap.hidden = !isOther;
        other.required = isOther;
        result.value = isOther ? other.value.trim() : preset.value;
    };
    preset.addEventListener('change', sync);
    other.addEventListener('input', sync);
    sync();
})();
</script>