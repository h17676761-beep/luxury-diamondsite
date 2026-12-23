<?php
// phpcs:disable WordPress.DB.DirectDatabaseQuery -- mytrip_local_boats (see Core\LocalSchema) is
// this plugin's own custom table; fetchLocalBoatRow() below reads its raw columns via
// $wpdb->get_row() with $wpdb->prepare() (%i identifier + %d), the WordPress-sanctioned way to
// query a bespoke schema with no wpdb wrapper of its own.
// phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching -- single per-boat row read on a small,
// frequently-changing per-agency table; object-cache wrapping would add invalidation complexity
// with no measurable benefit at this scale.

declare(strict_types=1);

namespace MyTrip\CruisesStudio\Core;

use MyTrip\CruisesStudio\DataSource\LocalDataSource;
use MyTrip\CruisesStudio\DataSource\SourceId;

defined( 'ABSPATH' ) || exit; // Prevent direct file access.

/**
 * Boat Data Manager
 * Handles storing and retrieving boat information in sessions/cookies
 */
class BoatDataManager
{
    private const COOKIE_PREFIX = 'mytrip_boat_';
    private const COOKIE_EXPIRY = 86400; // 24 hours

    /**
     * Store boat data in session and cookies
     */
    public static function storeBoatData(string $boatId, array $data): void
    {

        // Store full data in session only (cookies are too small for boat data)
        ApiCache::set(ApiCache::key('boat_data', $boatId), $data, ApiCache::TTL_AVAILABILITY);

        // Release session lock promptly to avoid blocking concurrent requests
    }

    /**
     * Store multiple boats data
     */
    public static function storeMultipleBoatsData(array $boatsData): void
    {
        foreach ($boatsData as $boat) {
            if (!empty($boat['id'])) {
                self::storeBoatData((string)$boat['id'], $boat);
            }
        }
    }

    /**
     * Retrieve boat data from session or cookies, with API fallback
     */
    public static function getBoatData(string $boatId): ?array
    {
        // Local-mode boats (id prefixed `local:`) are assembled entirely from
        // local tables — zero outbound HTTP. This branch runs before any GDS
        // (int) cast/API call so a local id can never reach fetchBoatDataFromApi().
        if (SourceId::sourceOf($boatId) === 'local') {
            $cached = ApiCache::get(ApiCache::key('boat_data', $boatId));
            if ($cached !== null) {
                return $cached;
            }

            $localData = self::buildLocalBoatData($boatId);
            if ($localData !== null) {
                self::storeBoatData($boatId, $localData);
            }

            return $localData;
        }

        // Try session first
        $cached = ApiCache::get(ApiCache::key('boat_data', $boatId));
        if ($cached !== null) {
            $data = $cached;
            return $data;
        }

        // If no data found in session, try API fallback
        $apiData = self::fetchBoatDataFromApi($boatId);
        if ($apiData) {
            self::storeBoatData($boatId, $apiData);
            return $apiData;
        }

        return null;
    }

    /**
     * Get all stored boats data
     */
    public static function getAllBoatsData(): array
    {
        $data = ApiCache::get(ApiCache::key('boat_data_all'), []);
        return $data;
    }

    /**
     * Fetch boat data from API using VoyagePort client
     */
    private static function fetchBoatDataFromApi(string $boatId): ?array
    {
        try {
            $client = new \MyTrip\CruisesStudio\Api\VoyagePortClient();

            // Strip any source prefix (e.g. "gds:159" -> "159") before casting to
            // int, so a namespaced GDS id doesn't collapse to 0. Bare ids (no
            // ":" separator) round-trip through SourceId::rawOf() unchanged.
            $rawId = SourceId::rawOf($boatId);

            $response = $client->post('product/get-boat', [
                'boat_id' => (int) $rawId
            ]);

            if (!empty($response['boat'])) {
                return $response['boat'];
            }
        } catch (\Exception $e) {
            mytrip_log('BoatDataManager: API error for boat ' . $boatId . ': ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Assemble a boat data array for a local-mode boat (id prefixed `local:`),
     * shaped so every existing accessor/extract*() method above and the
     * Frontend/Boat*Shortcode consumers that read specific keys off it behave
     * the same as they do for a GDS `boat` array — using the same key names
     * (name/description/capacity/photo/deck_plans/policies/facilities/
     * features/included/not_included/cabins), with empty/sensible defaults
     * for keys the local schema (Core\LocalSchema) has no data for yet. Makes
     * zero outbound HTTP: everything comes from local tables via
     * DataSource\LocalDataSource + a direct wpdb row read.
     *
     * @return array<string,mixed>|null null when the local boat id doesn't exist.
     */
    private static function buildLocalBoatData(string $boatId): ?array
    {
        $rawId = SourceId::rawOf($boatId);
        $id    = (int) $rawId;

        $row = self::fetchLocalBoatRow($id);
        if ($row === null) {
            return null;
        }

        $localSource = new LocalDataSource();

        $banner  = $localSource->getBoatBannerPhotos($rawId);
        $gallery = $localSource->getBoatGallery($rawId);

        // Reshape into the {type, photo_url, photo_name, photo_caption} rows
        // extractBoatPhotos()/extractBoatDeckplans() read off $boatData['photo'],
        // using the same B (banner) / G (gallery) type codes the GDS payload uses.
        $photo = [];
        foreach ($banner as $p) {
            $photo[] = [
                'type'          => 'B',
                'photo_url'     => (string) ($p['url'] ?? ''),
                'photo_name'    => '',
                'photo_caption' => (string) ($p['caption'] ?? ''),
            ];
        }
        foreach ($gallery as $p) {
            $photo[] = [
                'type'          => 'G',
                'photo_url'     => (string) ($p['url'] ?? ''),
                'photo_name'    => '',
                'photo_caption' => (string) ($p['caption'] ?? ''),
            ];
        }

        return [
            'id'               => $id,
            'name'             => (string) ($row['name'] ?? ''),
            'boat_name'        => (string) ($row['name'] ?? ''),
            'description'      => (string) ($row['description'] ?? ''),
            'boat_description' => (string) ($row['description'] ?? ''),
            // No local equivalent yet (Core\LocalSchema has no category/rating
            // columns) — templates already degrade gracefully on empty.
            'category'         => '',
            'rating'           => '',
            'capacity'         => $row['capacity'] !== null ? (string) $row['capacity'] : '',
            'max_capacity'     => $row['capacity'] !== null ? (string) $row['capacity'] : '',
            'length'           => (string) ($row['lentgh'] ?? ''),
            'year_built'       => $row['construction_year'] !== null ? (string) $row['construction_year'] : '',
            'photo'            => $photo,
            'photos'           => [],
            'image'            => '',
            // No local deckplan photo type/table yet (LocalDataSource only has
            // banner 'B' and gallery/listing 'L' types).
            'deck_plans'       => [],
            // No structured multi-title policies table locally yet.
            'policies'         => [],
            // Schema gap in LocalDataSource today; already returns [] there.
            'facilities'       => $localSource->getBoatFacilities($rawId),
            'features'         => $localSource->getBoatFeatures($rawId),
            'included'         => (string) ($row['included'] ?? ''),
            'not_included'     => (string) ($row['not_included'] ?? ''),
            'cabins'           => $localSource->getBoatCabins($rawId),
            'price_from'       => $localSource->getBoatMinPrice($rawId),
        ];
    }

    /**
     * Direct local-tables row read for a boat id (Core\LocalSchema's
     * mytrip_local_boats table). Kept here rather than added to
     * LocalDataSource's public API since only the row's raw columns are
     * needed, and %d/%i-prepared per DB security requirements.
     *
     * @return array<string,mixed>|null
     */
    private static function fetchLocalBoatRow(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        global $wpdb;
        $table = LocalSchema::tableBoats();
        $row   = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE id = %d', $table, $id), ARRAY_A);

        return is_array($row) ? $row : null;
    }

    /**
     * Get boat data with Meta Box fallback for boat ID
     */
    public static function getBoatDataWithMetaBoxFallback(?string $boatId = null, ?int $postId = null): ?array
    {
        // If no boat ID provided, try to get it from Meta Box
        if (empty($boatId) && $postId) {
            // Try both field name variations used in the system
            $boatId = get_post_meta($postId, '_mytrip_boat_id', true);
            if (empty($boatId)) {
                $boatId = get_post_meta($postId, 'boat_id', true);
            }
            if (empty($boatId)) {
                return null;
            }
        }
        
        if (empty($boatId)) {
            return null;
        }
        
        // Get existing data first
        $existingData = self::getBoatData((string) $boatId);

        // If no existing data, try to fetch from API — but never for local ids.
        // getBoatData() above already exhausted the local-tables path; a local
        // id's raw suffix must never be reinterpreted as a GDS numeric id.
        if (!$existingData) {
            if (SourceId::sourceOf((string) $boatId) === 'local') {
                return null;
            }

            $apiData = self::fetchBoatDataFromApi((string) $boatId);
            if ($apiData) {
                self::storeBoatData((string) $boatId, $apiData);
                return $apiData;
            }
        }

        return $existingData;
    }

    /**
     * Clear boat data for specific boat
     */
    public static function clearBoatData(string $boatId): void
    {

        ApiCache::forget(ApiCache::key('boat_data', $boatId));
    }

    /**
     * Clear all boat data
     */
    public static function clearAllBoatData(): void
    {

        // Clear from session
        ApiCache::forget(ApiCache::key('boat_data_all'));
    }

    /**
     * Get boat data by URL parameters (for boat detail pages)
     */
    public static function getBoatDataFromUrl(): ?array
    {
        $boatId = mytrip_query_param('boat_id', null)
            ?? mytrip_request_param('boat_id', null);
        
        if (!$boatId) {
            // Try to get from post meta if we're on a post
            global $post;
            if ($post) {
                $boatId = get_post_meta($post->ID, '_mytrip_boat_id', true);
            }
        }
        
        if ($boatId) {
            return self::getBoatData((string)$boatId);
        }
        
        return null;
    }

    /**
     * Extract specific data from stored boat data
     */
    public static function extractBoatPhotos(string $boatId, string $type = 'banner'): array
    {
        $boatData = self::getBoatData($boatId);
        
        if (!$boatData) {
            return [];
        }
        
        $photos = [];
        
        // Handle different photo structures from API
        if (!empty($boatData['photo']) && is_array($boatData['photo'])) {
            foreach ($boatData['photo'] as $photo) {
                if ($type === 'banner' && isset($photo['type']) && $photo['type'] === 'B') {
                    $photos[] = [
                        'url' => $photo['photo_url'] ?? '',
                        'name' => $photo['photo_name'] ?? '',
                        'caption' => $photo['photo_caption'] ?? '',
                        'alt_text' => $photo['photo_caption'] ?? 'Boat Photo'
                    ];
                } elseif ($type === 'gallery' && isset($photo['type']) && $photo['type'] === 'G') {
                    $photos[] = [
                        'url' => $photo['photo_url'] ?? '',
                        'name' => $photo['photo_name'] ?? '',
                        'caption' => $photo['photo_caption'] ?? '',
                        'alt_text' => $photo['photo_caption'] ?? 'Boat Gallery Photo',
                        'type' => $photo['type'] ?? ''
                    ];
                } elseif ($type === 'deckplan' && isset($photo['type']) && $photo['type'] === 'D') {
                    $photos[] = [
                        'url' => $photo['photo_url'] ?? '',
                        'name' => $photo['photo_name'] ?? '',
                        'caption' => $photo['photo_caption'] ?? '',
                        'alt_text' => $photo['photo_caption'] ?? 'Boat Deckplan',
                        'type' => $photo['type'] ?? ''
                    ];
                } elseif ($type === 'all') {
                    $photos[] = [
                        'url' => $photo['photo_url'] ?? '',
                        'name' => $photo['photo_name'] ?? '',
                        'caption' => $photo['photo_caption'] ?? '',
                        'alt_text' => $photo['photo_caption'] ?? 'Boat Photo',
                        'type' => $photo['type'] ?? ''
                    ];
                }
            }
        }
        
        // Fallback to legacy photo fields
        if (empty($photos) && !empty($boatData['photos']) && is_array($boatData['photos'])) {
            foreach ($boatData['photos'] as $photo) {
                $photos[] = [
                    'url' => $photo['photo_url'] ?? '',
                    'name' => $photo['photo_name'] ?? '',
                    'caption' => $photo['photo_caption'] ?? '',
                    'alt_text' => $photo['photo_caption'] ?? 'Boat Photo'
                ];
            }
        }
        
        // Single image fallback
        if (empty($photos) && !empty($boatData['image'])) {
            $photos[] = [
                'url' => dirname($boatData['image']),
                'name' => basename($boatData['image']),
                'caption' => $boatData['name'] ?? 'Boat Photo',
                'alt_text' => $boatData['name'] ?? 'Boat Photo'
            ];
        }
        
        return $photos;
    }

    /**
     * Extract boat description from stored data
     */
    public static function extractBoatDescription(string $boatId): string
    {
        $boatData = self::getBoatData($boatId);
        
        if (!$boatData) {
            return '';
        }
        
        return $boatData['description'] ?? $boatData['boat_description'] ?? '';
    }

    /**
     * Extract boat name from stored data
     */
    public static function extractBoatName(string $boatId): string
    {
        $boatData = self::getBoatData($boatId);
        
        if (!$boatData) {
            return '';
        }
        
        return $boatData['name'] ?? $boatData['boat_name'] ?? '';
    }

    /**
     * Extract boat deckplans from stored data
     */
    public static function extractBoatDeckplans(string $boatId): array
    {
        $boatData = self::getBoatData($boatId);
        
        if (!$boatData) {
            return [];
        }
        
        $deckplans = [];
        
        // Check for deck_plans array from API
        if (!empty($boatData['deck_plans']) && is_array($boatData['deck_plans'])) {
            foreach ($boatData['deck_plans'] as $deckplan) {
                $imageUrl = '';
                if (!empty($deckplan['image_url']) && !empty($deckplan['image'])) {
                    $imagePath = rtrim($deckplan['image_url'], '/') . '/' . $deckplan['image'];
                    $imageUrl = mytrip_photo_src($imagePath);
                }
                
                $deckplans[] = [
                    'url' => $imageUrl,
                    'name' => $deckplan['name'] ?? '',
                    'caption' => $deckplan['description'] ?? $deckplan['name'] ?? '',
                    'alt_text' => $deckplan['name'] ?? 'Boat Deckplan',
                    'description' => $deckplan['description'] ?? ''
                ];
            }
        }
        
        return $deckplans;
    }

    /**
     * Extract boat policies from stored data
     */
    public static function extractBoatPolicies(string $boatId): array
    {
        $boatData = self::getBoatData($boatId);
        
        if (!$boatData) {
            return [];
        }
        
        $policies = [];
        
        // Check for policies array from API
        if (!empty($boatData['policies']) && is_array($boatData['policies'])) {
            foreach ($boatData['policies'] as $policy) {
                if (!empty($policy['title'])) {
                    $policies[] = [
                        'title' => $policy['title'] ?? '',
                        'policy' => $policy['policy'] ?? '',
                        'content' => $policy['policy'] ?? '',
                        'description' => $policy['policy'] ?? ''
                    ];
                }
            }
        }
        
        return $policies;
    }

    /**
     * Extract boat facilities from stored data
     */
    public static function extractBoatFacilities(string $boatId): array
    {
        $boatData = self::getBoatData($boatId);
        
        if (!$boatData) {
            return [];
        }
        
        $facilities = [];
        
        // Check for facilities array from API
        if (!empty($boatData['facilities']) && is_array($boatData['facilities'])) {
            foreach ($boatData['facilities'] as $facility) {
                if (!empty($facility['name'])) {
                    $facilities[] = [
                        'name' => $facility['name'],
                        'description' => $facility['description'] ?? '',
                        'extra_cost' => !empty($facility['extra_cost']) ? $facility['extra_cost'] : false,
                        'price' => $facility['price'] ?? null,
                        'category' => $facility['category'] ?? 'general'
                    ];
                }
            }
        }
        
        return $facilities;
    }

    /**
     * Extract boat features from stored data
     */
    public static function extractBoatFeatures(string $boatId): array
    {
        $boatData = self::getBoatData($boatId);
        
        if (!$boatData) {
            return [];
        }
        
        $features = [];
        
        // Check for features array from API
        if (!empty($boatData['features']) && is_array($boatData['features'])) {
            foreach ($boatData['features'] as $feature) {
                if (!empty($feature['name']) && !empty($feature['value'])) {
                    $features[] = [
                        'name' => $feature['name'],
                        'value' => $feature['value'],
                        'description' => $feature['description'] ?? '',
                        'category' => $feature['category'] ?? 'general'
                    ];
                }
            }
        }
        
        return $features;
    }

    /**
     * Extract boat included items from stored data
     */
    public static function extractBoatIncluded(string $boatId): array
    {
        $boatData = self::getBoatData($boatId);
        
        if (!$boatData) {
            return [];
        }
        
        $included = [];
        
        // Check for included data - can be string or array
        if (!empty($boatData['included'])) {
            if (is_string($boatData['included'])) {
                // Split by line breaks and clean up each item
                $items = preg_split('/\r\n|\r|\n/', $boatData['included']);
                foreach ($items as $item) {
                    $item = trim($item);
                    // Remove leading dash and whitespace
                    $item = ltrim($item, '- ');
                    if (!empty($item)) {
                        $included[] = $item;
                    }
                }
            } elseif (is_array($boatData['included'])) {
                foreach ($boatData['included'] as $item) {
                    if (!empty($item)) {
                        $included[] = is_string($item) ? $item : $item['name'] ?? $item['description'] ?? '';
                    }
                }
            }
        }
        
        return array_filter($included);
    }

    /**
     * Extract boat not included items from stored data
     */
    public static function extractBoatNotIncluded(string $boatId): array
    {
        $boatData = self::getBoatData($boatId);
        
        if (!$boatData) {
            return [];
        }
        
        $notIncluded = [];
        
        // Check for not_included data - can be string or array
        if (!empty($boatData['not_included'])) {
            if (is_string($boatData['not_included'])) {
                // Split by line breaks and clean up each item
                $items = preg_split('/\r\n|\r|\n/', $boatData['not_included']);
                foreach ($items as $item) {
                    $item = trim($item);
                    // Remove leading dash and whitespace
                    $item = ltrim($item, '- ');
                    if (!empty($item)) {
                        $notIncluded[] = $item;
                    }
                }
            } elseif (is_array($boatData['not_included'])) {
                foreach ($boatData['not_included'] as $item) {
                    if (!empty($item)) {
                        $notIncluded[] = is_string($item) ? $item : $item['name'] ?? $item['description'] ?? '';
                    }
                }
            }
        }
        
        return array_filter($notIncluded);
    }

    /**
     * Extract boat cabins from stored data
     */
    public static function extractBoatCabins(string $boatId): array
    {
        $boatData = self::getBoatData($boatId);
        
        if (!$boatData) {
            return [];
        }
        
        // Get tour_id from URL query string
        $tourId = mytrip_query_param('tour_id', null);
        
        // Check various possible cabin data structures from search results
        $cabins = [];
        
        // If we have a tour_id, extract cabins from that specific tour
        if ($tourId && !empty($boatData['available_tours']) && is_array($boatData['available_tours'])) {
            $cabins = self::extractCabinsFromSpecificTour($boatData['available_tours'], $tourId);
        }
        // Fallback: try tours array with tour_id
        elseif ($tourId && !empty($boatData['tours']) && is_array($boatData['tours'])) {
            $cabins = self::extractCabinsFromSpecificTour($boatData['tours'], $tourId);
        }
        // Direct cabins array (fallback)
        elseif (!empty($boatData['cabins']) && is_array($boatData['cabins'])) {
            $cabins = $boatData['cabins'];
        }
        // Alternative cabin_types (fallback)
        elseif (!empty($boatData['cabin_types']) && is_array($boatData['cabin_types'])) {
            $cabins = $boatData['cabin_types'];
        }
        // Extract from all tours if no tour_id specified (legacy behavior)
        elseif (!empty($boatData['tours']) && is_array($boatData['tours'])) {
            $cabins = self::extractCabinsFromTours($boatData['tours']);
        }
        elseif (!empty($boatData['available_tours']) && is_array($boatData['available_tours'])) {
            $cabins = self::extractCabinsFromTours($boatData['available_tours']);
        }
        
        return $cabins;
    }
    
    /**
     * Extract cabin information from a specific tour by ID
     */
    private static function extractCabinsFromSpecificTour(array $tours, string $tourId): array
    {
        foreach ($tours as $tour) {
            // Check multiple possible tour ID fields and formats
            $currentTourId = null;
            
            // Try different possible ID fields
            if (isset($tour['id'])) {
                $currentTourId = (string)$tour['id'];
            } elseif (isset($tour['tour_id'])) {
                $currentTourId = (string)$tour['tour_id'];
            } elseif (isset($tour['tourId'])) {
                $currentTourId = (string)$tour['tourId'];
            }
            
            // Compare tour IDs (handle both string and numeric comparisons)
            if ($currentTourId !== null && 
                ($currentTourId === $tourId || 
                 $currentTourId === (string)$tourId || 
                 (is_numeric($currentTourId) && is_numeric($tourId) && (int)$currentTourId === (int)$tourId))) {
                
                // Check for cabins in different possible structures
                $cabins = null;
                if (!empty($tour['available_cabins']) && is_array($tour['available_cabins'])) {
                    $cabins = $tour['available_cabins'];
                } elseif (!empty($tour['cabins']) && is_array($tour['cabins'])) {
                    $cabins = $tour['cabins'];
                } elseif (!empty($tour['cabin_types']) && is_array($tour['cabin_types'])) {
                    $cabins = $tour['cabin_types'];
                }
                
                if ($cabins) {
                    $cabinTypes = [];
                    foreach ($cabins as $cabinKey => $cabin) {
                        // Handle different cabin name fields
                        $cabinName = $cabin['cabin_type'] ?? 
                                   $cabin['name'] ?? 
                                   $cabin['type'] ?? 
                                   $cabin['cabin_name'] ?? 
                                   'Unknown Cabin';
                        
                        // Extract cabin ID - use the array key if it's numeric, otherwise use the cabin's id field
                        $cabinId = '';
                        if (!empty($cabin['id'])) {
                            $cabinId = $cabin['id'];
                        } elseif (is_numeric($cabinKey)) {
                            $cabinId = $cabinKey;
                        }
                        
                        $cabinTypes[] = [
                            'id' => $cabinId,
                            'name' => $cabinName,
                            'description' => $cabin['description'] ?? 
                                           $cabin['cabin_description'] ?? 
                                           'Comfortable cabin with modern amenities.',
                            'capacity' => $cabin['capacity'] ?? 
                                        $cabin['max_occupancy'] ?? 
                                        $cabin['pax'] ?? 2,
                            'adult_price' => $cabin['adult_price'] ?? 
                                           $cabin['price'] ?? 
                                           $cabin['rate'] ?? 0,
                            'child_price' => $cabin['child_price'] ?? 
                                           $cabin['children_price'] ?? 0,
                            'available' => $cabin['available'] ?? 
                                         $cabin['availability'] ?? 
                                         $cabin['qty'] ?? 0,
                            'photos' => $cabin['photos'] ?? self::generateCabinPhotos($cabinName),
                            'tour_id' => $tourId,
                            'departure_date' => $tour['departure_date'] ?? null,
                            'return_date' => $tour['return_date'] ?? $tour['arrival_date'] ?? null
                        ];
                    }
                    return $cabinTypes;
                }
            }
        }
        
        // If specific tour not found, return empty array
        return [];
    }

    /**
     * Extract cabin information from tours data (search results format)
     */
    private static function extractCabinsFromTours(array $tours): array
    {
        $cabinTypes = [];
        $seenCabins = [];
        
        foreach ($tours as $tour) {
            if (!empty($tour['available_cabins']) && is_array($tour['available_cabins'])) {
                foreach ($tour['available_cabins'] as $cabin) {
                    $cabinName = $cabin['cabin_type'] ?? $cabin['name'] ?? 'Unknown Cabin';
                    
                    // Avoid duplicates
                    if (!isset($seenCabins[$cabinName])) {
                        $seenCabins[$cabinName] = true;
                        
                        $cabinTypes[] = [
                            'name' => $cabinName,
                            'description' => $cabin['description'] ?? 'Comfortable cabin with modern amenities.',
                            'capacity' => $cabin['capacity'] ?? 2,
                            'adult_price' => $cabin['adult_price'] ?? 0,
                            'child_price' => $cabin['child_price'] ?? 0,
                            'available' => $cabin['available'] ?? 0,
                            'photos' => $cabin['photos'] ?? self::generateCabinPhotos($cabinName)
                        ];
                    }
                }
            }
        }
        
        return $cabinTypes;
    }
    
    /**
     * Generate placeholder cabin photos if none available
     */
    private static function generateCabinPhotos(string $cabinName): array
    {
        return [
            [
                'photo_url' => '/images/cabins/default',
                'photo_name' => 'cabin-default.jpg',
                'photo_caption' => $cabinName . ' interior'
            ]
        ];
    }

    /**
     * Extract boat basic info
     */
    public static function extractBoatInfo(string $boatId): array
    {
        $boatData = self::getBoatData($boatId);
        
        if (!$boatData) {
            return [];
        }
        
        return [
            'id' => $boatData['id'] ?? $boatId,
            'name' => $boatData['name'] ?? $boatData['boat_name'] ?? '',
            'description' => $boatData['description'] ?? $boatData['boat_description'] ?? '',
            'category' => $boatData['category'] ?? '',
            'rating' => $boatData['rating'] ?? '',
            'capacity' => $boatData['capacity'] ?? $boatData['max_capacity'] ?? '',
            'length' => $boatData['length'] ?? '',
            'year_built' => $boatData['year_built'] ?? '',
        ];
    }

    /**
     * Check if boat data exists
     */
    public static function hasBoatData(string $boatId): bool
    {
        return self::getBoatData($boatId) !== null;
    }

    /**
     * Get data expiry timestamp
     */
    public static function getDataExpiry(): int
    {
        return time() + self::COOKIE_EXPIRY;
    }
}
