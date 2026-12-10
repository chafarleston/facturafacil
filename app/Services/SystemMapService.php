<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use ReflectionMethod;
use SplFileInfo;

/**
 * Construye el mapa del sistema: módulos curados + rutas, clases y vistas reales.
 * Se cachea para no escanear el proyecto en cada visita a /system-map.
 */
class SystemMapService
{
    private const CACHE_KEY = 'system_map_data';
    private const CACHE_TTL = 3600;

    public function data(bool $refresh = false): array
    {
        if ($refresh) {
            Cache::forget(self::CACHE_KEY);
        }

        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL, fn () => $this->build());
    }

    public function build(): array
    {
        $modules = config('system_map.modules', []);
        $flowsConfig = config('system_map.flows', []);
        $glossary = config('system_map.glossary', []);

        $controllers = $this->scanClasses(app_path('Http/Controllers'), 'App\\Http\\Controllers');
        $services = $this->scanClasses(app_path('Services'), 'App\\Services');
        $models = $this->scanClasses(app_path('Models'), 'App\\Models');
        $views = $this->scanViews($modules);
        $routes = $this->scanRoutes($modules);

        $classIndex = [];
        foreach (['controller' => $controllers, 'service' => $services, 'model' => $models] as $type => $list) {
            foreach ($list as $short => $meta) {
                $classIndex[$short] = ['type' => $type, 'meta' => $meta];
            }
        }

        $nodes = [];
        $edges = [];
        $edgeKeys = [];

        $addNode = function (string $id, array $data) use (&$nodes): void {
            if (!isset($nodes[$id])) {
                $nodes[$id] = array_merge(['id' => $id], $data);
            }
        };

        $addEdge = function (string $source, string $target, string $type, string $label) use (&$edges, &$edgeKeys): void {
            if ($source === $target) {
                return;
            }
            $key = $source . '|' . $target . '|' . $type;
            if (isset($edgeKeys[$key])) {
                return;
            }
            $edgeKeys[$key] = true;
            $edges[] = [
                'id' => 'edge:' . count($edges),
                'source' => $source,
                'target' => $target,
                'type' => $type,
                'label' => $label,
            ];
        };

        foreach ($modules as $moduleId => $module) {
            $addNode('module:' . $moduleId, [
                'type' => 'module',
                'label' => $module['name'] ?? $moduleId,
                'module' => $moduleId,
                'description' => $module['description'] ?? '',
                'icon' => $module['icon'] ?? 'fa-cube',
                'color' => $module['color'] ?? '#64748b',
            ]);
        }

        foreach ($modules as $moduleId => $module) {
            foreach (['controller' => 'controllers', 'service' => 'services', 'model' => 'models'] as $type => $key) {
                foreach (($module[$key] ?? []) as $short) {
                    if (!isset($classIndex[$short])) {
                        continue;
                    }
                    $meta = $classIndex[$short]['meta'];
                    $id = $type . ':' . $short;
                    $addNode($id, [
                        'type' => $type,
                        'label' => $short,
                        'module' => $moduleId,
                        'description' => $meta['description'] ?: ucfirst($type) . ' ' . $short,
                        'file' => $meta['file'],
                        'class' => $meta['class'],
                        'methods' => $meta['methods'],
                    ]);
                    $addEdge('module:' . $moduleId, $id, 'belongs', 'incluye');
                }
            }

            foreach (($module['views'] ?? []) as $dir) {
                if (!isset($views[$dir])) {
                    continue;
                }
                $id = 'view:' . $dir;
                $addNode($id, [
                    'type' => 'view',
                    'label' => $dir . '/',
                    'module' => $moduleId,
                    'description' => 'Vistas de ' . $dir . ' (' . $views[$dir]['file_count'] . ' archivos).',
                    'file' => 'resources/views/' . $dir,
                    'files' => $views[$dir]['files'],
                ]);
                $addEdge('module:' . $moduleId, $id, 'belongs', 'incluye');
            }

            foreach (($module['routes'] ?? []) as $routeName) {
                if (!isset($routes[$routeName])) {
                    continue;
                }
                $route = $routes[$routeName];
                $id = 'route:' . $routeName;
                $addNode($id, [
                    'type' => 'route',
                    'label' => implode('|', $route['methods']) . ' /' . $route['uri'],
                    'module' => $moduleId,
                    'description' => 'Ruta "' . $routeName . '" → ' . $route['action'],
                    'route' => $route,
                ]);
                $addEdge('module:' . $moduleId, $id, 'belongs', 'incluye');

                if ($route['controller'] && isset($nodes['controller:' . $route['controller']])) {
                    $addEdge($id, 'controller:' . $route['controller'], 'handles', 'maneja');
                }
            }

            foreach (($module['connections'] ?? []) as $source => $targets) {
                if (!isset($classIndex[$source])) {
                    continue;
                }
                $sourceType = $classIndex[$source]['type'];
                foreach ((array) $targets as $target) {
                    if (!isset($classIndex[$target])) {
                        continue;
                    }
                    $targetType = $classIndex[$target]['type'];
                    $sourceId = $sourceType . ':' . $source;
                    $targetId = $targetType . ':' . $target;
                    if (isset($nodes[$sourceId]) && isset($nodes[$targetId])) {
                        $addEdge($sourceId, $targetId, 'uses', 'usa');
                    }
                }
            }
        }

        $flows = [];
        foreach ($flowsConfig as $flowId => $flow) {
            $steps = [];
            foreach (($flow['steps'] ?? []) as $step) {
                if (isset($step['node']) && isset($nodes[$step['node']])) {
                    $steps[] = $step;
                }
            }
            if (count($steps) >= 2) {
                $flows[] = [
                    'id' => $flowId,
                    'name' => $flow['name'] ?? $flowId,
                    'description' => $flow['description'] ?? '',
                    'steps' => $steps,
                ];
            }
        }

        $classes = [];
        foreach ($classIndex as $short => $entry) {
            $meta = $entry['meta'];
            $classes[] = [
                'name' => $short,
                'class' => $meta['class'],
                'type' => $entry['type'],
                'module' => $this->classModule($short, $modules),
                'file' => $meta['file'],
                'description' => $meta['description'],
                'methods' => $meta['methods'],
            ];
        }
        usort($classes, function ($a, $b) {
            return [$a['module'], $a['type'], $a['name']] <=> [$b['module'], $b['type'], $b['name']];
        });

        return [
            'meta' => [
                'generated_at' => now()->toDateTimeString(),
                'cache_ttl' => self::CACHE_TTL,
                'modules' => count($modules),
                'nodes' => count($nodes),
                'edges' => count($edges),
                'routes' => count($routes),
                'classes' => count($classes),
                'views' => count($views),
                'flows' => count($flows),
            ],
            'modules' => array_map(function ($id, $module) {
                return [
                    'id' => $id,
                    'name' => $module['name'] ?? $id,
                    'description' => $module['description'] ?? '',
                    'icon' => $module['icon'] ?? 'fa-cube',
                    'color' => $module['color'] ?? '#64748b',
                ];
            }, array_keys($modules), array_values($modules)),
            'nodes' => array_values($nodes),
            'edges' => $edges,
            'flows' => $flows,
            'routes' => array_values($routes),
            'classes' => $classes,
            'views' => array_values($views),
            'glossary' => $glossary,
        ];
    }

    /**
     * @return array<string, array{class:string,short:string,file:string,description:string,methods:array<int,array{name:string,description:string}>}>
     */
    private function scanClasses(string $path, string $namespace): array
    {
        $out = [];
        if (!is_dir($path)) {
            return $out;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if (!$file instanceof SplFileInfo || $file->getExtension() !== 'php') {
                continue;
            }

            $relative = str_replace([$path . DIRECTORY_SEPARATOR, '.php'], '', $file->getPathname());
            $relative = str_replace('\\', '/', $relative);
            $fqcn = $namespace . '\\' . str_replace('/', '\\', $relative);

            if (!class_exists($fqcn)) {
                continue;
            }

            $reflection = new ReflectionClass($fqcn);
            if ($reflection->isAbstract()) {
                continue;
            }

            $short = $reflection->getShortName();
            $methods = [];
            foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                if ($method->getDeclaringClass()->getName() !== $fqcn) {
                    continue;
                }
                $methods[] = [
                    'name' => $method->getName(),
                    'description' => $this->docSummary($method->getDocComment()),
                ];
            }

            $out[$short] = [
                'class' => $fqcn,
                'short' => $short,
                'file' => str_replace(base_path() . DIRECTORY_SEPARATOR, '', $file->getPathname()),
                'description' => $this->docSummary($reflection->getDocComment()),
                'methods' => $methods,
            ];
        }

        ksort($out);

        return $out;
    }

    private function scanViews(array $modules): array
    {
        $viewsPath = resource_path('views');
        $out = [];
        if (!is_dir($viewsPath)) {
            return $out;
        }

        foreach (glob($viewsPath . '/*', GLOB_ONLYDIR) ?: [] as $dir) {
            $name = basename($dir);
            $files = [];
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS)
            );
            foreach ($iterator as $file) {
                if ($file instanceof SplFileInfo && str_ends_with($file->getFilename(), '.blade.php')) {
                    $files[] = str_replace(resource_path() . DIRECTORY_SEPARATOR, '', $file->getPathname());
                }
            }
            sort($files);
            $out[$name] = [
                'name' => $name,
                'module' => $this->viewModule($name, $modules),
                'file_count' => count($files),
                'files' => $files,
            ];
        }

        ksort($out);

        return $out;
    }

    private function scanRoutes(array $modules): array
    {
        $out = [];
        foreach (Route::getRoutes() as $route) {
            $name = $route->getName();
            if (!$name) {
                continue;
            }
            if (
                str_starts_with($name, '_')
                || str_contains($name, 'generated::')
                || str_starts_with($name, 'livewire')
                || str_starts_with($name, 'sanctum')
                || str_starts_with($name, 'ignition')
            ) {
                continue;
            }

            $action = $route->getActionName();
            $controller = null;
            $method = null;
            if (is_string($action) && str_contains($action, '@')) {
                [$class, $method] = explode('@', $action, 2);
                $controller = class_basename($class);
            }

            $methods = array_values(array_diff($route->methods(), ['HEAD']));
            $uri = $route->uri();

            $out[$name] = [
                'name' => $name,
                'methods' => $methods,
                'uri' => $uri,
                'action' => $action,
                'controller' => $controller,
                'method' => $method,
                'module' => $this->routeModule($name, $uri, $modules),
                'middleware' => array_values(array_filter($route->gatherMiddleware(), 'is_string')),
            ];
        }

        ksort($out);

        return $out;
    }

    private function routeModule(string $name, string $uri, array $modules): string
    {
        foreach ($modules as $moduleId => $module) {
            foreach (($module['route_patterns'] ?? []) as $pattern) {
                if ($pattern !== '' && (str_starts_with($name, $pattern) || str_starts_with($uri, $pattern))) {
                    return $moduleId;
                }
            }
        }

        return 'otros';
    }

    private function classModule(string $short, array $modules): string
    {
        foreach ($modules as $moduleId => $module) {
            $names = array_merge(
                $module['controllers'] ?? [],
                $module['services'] ?? [],
                $module['models'] ?? []
            );
            if (in_array($short, $names, true)) {
                return $moduleId;
            }
        }

        return 'otros';
    }

    private function viewModule(string $name, array $modules): string
    {
        foreach ($modules as $moduleId => $module) {
            if (in_array($name, $module['views'] ?? [], true)) {
                return $moduleId;
            }
        }

        return 'otros';
    }

    private function docSummary(?string $doc): string
    {
        if (!$doc) {
            return '';
        }

        $doc = trim($doc);
        $doc = preg_replace('#^/\*\*|\*/$#', '', $doc) ?? $doc;
        foreach (preg_split('/\R/', $doc) ?: [] as $line) {
            $line = trim(preg_replace('/^\s*\*\s?/', '', $line) ?? '');
            if ($line === '' || str_starts_with($line, '@')) {
                continue;
            }

            return Str::limit($line, 200);
        }

        return '';
    }
}
