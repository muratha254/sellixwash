<style>
    .sx-id-sheet { display: flex; flex-wrap: wrap; gap: 8px; justify-content: flex-start; }
    .sx-id-tag { width: 250px; min-height: 132px; box-sizing: border-box; border: 1px dashed #111; border-radius: 8px; padding: 12px 14px; background: #fff; color: #111; text-align: left; }
    .sx-id-tag strong { display: block; font-size: 18px; line-height: 1.2; }
    .sx-id-tag .phone { margin: 4px 0 0; font-size: 16px; font-weight: 700; }
    .sx-id-tag .pay { display: inline-block; margin-top: 6px; padding: 1px 8px; border: 1px solid #111; border-radius: 999px; font-size: 12px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
    .sx-id-tag .meta { margin: 8px 0 0; font-size: 12px; }
</style>
<div class="sx-id-sheet">
    @foreach($labels as $label)
        <article class="sx-id-tag">
            <strong>{{ $label['name'] }}</strong>
            <p class="phone">{{ $label['phone'] }}</p>
            <span class="pay">{{ $label['payment'] }}</span>
            <p class="meta">{{ $label['order'] }} · {{ $label['item'] }}@if($label['piece'] !== '') · {{ $label['piece'] }}@endif</p>
        </article>
    @endforeach
</div>
