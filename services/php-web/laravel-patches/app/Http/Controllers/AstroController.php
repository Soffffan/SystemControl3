<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AstroController extends Controller
{
    public function meteorShowersPage(Request $request)
    {
        $showAll = $request->has('show_all');
        $activeOnly = $request->get('active', 'true') === 'true';
        
        $result = $this->fetchMeteorShowers();
        
        $showers = $result['showers'] ?? [];
        $error = $result['error'] ?? null;
        
        if ($activeOnly && empty($error)) {
            $showers = array_filter($showers, function($shower) {
                return $this->isShowerActive($shower);
            });
            
            usort($showers, function($a, $b) {
                return strtotime($a['peak_date'] ?? '9999-12-31') 
                     <=> strtotime($b['peak_date'] ?? '9999-12-31');
            });
        }
        
        return view('astronomy.index', [
            'showers' => $showers,
            'error' => $error,
            'is_fallback' => $result['is_fallback'] ?? false,
            'show_all' => $showAll,
            'active_only' => $activeOnly,
            'last_update' => now()->format('d.m.Y H:i:s'),
            'showers_count' => count($showers),
            'active_count' => $this->countActiveShowers($showers)
        ]);
        $activeShowers = array_filter($showers, function($shower) {
            return $shower['active'] ?? false;
        });
        
        $monthlyShowers = [];
        foreach ($showers as $shower) {
            $month = $shower['peak_month'] ?? 'Неизвестно';
            if (!isset($monthlyShowers[$month])) {
                $monthlyShowers[$month] = 0;
            }
            $monthlyShowers[$month]++;
        }
        
        $highestZHR = 0;
        $highestZHRShower = '';
        foreach ($showers as $shower) {
            if (is_numeric($shower['zhr']) && $shower['zhr'] > $highestZHR) {
                $highestZHR = $shower['zhr'];
                $highestZHRShower = $shower['name'];
            }
        }
        
        return view('astronomy.meteors', [
            'active_showers' => array_values($activeShowers),
            'monthly_distribution' => $monthlyShowers,
            'highest_zhr' => $highestZHR,
            'highest_zhr_shower' => $highestZHRShower,
            'next_shower' => $this->getNextShower($showers),
        ]);
    }

    private function getNextShower($showers)
    {
        $nextShower = null;
        $nextDate = null;
        $now = time();
        
        foreach ($showers as $shower) {
            if (!empty($shower['peak_date'])) {
                $peakDate = strtotime($shower['peak_date']);
                if ($peakDate > $now) {
                    if ($nextDate === null || $peakDate < $nextDate) {
                        $nextDate = $peakDate;
                        $nextShower = $shower;
                    }
                }
            }
        }
        
        return $nextShower;
    }
    
    public function meteorShowersApi(Request $request)
    {
        $result = $this->fetchMeteorShowers();
        
        return response()->json([
            'success' => empty($result['error']),
            'data' => $result['showers'] ?? [],
            'meta' => [
                'timestamp' => now()->toIso8601String(),
                'total' => count($result['showers'] ?? []),
                'active' => $this->countActiveShowers($result['showers'] ?? []),
                'source' => $result['is_fallback'] ? 'fallback' : 'api'
            ],
            'error' => $result['error'] ?? null
        ]);
    }
    
    private function fetchMeteorShowers()
    {
        $url = 'https://www.meteorshowers.org/api/meteor_showers';
        
        $apiData = $this->fetchFromApi($url);
        
        if ($apiData && !isset($apiData['error'])) {
            return [
                'showers' => $this->processApiData($apiData),
                'is_fallback' => false
            ];
        }
        
        \Log::warning('Meteor API failed, using fallback data', [
            'error' => $apiData['error'] ?? 'Unknown error'
        ]);
        
        return [
            'showers' => $this->getFallbackMeteorData(),
            'error' => 'API временно недоступно, показаны демо-данные',
            'is_fallback' => true
        ];
    }
    
    private function fetchFromApi($url)
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_USERAGENT => 'MeteorShowersDashboard/1.0',
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYPEER => false
        ]);
        
        $response = curl_exec($ch);
        $error = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($response && $httpCode === 200) {
            $data = json_decode($response, true);
            
            if (is_array($data) && !empty($data)) {
                return $data;
            }
            
            return ['error' => 'Invalid API response format'];
        }
        
        return [
            'error' => $error ?: "HTTP код $httpCode",
            'http_code' => $httpCode
        ];
    }
    
    private function processApiData($apiData)
    {
        $processed = [];
        
        foreach ($apiData as $shower) {
            if (empty($shower['name']) || empty($shower['slug'])) {
                continue;
            }
            
            $processed[] = [
                'id' => $shower['slug'] ?? uniqid(),
                'name' => $shower['name'] ?? 'Unknown',
                'slug' => $shower['slug'] ?? '',
                'peak_date' => $shower['peak_date'] ?? null,
                'peak_month' => $shower['peak_month'] ?? null,
                'peak_day' => $shower['peak_day'] ?? null,
                'zhr' => $shower['zhr'] ?? 'неизвестно',
                'velocity' => $shower['velocity'] ?? null,
                'parent_body' => $shower['parent_body'] ?? 'Неизвестно',
                'ra' => $shower['ra'] ?? null,
                'dec' => $shower['dec'] ?? null,
                'constellation' => $shower['constellation'] ?? null,
                'activity_start' => $shower['activity_start'] ?? null,
                'activity_end' => $shower['activity_end'] ?? null,
                'description' => $shower['description'] ?? null,
                'active' => $this->isShowerActive($shower)
            ];
        }
        
        return $processed;
    }
    
    private function isShowerActive($shower)
    {
        $now = time();
        
        if (!empty($shower['activity_start']) && !empty($shower['activity_end'])) {
            $start = strtotime($shower['activity_start']);
            $end = strtotime($shower['activity_end']);
            
            if ($start && $end) {
                return $now >= $start && $now <= $end;
            }
        }
        
        if (!empty($shower['peak_date'])) {
            $peak = strtotime($shower['peak_date']);
            if ($peak) {
                return $now >= ($peak - 30 * 86400) && $now <= ($peak + 30 * 86400);
            }
        }
        
        return false;
    }
    
    private function countActiveShowers($showers)
    {
        return count(array_filter($showers, function($shower) {
            return $this->isShowerActive($shower);
        }));
    }
    
    private function getFallbackMeteorData()
    {
        $currentYear = date('Y');
        $currentMonth = date('n');
        $currentDay = date('j');
        
        $isActivePerseids = ($currentMonth == 8 && $currentDay >= 10 && $currentDay <= 15);
        $isActiveGeminids = ($currentMonth == 12 && $currentDay >= 12 && $currentDay <= 16);
        $isActiveQuadrantids = ($currentMonth == 1 && $currentDay >= 1 && $currentDay <= 5);
        $isActiveOrionids = ($currentMonth == 10 && $currentDay >= 20 && $currentDay <= 26);
        $isActiveLyrids = ($currentMonth == 4 && $currentDay >= 20 && $currentDay <= 25);
        $isActiveEtaAquariids = ($currentMonth == 5 && $currentDay >= 4 && $currentDay <= 8);
        
        return [
            [
                'id' => 'perseids',
                'name' => 'Персеиды',
                'slug' => 'perseids',
                'peak_date' => $currentYear . '-08-12',
                'peak_month' => 'Август',
                'peak_day' => '12',
                'zhr' => 100,
                'velocity' => 59,
                'parent_body' => 'Комета Свифта-Туттля (109P/Swift-Tuttle)',
                'ra' => '03h 04m',
                'dec' => '+58°',
                'constellation' => 'Персей',
                'activity_start' => $currentYear . '-07-17',
                'activity_end' => $currentYear . '-08-24',
                'description' => 'Один из самых красивых и популярных метеорных потоков. Метеоры очень яркие и быстрые, часто оставляют длинные светящиеся следы. Пик активности приходится на середину августа. Лучшее время для наблюдения — после полуночи, когда радиант поднимается высоко над горизонтом.',
                'active' => $isActivePerseids,
                'visibility' => 'Отличная',
                'moon_phase' => 'Новолуние (благоприятно)',
                'color' => 'Белый и желтый'
            ],
            [
                'id' => 'geminids',
                'name' => 'Геминиды',
                'slug' => 'geminids',
                'peak_date' => $currentYear . '-12-14',
                'peak_month' => 'Декабрь',
                'peak_day' => '14',
                'zhr' => 150,
                'velocity' => 35,
                'parent_body' => 'Астероид Фаэтон (3200 Phaethon)',
                'ra' => '07h 28m',
                'dec' => '+32°',
                'constellation' => 'Близнецы',
                'activity_start' => $currentYear . '-12-04',
                'activity_end' => $currentYear . '-12-17',
                'description' => 'Самый интенсивный метеорный поток года. Метеоры медленные и яркие, часто разноцветные (белые, желтые, зеленые, синие). В отличие от большинства потоков, Геминиды можно наблюдать уже с вечера. Максимум длится около 24 часов, что дает больше шансов для наблюдений даже при плохой погоде.',
                'active' => $isActiveGeminids,
                'visibility' => 'Очень хорошая',
                'moon_phase' => 'Растущая луна',
                'color' => 'Разноцветные'
            ],
            [
                'id' => 'quadrantids',
                'name' => 'Квадрантиды',
                'slug' => 'quadrantids',
                'peak_date' => $currentYear . '-01-03',
                'peak_month' => 'Январь',
                'peak_day' => '3',
                'zhr' => 120,
                'velocity' => 41,
                'parent_body' => 'Астероид 2003 EH₁ (бывшая комета)',
                'ra' => '15h 28m',
                'dec' => '+50°',
                'constellation' => 'Волопас',
                'activity_start' => $currentYear . '-12-28',
                'activity_end' => $currentYear . '-01-12',
                'description' => 'Очень короткий, но интенсивный поток. Пик длится всего 6-8 часов, поэтому время наблюдения критически важно. Метеоры средней яркости, часто голубоватого цвета. Радиант находится в созвездии Волопаса, которое лучше видно в северном полушарии.',
                'active' => $isActiveQuadrantids,
                'visibility' => 'Хорошая',
                'moon_phase' => 'Убывающая луна',
                'color' => 'Голубоватый'
            ],
            [
                'id' => 'leonids',
                'name' => 'Леониды',
                'slug' => 'leonids',
                'peak_date' => $currentYear . '-11-17',
                'peak_month' => 'Ноябрь',
                'peak_day' => '17',
                'zhr' => 15,
                'velocity' => 71,
                'parent_body' => 'Комета Темпеля-Туттля (55P/Tempel-Tuttle)',
                'ra' => '10h 08m',
                'dec' => '+22°',
                'constellation' => 'Лев',
                'activity_start' => $currentYear . '-11-06',
                'activity_end' => $currentYear . '-11-30',
                'description' => 'Известны своими метеорными бурями, которые случаются раз в 33 года (последняя была в 2001 году). Обычная активность невелика, но метеоры очень быстрые и яркие. Леониды часто оставляют длинные следы, которые могут сохраняться несколько секунд. В исторические времена этот поток вызывал настоящие "звездные дожди".',
                'active' => false,
                'visibility' => 'Средняя',
                'moon_phase' => 'Новолуние',
                'color' => 'Белый и зеленый'
            ],
            [
                'id' => 'orionids',
                'name' => 'Ориониды',
                'slug' => 'orionids',
                'peak_date' => $currentYear . '-10-21',
                'peak_month' => 'Октябрь',
                'peak_day' => '21',
                'zhr' => 20,
                'velocity' => 66,
                'parent_body' => 'Комета Галлея (1P/Halley)',
                'ra' => '06h 24m',
                'dec' => '+15°',
                'constellation' => 'Орион',
                'activity_start' => $currentYear . '-10-02',
                'activity_end' => $currentYear . '-11-07',
                'description' => 'Второй по значимости осенний поток. Метеоры очень быстрые и часто оставляют следы. Поскольку радиант находится в созвездии Ориона, поток виден из обоих полушарий. Максимум довольно широкий — хорошая активность сохраняется несколько ночей подряд.',
                'active' => $isActiveOrionids,
                'visibility' => 'Хорошая',
                'moon_phase' => 'Полнолуние',
                'color' => 'Желтый и зеленый'
            ],
            [
                'id' => 'eta-aquariids',
                'name' => 'Эта-Аквариды',
                'slug' => 'eta-aquariids',
                'peak_date' => $currentYear . '-05-06',
                'peak_month' => 'Май',
                'peak_day' => '6',
                'zhr' => 50,
                'velocity' => 66,
                'parent_body' => 'Комета Галлея (1P/Halley)',
                'ra' => '22h 32m',
                'dec' => '-01°',
                'constellation' => 'Водолей',
                'activity_start' => $currentYear . '-04-19',
                'activity_end' => $currentYear . '-05-28',
                'description' => 'Весенний поток от кометы Галлея. Лучше всего виден в южном полушарии, где можно наблюдать до 50 метеоров в час. В северном полушарии активность ниже, но метеоры очень яркие и быстрые. Радиант поднимается перед рассветом, поэтому лучшие наблюдения — за 1-2 часа до восхода Солнца.',
                'active' => $isActiveEtaAquariids,
                'visibility' => 'Лучше в южном полушарии',
                'moon_phase' => 'Новолуние',
                'color' => 'Желтый'
            ],
            [
                'id' => 'lyrids',
                'name' => 'Лириды',
                'slug' => 'lyrids',
                'peak_date' => $currentYear . '-04-22',
                'peak_month' => 'Апрель',
                'peak_day' => '22',
                'zhr' => 18,
                'velocity' => 49,
                'parent_body' => 'Комета Тэтчера (C/1861 G1)',
                'ra' => '18h 04m',
                'dec' => '+34°',
                'constellation' => 'Лира',
                'activity_start' => $currentYear . '-04-16',
                'activity_end' => $currentYear . '-04-25',
                'description' => 'Один из самых старых известных метеорных потоков (наблюдался еще в 687 году до н.э.). Обычная активность невысокая, но иногда случаются вспышки до 100 метеоров в час. Метеоры средней скорости, часто яркие. Радиант находится в созвездии Лиры, которое легко найти по яркой звезде Вега.',
                'active' => $isActiveLyrids,
                'visibility' => 'Хорошая',
                'moon_phase' => 'Растущая луна',
                'color' => 'Белый'
            ],
            [
                'id' => 'draconids',
                'name' => 'Дракониды',
                'slug' => 'draconids',
                'peak_date' => $currentYear . '-10-08',
                'peak_month' => 'Октябрь',
                'peak_day' => '8',
                'zhr' => 10,
                'velocity' => 21,
                'parent_body' => 'Комета Джакобини-Циннера (21P/Giacobini-Zinner)',
                'ra' => '17h 28m',
                'dec' => '+54°',
                'constellation' => 'Дракон',
                'activity_start' => $currentYear . '-10-06',
                'activity_end' => $currentYear . '-10-10',
                'description' => 'Необычный поток с очень медленными метеорами. Активность обычно низкая, но в годы близкого прохождения кометы-прародительницы может достигать нескольких тысяч метеоров в час (последняя вспышка была в 2018). Уникальность Драконид в том, что их лучше наблюдать вечером, а не ночью.',
                'active' => false,
                'visibility' => 'Средняя',
                'moon_phase' => 'Новолуние',
                'color' => 'Желтый и красный'
            ],
            [
                'id' => 'ursids',
                'name' => 'Урсиды',
                'slug' => 'ursids',
                'peak_date' => $currentYear . '-12-22',
                'peak_month' => 'Декабрь',
                'peak_day' => '22',
                'zhr' => 10,
                'velocity' => 33,
                'parent_body' => 'Комета Туттля (8P/Tuttle)',
                'ra' => '14h 28m',
                'dec' => '+78°',
                'constellation' => 'Малая Медведица',
                'activity_start' => $currentYear . '-12-17',
                'activity_end' => $currentYear . '-12-26',
                'description' => 'Малоизвестный, но регулярный поток. Активность невысокая, но метеоры часто яркие. Радиант находится рядом с Полярной звездой, поэтому поток виден всю ночь в северном полушарии. Максимум совпадает с зимним солнцестоянием.',
                'active' => false,
                'visibility' => 'Только северное полушарие',
                'moon_phase' => 'Новолуние',
                'color' => 'Белый'
            ],
            [
                'id' => 'capricornids',
                'name' => 'Каприкорниды',
                'slug' => 'capricornids',
                'peak_date' => $currentYear . '-07-30',
                'peak_month' => 'Июль',
                'peak_day' => '30',
                'zhr' => 5,
                'velocity' => 23,
                'parent_body' => 'Комета 169P/NEAT',
                'ra' => '20h 44m',
                'dec' => '-18°',
                'constellation' => 'Козерог',
                'activity_start' => $currentYear . '-07-10',
                'activity_end' => $currentYear . '-08-15',
                'description' => 'Известны яркими болидами (очень яркими метеорами). Активность низкая, но метеоры медленные и часто взрываются в конце пути. Цвет обычно желтый или оранжевый. Лучше всего видны в южном полушарии.',
                'active' => false,
                'visibility' => 'Лучше в южном полушарии',
                'moon_phase' => 'Первая четверть',
                'color' => 'Желтый, оранжевый'
            ],
            [
                'id' => 'pisces-austrinids',
                'name' => 'Южные Рыбы',
                'slug' => 'pisces-austrinids',
                'peak_date' => $currentYear . '-07-28',
                'peak_month' => 'Июль',
                'peak_day' => '28',
                'zhr' => 5,
                'velocity' => 35,
                'parent_body' => 'Неизвестно',
                'ra' => '22h 44m',
                'dec' => '-30°',
                'constellation' => 'Южная Рыба',
                'activity_start' => $currentYear . '-07-15',
                'activity_end' => $currentYear . '-08-10',
                'description' => 'Небольшой поток с невысокой активностью. Метеоры средней скорости, иногда яркие. Радиант находится в созвездии Южной Рыбы, поэтому лучше виден в южном полушарии.',
                'active' => false,
                'visibility' => 'Южное полушарие',
                'moon_phase' => 'Полнолуние',
                'color' => 'Белый'
            ],
            [
                'id' => 'delta-aquariids',
                'name' => 'Дельта-Аквариды',
                'slug' => 'delta-aquariids',
                'peak_date' => $currentYear . '-07-30',
                'peak_month' => 'Июль',
                'peak_day' => '30',
                'zhr' => 20,
                'velocity' => 41,
                'parent_body' => 'Комета 96P/Макхольца',
                'ra' => '22h 36m',
                'dec' => '-17°',
                'constellation' => 'Водолей',
                'activity_start' => $currentYear . '-07-12',
                'activity_end' => $currentYear . '-08-23',
                'description' => 'Летний поток с широким максимумом. Активность умеренная, метеоры средней яркости. Часто наблюдается вместе с Персеидами в августе. Лучше виден в южном полушарии.',
                'active' => false,
                'visibility' => 'Хорошая в южном полушарии',
                'moon_phase' => 'Убывающая луна',
                'color' => 'Белый'
            ]
        ];
    }
    
    private function isDateActive($peakDate)
    {
        $peak = strtotime($peakDate);
        $now = time();
        
        if (!$peak) return false;
        
        return $now >= ($peak - 30 * 86400) && $now <= ($peak + 30 * 86400);
    }
}