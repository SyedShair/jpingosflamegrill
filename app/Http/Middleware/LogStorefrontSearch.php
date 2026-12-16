<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Records what visitors search for on the storefront, for Admin > Visitors > "Top searches".
 *
 * It reads the search box from the URL (?q= / ?search= / ?s= / ?keyword= / ?query= / ?term=),
 * so it works with whatever search page or live-search the site has. It never slows down or
 * breaks a page: all logging happens after the response and any error is swallowed.
 */
class LogStorefrontSearch
{
    /** Query-string names that can hold a search. */
    public const PARAMS = ['q', 'search', 's', 'keyword', 'keywords', 'query', 'term'];

    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        try {
            if ($request->isMethod('GET')
                && $response->getStatusCode() < 400
                && ! self::looksLikeBot((string) $request->userAgent())) {
                $term = self::extractTerm($request->query());
                if ($term !== null) {
                    $this->record($request, $term);
                }
            }
        } catch (\Throwable $e) {
            // Logging must never affect the page.
        }

        return $response;
    }

    private function record(Request $request, string $term): void
    {
        $key = substr(sha1(
            ($request->hasSession() ? $request->session()->getId() : '') . '|' . $request->ip() . '|' . $request->userAgent()
        ), 0, 40);

        // Live search sends "p", "pi", "piz", "pizza": keep one row per search, not one per keystroke.
        $last = DB::table('search_logs')
            ->where('visitor_key', $key)
            ->where('created_at', '>=', now()->subMinutes(2))
            ->orderByDesc('id')
            ->first();

        if ($last) {
            if ($last->term === $term) {
                return;
            }
            if (self::isRefinement($last->term, $term)) {
                DB::table('search_logs')->where('id', $last->id)->update(['term' => $term]);

                return;
            }
        }

        DB::table('search_logs')->insert(['term' => $term, 'visitor_key' => $key, 'created_at' => now()]);
    }

    /** @param array<string,mixed> $query */
    public static function extractTerm(array $query): ?string
    {
        foreach (self::PARAMS as $name) {
            if (! isset($query[$name]) || ! is_string($query[$name])) {
                continue;
            }
            $t = trim(preg_replace('/\s+/u', ' ', strip_tags($query[$name])));
            $t = mb_strtolower(mb_substr($t, 0, 80));
            if (mb_strlen($t) >= 2) {
                return $t;
            }
        }

        return null;
    }

    /** True when one term is the other typed further / backspaced ("piz" -> "pizza"). */
    public static function isRefinement(string $previous, string $new): bool
    {
        return str_starts_with($new, $previous) || str_starts_with($previous, $new);
    }

    public static function looksLikeBot(string $userAgent): bool
    {
        return $userAgent === '' || (bool) preg_match('/bot|crawl|spider|slurp|preview|monitor|curl|wget/i', $userAgent);
    }
}
