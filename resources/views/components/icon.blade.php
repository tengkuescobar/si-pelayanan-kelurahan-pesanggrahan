@props(['name'=>'file','size'=>20])
@php
$paths=[
 'home'=>'M3 10l9-7 9 7v11h-6v-7H9v7H3z',
 'file'=>'M5 3h10l4 4v14H5z M14 3v5h5 M8 12h8 M8 16h6',
 'folder'=>'M3 5h7l2 3h9v12H3z M3 11h18',
 'msg'=>'M3 4h18v13H9l-6 4z M7 9h10 M7 13h6',
 'chart'=>'M4 3v17h17 M8 15V9 M13 15V5 M18 15v-4',
 'check'=>'M5 11l4 4L20 4 M20 11v9H3V4h10',
 'users'=>'M15 8a4 4 0 1 1-8 0 4 4 0 0 1 8 0 M3 21a8 7 0 0 1 16 0M18 5q5 3 0 6M20 15q3 2 2 6',
 'bell'=>'M5 16c2-2 1-5 2-9 1-5 9-5 10 0 1 4 0 7 2 9l1 1H4z M10 21h4',
 'menu'=>'M3 6h18M3 12h18M3 18h18',
 'arrow'=>'M4 12h16M14 6l6 6-6 6',
 'search'=>'M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0 M15 15l6 6',
 'store'=>'M3 10l3-7h12l3 7q-2 5-6 1-3 4-6 0-4 4-6-1 M5 13v8h14v-8M10 21v-5h4v5',
 'pin'=>'M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0 M15 10a3 3 0 1 1-6 0 3 3 0 1 1 6 0',
 'clock'=>'M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0 M12 7v5l3 2',
 'box'=>'M3 4h18v5H3z M5 9v11h14V9 M10 13h4',
 'user'=>'M16 8a4 4 0 1 1-8 0 4 4 0 0 1 8 0 M4 21a8 7 0 0 1 16 0',
 'book'=>'M12 6Q8 3 2 5v14q6-2 10 1 4-3 10-1V5Q16 3 12 6v14',
 ];
@endphp
<svg aria-hidden="true" width="{{$size}}" height="{{$size}}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round" stroke-linecap="round"><path d="{{$paths[$name]??$paths['file']}}"/></svg>