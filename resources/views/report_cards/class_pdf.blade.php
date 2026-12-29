@php
    $firstHtml = $items->isNotEmpty() ? view('report_cards.pdf', $items->first())->render() : '';
    preg_match('/<style[^>]*>(.*?)<\/style>/is', $firstHtml, $styleMatch);
    $sharedStyles = $styleMatch[1] ?? '';
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Bulletins — {{ $schoolClass->name }} — {{ $period->name }}</title>
    <style>
        {!! $sharedStyles !!}
        .rc-page-break {
            page-break-after: always;
        }
        .rc-page-break:last-child {
            page-break-after: auto;
        }
    </style>
</head>
<body>
@foreach ($items as $index => $item)
    @php
        $html = $index === 0 ? $firstHtml : view('report_cards.pdf', $item)->render();
        preg_match('/<body[^>]*>(.*?)<\/body>/is', $html, $bodyMatch);
        $bodyContent = $bodyMatch[1] ?? '';
    @endphp
    <div class="rc-page-break">
        {!! $bodyContent !!}
    </div>
@endforeach
</body>
</html>
