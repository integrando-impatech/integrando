{!! $content->heading !!}

@foreach ($content->paragraphs as $paragraph)
{!! $paragraph !!}

@endforeach
@foreach ($content->details as $name => $value)
{!! $name !!}: {!! $value !!}
@endforeach

@if ($content->button)
{!! $content->button[0] !!}: {!! $content->button[1] !!}

@endif
@if ($content->closing)
{!! $content->closing !!}

@endif
Este é um e-mail automático. Não responda.
{!! route('home') !!}
