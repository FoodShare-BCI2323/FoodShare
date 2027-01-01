<?php
/** Geocode the explicitly approved public UMPSA Pekan cafeteria location. */
function request_geocode_pickup_location(string $pickupLocation, string $district): ?array
{
    $normalise = static function (string $value): string {
        return strtolower(trim((string) preg_replace('/\s+/', ' ', $value)));
    };
    $pickupLocation = trim($pickupLocation);
    $district = trim($district);
    if ($normalise($pickupLocation) !== 'umpsa pekan cafeteria' || $normalise($district) !== 'pekan') {
        return null;
    }

    $queries = [
        ['query' => 'UMPSA Pekan Cafeteria, Pekan, Pahang, Malaysia', 'exact' => true],
        ['query' => 'Universiti Malaysia Pahang Al-Sultan Abdullah, Pekan, Malaysia', 'exact' => false],
        ['query' => 'UMPSA Pekan Campus, Pahang, Malaysia', 'exact' => false],
        ['query' => 'Universiti Malaysia Pahang, Pekan, Pahang, Malaysia', 'exact' => false],
    ];
    $cachePath = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
        . DIRECTORY_SEPARATOR . 'foodshare_member3_nominatim_cache.json';
    $cacheFile = @fopen($cachePath, 'c+');
    if ($cacheFile === false || !flock($cacheFile, LOCK_EX)) {
        if (is_resource($cacheFile)) fclose($cacheFile);
        return null;
    }

    $readCache = static function ($handle): array {
        rewind($handle);
        $contents = stream_get_contents($handle);
        $decoded = is_string($contents) ? json_decode($contents, true) : null;
        return is_array($decoded) ? $decoded : [];
    };
    $writeCache = static function ($handle, array $cache): bool {
        $encoded = json_encode($cache, JSON_UNESCAPED_SLASHES);
        if (!is_string($encoded)) return false;
        rewind($handle);
        if (!ftruncate($handle, 0)) return false;
        return fwrite($handle, $encoded) === strlen($encoded) && fflush($handle);
    };

    try {
        $cache = $readCache($cacheFile);
        if (!isset($cache['items']) || !is_array($cache['items'])) $cache['items'] = [];
        foreach ($queries as $item) {
            $cacheKey = hash('sha256', $item['query']);
            $cached = $cache['items'][$cacheKey] ?? null;
            if (is_array($cached) && (int) ($cached['expires_at'] ?? 0) > time()) {
                if (isset($cached['lat'], $cached['lon'], $cached['precision'])
                    && is_numeric($cached['lat']) && is_numeric($cached['lon'])) {
                    return ['lat' => (float) $cached['lat'], 'lon' => (float) $cached['lon'], 'precision' => $cached['precision']];
                }
                continue;
            }

            $delay = (int) ceil((1.0 - (microtime(true) - (float) ($cache['last_request_at'] ?? 0))) * 1000000);
            if ($delay > 0) usleep($delay);
            $cache['last_request_at'] = microtime(true);
            if (!$writeCache($cacheFile, $cache)) return null;

            $url = 'https://nominatim.openstreetmap.org/search?' . http_build_query([
                'q' => $item['query'],
                'format' => 'jsonv2',
                'addressdetails' => 1,
                'limit' => 1,
                'countrycodes' => 'my',
            ], '', '&', PHP_QUERY_RFC3986);
            $curl = curl_init($url);
            if ($curl === false) {
                error_log('FoodShare Nominatim: cURL initialization failed.');
                return null;
            }
            curl_setopt_array($curl, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 2,
                CURLOPT_TIMEOUT => 4,
                CURLOPT_USERAGENT => 'FoodShare Member 3 Pickup Requests/1.0 (server-side public campus map)',
                CURLOPT_HTTPHEADER => ['Accept: application/json'],
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ]);
            $response = curl_exec($curl);
            $httpStatus = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
            $curlError = curl_error($curl);
            curl_close($curl);
            if (!is_string($response) || $httpStatus !== 200) {
                error_log('FoodShare Nominatim: request failed; HTTP ' . $httpStatus . ($curlError !== '' ? '; cURL: ' . $curlError : '.'));
                $cache['items'][$cacheKey] = ['expires_at' => time() + 3600];
                $writeCache($cacheFile, $cache);
                continue;
            }

            $results = json_decode($response, true);
            $result = is_array($results) && isset($results[0]) && is_array($results[0]) ? $results[0] : null;
            $coordinates = null;
            if ($result && isset($result['lat'], $result['lon']) && is_numeric($result['lat']) && is_numeric($result['lon'])) {
                $lat = (float) $result['lat'];
                $lon = (float) $result['lon'];
                $displayName = (string) ($result['display_name'] ?? '');
                $name = (string) ($result['name'] ?? '');
                $country = strtolower((string) ($result['address']['country_code'] ?? ''));
                $place = strtolower($name . ' ' . $displayName);
                $campusMatch = preg_match('/\b(?:umpsa|ump|universiti malaysia pahang|university malaysia pahang)\b/i', $place) === 1;
                $pekanMatch = stripos($displayName, 'Pekan') !== false;
                $pahangMatch = stripos($displayName, 'Pahang') !== false;
                $cafeteriaMatch = preg_match('/\b(?:cafeteria|cafe|caf[eé])\b/i', $name . ' ' . $displayName) === 1;
                $addressType = strtolower((string) ($result['addresstype'] ?? ''));
                $preciseTypes = ['house', 'building', 'amenity', 'shop', 'restaurant', 'cafe', 'fast_food', 'university', 'college', 'campus'];
                $validCoordinates = $lat >= -90 && $lat <= 90 && $lon >= -180 && $lon <= 180;
                $validCampus = $validCoordinates && $country === 'my' && $campusMatch && $pekanMatch && $pahangMatch;
                if ($validCampus && in_array($addressType, $preciseTypes, true)) {
                    if ($item['exact'] && $cafeteriaMatch) {
                        $coordinates = ['lat' => $lat, 'lon' => $lon, 'precision' => 'exact'];
                    } elseif (!$item['exact']) {
                        $coordinates = ['lat' => $lat, 'lon' => $lon, 'precision' => 'approximate'];
                    }
                }
            }

            $cache['items'][$cacheKey] = $coordinates
                ? ['lat' => $coordinates['lat'], 'lon' => $coordinates['lon'], 'precision' => $coordinates['precision'], 'expires_at' => time() + 2592000]
                : ['expires_at' => time() + 3600];
            $writeCache($cacheFile, $cache);
            if ($coordinates) return $coordinates;
        }
        return null;
    } catch (Throwable $error) {
        error_log('FoodShare Nominatim: ' . get_class($error) . ' while resolving the public UMPSA Pekan campus location.');
        return null;
    } finally {
        flock($cacheFile, LOCK_UN);
        fclose($cacheFile);
    }
}
?>

