<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sky Free Shop | Portal Corporativo</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $authUser = auth()->user();
        $authEmpleado = null;
        $authPermissions = [];
        if ($authUser) {
            if (! request()->is('welcome')) {
                $authEmpleado = \App\Http\Controllers\EntregaController::resolverEmpleadoParaUsuario($authUser);
            }
            $authPermissions = $authUser->getAllPermissions()->pluck('name')->values();
        }
    @endphp
    <meta name="laravel-user" content='@json($authUser)'>
    <meta name="laravel-empleado" content='@json($authEmpleado)'>
    <meta name="laravel-permissions" content='@json($authPermissions)'>

    @php
        $manifestPath = public_path('react/manifest.json');
        $viteManifestPath = public_path('react/.vite/manifest.json');
        if (file_exists($viteManifestPath)) {
            $manifestPath = $viteManifestPath;
        }
        if (!file_exists($manifestPath)) {
            die('manifest.json no encontrado en public/react');
        }
        $manifest = json_decode(file_get_contents($manifestPath), true);
        $entry = $manifest['index.html'];
    @endphp

    {{-- CSS generado por Vite --}}
    @if(isset($entry['css']))
        @foreach($entry['css'] as $css)
            <link rel="stylesheet" href="{{ asset('react/'.$css) }}?v={{ filemtime(public_path('react/'.$css)) }}">
        @endforeach
    @endif
</head>
<body>
    <div id="root"></div>

    {{-- JS principal de React --}}
    <script type="module" src="{{ asset('react/'.$entry['file']) }}?v={{ filemtime(public_path('react/'.$entry['file'])) }}"></script>
</body>
</html>
