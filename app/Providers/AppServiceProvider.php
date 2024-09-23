<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Response;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {

        Response::macro('success', function (string $message, $object = []) {
            return response()->json([
                "status"   => "1",
                "isSuccess" => "true",
                "message" => $message,
                "data"  => (object)$object,
                "errors" => (object)[]
            ], 200);
        });

        Response::macro('error', function (string $message, $e = []) {
            return response()->json([
                "isSuccess" => "false",
                "status"   => '0',
                "message" => $message,
                "data" => (object)[],
                "errors"  => (object)$e
            ], 200);
        });

 
        Response::macro('unauthorized', function () {
            return response()->json([
                "isSuccess" => "false",
                "status"   => "0",
                "message" => "Unauthorized!",
                "data" => (object)[],
                "errors" => (object)[]
            ], 401);
        });

        Response::macro('not_found', function () {
            return response()->json([
                "isSuccess" => "false",
                "status"   => 404,
                "message" => "Route not found!",
                "data" => (object)[],
                "error" => (object)[]
            ], 404);
        });
    }
}
