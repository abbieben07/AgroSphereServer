<?php

namespace App\Custom;

use Closure;
use GuzzleHttp\HandlerStack;
use Illuminate\Support\Facades\Cache;
use Kevinrob\GuzzleCache\CacheMiddleware;
use Kevinrob\GuzzleCache\Storage\LaravelCacheStorage;
use Kevinrob\GuzzleCache\Strategy\GreedyCacheStrategy;
use Kevinrob\GuzzleCache\Strategy\PrivateCacheStrategy;
use Kevinrob\GuzzleCache\Strategy\PublicCacheStrategy;
use Psr\Http\Message\RequestInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

class CachedMiddleware
{
    public static function getCache() : Closure
    {
        return function ($middleware) {
            $stack = HandlerStack::create();
            $stack->push(new CacheMiddleware(
                new PublicCacheStrategy(
                    new LaravelCacheStorage(
                        Cache::store(config("cache.default"))
                    )
                ),
            ), "public-cache");
            $stack->push(new CacheMiddleware(
                new PrivateCacheStrategy(
                    new LaravelCacheStorage(
                        Cache::store(config("cache.default"))
                    )
                ),
            ), "private-cache");
            return fn (RequestInterface $request, array $options) => $middleware($request, $options + [ "handler" => $stack ]);
        };
    }


    public static function getTimedCache($time = 3600) : Closure
    {
        return function ($middleware) use ($time) {
            $stack = HandlerStack::create();
            $stack->push(new CacheMiddleware(
                new GreedyCacheStrategy(
                    new LaravelCacheStorage(
                        Cache::store(config("cache.default"))
                    ), $time
                ),
            ), "greedy-cache");
            return fn (RequestInterface $request, array $options) => $middleware($request, $options + [ "handler" => $stack ]);
        };
    }


    public static function responseCache($time = 3600) : Closure
    {
        return function (ResponseInterface $response, array $options) use ($time) {
            $url = $response->getInfo("url");
            if ($response->getStatusCode() == 200) {
                Cache::put($url, $response, $time);
                Cache::put("{$url}_backup", $response);
                return $response;
            } else if (Cache::has("{$url}_backup")) {
                return Cache::get($url);
            } else {
                return $response;
            }
        };
    }

    public static function requestCache($time = 3600) : Closure
    {
        return function (RequestInterface $request, array $options) {
            $url = $request->getUri();
            return $request;
        };
    }
}
