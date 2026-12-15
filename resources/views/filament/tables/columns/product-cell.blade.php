<div class="ss-product-cell" style="display:inline-flex;align-items:center;gap:10px;vertical-align:middle;max-width:100%;">
    <div class="ss-product-cell-img-wrap" style="width:40px;height:40px;min-width:40px;max-width:40px;min-height:40px;max-height:40px;border-radius:8px;overflow:hidden;flex-shrink:0;display:flex;align-items:center;justify-content:center;">
        @if ($image)
            <img src="{{ $image }}" alt="{{ $name }}" class="ss-product-cell-img" loading="lazy" style="width:100%;height:100%;max-width:40px;max-height:40px;object-fit:cover;display:block;" />
        @else
            <div class="ss-product-cell-img-fallback" style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4" style="width:16px;height:16px;">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
                </svg>
            </div>
        @endif
    </div>
    <span class="ss-product-cell-name" style="font-size:0.8125rem;font-weight:600;line-height:1.25;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:260px;">{{ $name }}</span>
</div>
