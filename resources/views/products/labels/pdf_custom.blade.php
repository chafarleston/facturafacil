<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Etiquetas de productos</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            background: #ffffff;
            color: #000000;
            font-family: dejavusans, sans-serif;
        }
    </style>
</head>
<body>
@foreach($page as $item)
    @include('products.labels._custom_label', [
        'label' => $item['label'],
        'offsetX' => $item['offset_x'],
        'offsetY' => $item['offset_y'],
        'layout' => $layout,
        'size' => $size,
        'mode' => $mode,
    ])
@endforeach
</body>
</html>
