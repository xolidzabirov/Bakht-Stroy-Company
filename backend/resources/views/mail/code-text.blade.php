{{ $brand['storeName'] }} — {{ $badge }}

{{ $heading }}

{{ $greeting }}

{{ $intro }}

{{ $codeLabel }}: {{ $code }}
Код действует {{ $ttlMinutes }} мин. (одноразовый).
@if(!empty($details))

Детали запроса:
@foreach($details as $row)
- {{ $row['label'] }}: {{ $row['value'] }}
@endforeach
@endif

Безопасность: {{ $securityNote }}

{{ $ignoreNote }}

---
{{ $brand['storeName'] }}
@if($brand['address']){{ $brand['address'] }}
@endif
{{ $brand['workHours'] }}
@foreach($brand['phones'] as $phone)
{{ $phone['display'] }}
@endforeach
{{ $brand['frontendUrl'] }}
