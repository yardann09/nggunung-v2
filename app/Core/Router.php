<?php
declare(strict_types=1);
namespace App\Core;
final class Router {
    /** @var array<string,array<string,callable>> */
    private array $routes = [];
    public function get(string $name, callable $handler): void { $this->routes[$name]['GET'] = $handler; }
    public function post(string $name, callable $handler): void { $this->routes[$name]['POST'] = $handler; }
    public function dispatch(string $method, string $route): void {
        $method = strtoupper($method);
        if ($method === 'HEAD') { $method = 'GET'; }
        if (!isset($this->routes[$route])) {
            View::render('error', ['title'=>'Halaman tidak ditemukan','message'=>'Periksa alamat atau kembali ke Beranda.'], 404);return;
        }
        if (!isset($this->routes[$route][$method])) {
            header('Allow: '.implode(', ', array_keys($this->routes[$route])));
            View::render('error',['title'=>'Metode tidak tersedia','message'=>'Gunakan navigasi yang tersedia.'],405);return;
        }
        ($this->routes[$route][$method])();
    }
}
