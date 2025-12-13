<?php
namespace App\Http\Controllers;

class TestController extends Controller
{
    public function testRustConnection()
    {
        $url = 'http://rust_iss:3000/last';
        $data = @file_get_contents($url);
        
        return response()->json([
            'url' => $url,
            'success' => $data !== false,
            'data' => $data ? json_decode($data, true) : null,
            'env_rust_base' => getenv('RUST_BASE'),
            'server_env' => $_ENV['RUST_BASE'] ?? 'not set',
            'php_info' => [
                'allow_url_fopen' => ini_get('allow_url_fopen'),
                'curl_version' => function_exists('curl_version') ? curl_version() : 'not available'
            ]
        ]);
    }
}