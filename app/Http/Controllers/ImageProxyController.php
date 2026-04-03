<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ImageProxyController extends Controller
{
    public function proxy(Request $request): mixed
    {
        $url = $request->query('url');

        if (! $url) {
            abort(400, 'Missing URL parameter');
        }

        // Validate that the URL is from an allowed domain (security check)
        $allowedDomains = [
            'pub-b5c33bd999a74f538faa401067581aa9.r2.dev',
            config('filesystems.disks.r2.url'),
        ];

        $urlHost = parse_url($url, PHP_URL_HOST);
        $isAllowed = false;

        foreach ($allowedDomains as $domain) {
            if ($domain === null) {
                continue;
            }
            // Extract host from domain if it's a full URL
            $domainHost = parse_url($domain, PHP_URL_HOST) ?? $domain;

            // Strict domain matching: exact match or subdomain of allowed domain
            if ($urlHost === $domainHost || str_ends_with($urlHost, '.'.$domainHost)) {
                $isAllowed = true;
                break;
            }
        }

        if (! $isAllowed) {
            abort(403, 'Domain not allowed');
        }

        try {
            // Fetch the image from R2
            $response = Http::timeout(10)->get($url);

            if (! $response->successful()) {
                abort(404, 'Image not found');
            }

            // Get content type from response or default to jpeg
            $contentType = $response->header('Content-Type') ?? 'image/jpeg';

            // Return the image with proper headers
            return response($response->body())
                ->header('Content-Type', $contentType)
                ->header('Cache-Control', 'public, max-age=31536000')
                ->header('Access-Control-Allow-Origin', '*');
        } catch (\Exception $e) {
            abort(500, 'Failed to fetch image');
        }
    }
}
