@props(['v'])
{{ is_null($v) ? 'GRATIS' : 'Rp '.number_format($v, 0, ',', '.') }}
