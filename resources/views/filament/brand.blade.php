@php
    $owner = \App\Models\User::query()->first();
    $logo = $owner?->logo ? asset('storage/' . $owner->logo) : asset('icon.png');
@endphp

<div style="display:flex; align-items:center; gap:8px; min-width:0;">
    <img src="{{ $logo }}" alt="" style="width:32px; height:32px; border-radius:8px; object-fit:cover; flex-shrink:0;">

    <span style="font-weight:700; font-size:1rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:180px;">
        {{ $owner?->store_name ?: config('app.name') }}
    </span>
</div>
