{{-- Advisory SEO checklist (B14, DEC-116): advice and a score, never blocks saving or publishing --}}
<section class="seo-check" aria-labelledby="seo-check-title">
    <h2 class="h2" id="seo-check-title">Search engine checklist <span class="badge seo-score {{ $seo['score'] >= 80 ? 'seo-good' : ($seo['score'] >= 50 ? 'seo-ok' : 'seo-low') }}">{{ $seo['score'] }}/100</span></h2>
    <p class="muted small">Advice only, based on the last saved version. It never stops you publishing.</p>
    <ul class="seo-list">
        @foreach ($seo['checks'] as $c)
            <li @class(['seo-pass' => $c['ok'], 'seo-todo' => ! $c['ok']])>
                <span aria-hidden="true">{{ $c['ok'] ? '✓' : '○' }}</span>
                <strong>{{ $c['label'] }}</strong><span class="visually-hidden">{{ $c['ok'] ? ': done' : ': to improve' }}</span>
                @unless ($c['ok'])<br><span class="small">{{ $c['tip'] }}</span>@endunless
            </li>
        @endforeach
    </ul>
</section>
