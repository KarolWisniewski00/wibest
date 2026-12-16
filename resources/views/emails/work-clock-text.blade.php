WIBEST RCP · {!! $category !!}

{!! $heading !!}
{!! $summary !!}

@foreach ($details + $device as $label => $value)
{!! $label !!}: {!! $value !!}
@endforeach
@if ($dashboardUrl)

Otwórz panel WIBEST: {!! $dashboardUrl !!}
@endif
