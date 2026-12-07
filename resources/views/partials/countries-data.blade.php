{{-- Country list for the phone selector, loaded once per page. --}}
<script type="application/json" id="countries-data">{!! json_encode(collect(config('countries'))->map(fn ($c, $code) => [$code, $c[0], $c[1], $c[2], $c[3]])->values(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
