<table>
    <thead><tr><th scope="col">{{ $heading }}</th><th scope="col">Jumlah</th></tr></thead>
    <tbody>
    @foreach ($rows as $key => $total)
        <tr>
            <th scope="row">{{ isset($labels) ? ($labels[$key] ?? 'Status lainnya') : $key }}</th>
            <td>{{ number_format($total, 0, ',', '.') }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
