<?php
/**
 * Katalog služeb a pravidla dostupnosti – JEDINÉ místo, kde se mění ceník a otevírací doba.
 * Frontend si to stahuje přes GET /api/config.php, takže sluzby.html a rezervace zůstávají v souladu.
 * Ceny jsou konečné (neplátce DPH), délky v minutách pro 1 osobu.
 */
declare(strict_types=1);

function servicesCatalog(): array {
    return [
        // id => [název, cena Kč, délka min, skupina, volitelně: from (cena „od“), maxPersons, priceByPersons (pevná cena podle počtu osob)]
        'denni'           => ['name' => 'Denní líčení',               'price' => 500,  'duration' => 30,  'group' => 'Líčení'],
        'plesove'         => ['name' => 'Plesové líčení',             'price' => 1000, 'duration' => 50,  'group' => 'Líčení'],
        'foceni'          => ['name' => 'Líčení na focení',           'price' => 800,  'duration' => 45,  'group' => 'Líčení'],
        'uces-jednoduchy' => ['name' => 'Účes – jednoduchá úprava',   'price' => 500,  'duration' => 60,  'group' => 'Účesy'],
        'uces-slozity'    => ['name' => 'Účes – složitější',          'price' => 800,  'duration' => 60,  'group' => 'Účesy'],
        'balicek-ples'    => ['name' => 'Plesový balíček (líčení + účes)', 'price' => 1500, 'duration' => 90, 'group' => 'Balíčky'],
        'balicek-foto'    => ['name' => 'Foto balíček (líčení + účes)',    'price' => 1200, 'duration' => 75, 'group' => 'Balíčky'],
        // Kosmetika a obočí (ceník od Petry, 11/2026). Kosmetika vždy pro 1 osobu – 2 h se do okna 16–19 víckrát nevejdou.
        'kos-uvitacka'    => ['name' => 'Kosmetika – první návštěva „Uvítačka“', 'price' => 1500, 'duration' => 120, 'group' => 'Kosmetika', 'maxPersons' => 1],
        'kos-hydra'       => ['name' => 'Kosmetika – Hydra Boost',    'price' => 1200, 'duration' => 90,  'group' => 'Kosmetika', 'maxPersons' => 1],
        'kos-trouble'     => ['name' => 'Kosmetika – Trouble Maker',  'price' => 1300, 'duration' => 90,  'group' => 'Kosmetika', 'maxPersons' => 1],
        'kos-fresh'       => ['name' => 'Kosmetika – Fresh Look',     'price' => 1000, 'duration' => 90,  'group' => 'Kosmetika', 'maxPersons' => 1],
        'kos-all'         => ['name' => 'Kosmetika – All in One',     'price' => 1500, 'duration' => 120, 'group' => 'Kosmetika', 'maxPersons' => 1],
        'oboci-laminace'  => ['name' => 'Obočí – úprava, barvení a laminace', 'price' => 900, 'duration' => 90, 'group' => 'Obočí', 'maxPersons' => 2],
        'oboci-barveni'   => ['name' => 'Obočí – úprava a barvení',   'price' => 400,  'duration' => 30,  'group' => 'Obočí', 'maxPersons' => 2],
        'zkouska-liceni'  => ['name' => 'Zkouška svatebního líčení',  'price' => 1000, 'duration' => 75,  'group' => 'Svatební zkoušky'],
        'zkouska-uces'    => ['name' => 'Zkouška svatebního účesu',   'price' => 900,  'duration' => 60,  'group' => 'Svatební zkoušky'],
        // Kurz: 1 osoba 3 000 Kč, 2 osoby dohromady 4 500 Kč (ne 2× 3 000)
        'kurz'            => ['name' => 'Kurz sebelíčení',            'price' => 3000, 'duration' => 120, 'group' => 'Kurz', 'maxPersons' => 2, 'priceByPersons' => [1 => 3000, 2 => 4500]],
    ];
}


/** Pořadí skupin na stránce rezervace. */
function servicesGroups(): array { return ['Líčení', 'Účesy', 'Balíčky', 'Kosmetika', 'Obočí', 'Svatební zkoušky', 'Kurz']; }

/** Skupiny služeb pro pravidla dostupnosti. */
const SVC_KOSMETIKA = ['kos-uvitacka', 'kos-hydra', 'kos-trouble', 'kos-fresh', 'kos-all'];
const SVC_OBOCI     = ['oboci-laminace', 'oboci-barveni'];

/**
 * Pravidla dostupnosti (tabulka od Petry, 11/2026). days: 0 = neděle … 6 = sobota (jako JS getDay()).
 * months: jen tyto měsíce (1–12); chybí = celý rok. services: které služby lze v tomto okně objednat.
 * Pro den a výběr služeb platí PRVNÍ pravidlo, které povoluje všechny vybrané služby.
 * combo: pravidlo jen kvůli kombinaci služeb – jeho popisek se neuvádí, když stejné služby pokrývá i běžné pravidlo.
 */
function availabilityRules(): array {
    $bezne = ['denni', 'foceni', 'balicek-foto', 'uces-jednoduchy', 'uces-slozity'];
    return [
        [
            'days' => [1, 2, 3, 4, 5], 'from' => '15:30', 'to' => '18:30',
            'label' => 'v pondělí až pátek 15:30–18:30',
            'services' => $bezne,
        ],
        [
            'days' => [0], 'from' => '09:00', 'to' => '11:00',
            'label' => 'v neděli 9:00–11:00',
            'services' => $bezne,
        ],
        [
            'days' => [5, 6], 'from' => '15:00', 'to' => '20:00', 'months' => [11, 12, 1, 2, 3],
            'label' => 'v pátek a v sobotu 15:00–20:00, jen od listopadu do března',
            'services' => ['plesove'],
        ],
        [
            'days' => [5, 6], 'from' => '15:00', 'to' => '20:00',
            'label' => 'v pátek a v sobotu 15:00–20:00',
            'services' => ['balicek-ples'],
        ],
        [
            'days' => [1, 2, 3, 4, 5], 'from' => '15:30', 'to' => '19:30',
            'label' => 'v pondělí až pátek 15:30–19:30',
            'services' => ['kurz'],
        ],
        [
            'days' => [2, 4], 'from' => '16:00', 'to' => '19:00',
            'label' => 'v úterý a ve čtvrtek 16:00–19:00',
            'services' => SVC_KOSMETIKA,
        ],
        [
            'days' => [2, 3, 4], 'from' => '16:00', 'to' => '19:00',
            'label' => 'v úterý, ve středu a ve čtvrtek 16:00–19:00',
            'services' => SVC_OBOCI,
        ],
        [   // kosmetika + obočí v jedné návštěvě (jen dny, kdy se dělá kosmetika)
            'days' => [2, 4], 'from' => '16:00', 'to' => '19:00', 'combo' => true,
            'label' => 'v úterý a ve čtvrtek 16:00–19:00',
            'services' => [...SVC_KOSMETIKA, ...SVC_OBOCI],
        ],
        // Svatební zkoušky v tabulce od Petry nejsou – zůstávají jako dřív.
        [
            'days' => [2, 3, 4], 'from' => '15:30', 'to' => '19:00',
            'label' => 'v úterý, ve středu a ve čtvrtek 15:30–19:00',
            'services' => ['zkouska-liceni', 'zkouska-uces'],
        ],
        [
            'days' => [0], 'from' => '10:00', 'to' => '13:00',
            'label' => 'v neděli 10:00–13:00',
            'services' => ['zkouska-liceni', 'zkouska-uces'],
        ],
    ];
}
function bookingLimits(): array {
    return [
        'minDaysAhead'   => 2,    // nejpozději 2 dny předem
        'maxMonthsAhead' => 6,    // nejdéle 6 měsíců dopředu (Petra chtěla víc než 2; při změně upravit texty v rezervace.html, sluzby.html a obchodních podmínkách)
        'slotStepMin'    => 30,   // časy po 30 minutách
        'maxPersons'     => 4,
        'cancelFreeUntilDayBefore' => true,   // storno zdarma do dne předem
        'cancelFeeSameDay' => 300,
        'weddingDepositKc' => 1000,
        'weddingDepositDays' => 3,
    ];
}

/** Vrátí katalog + pravidla pro frontend (bez interních polí). */
function publicConfig(): array {
    return [
        'services' => servicesCatalog(),
        'groups'   => servicesGroups(),
        'rules'    => availabilityRules(),
        'limits'   => bookingLimits(),
    ];
}

/**
 * Ověří vybrané služby a počet osob, spočítá délku, cenu a popisek.
 * Vrací ['ok'=>true, 'ids'=>[], 'label'=>..., 'duration'=>int, 'price'=>int|null, 'priceFrom'=>bool] nebo ['ok'=>false,'error'=>...].
 */
function resolveServices(array $ids, int $persons): array {
    $cat = servicesCatalog();
    $ids = array_values(array_unique(array_filter(array_map('strval', $ids))));
    if (!$ids) return ['ok' => false, 'error' => 'Vyberte alespoň jednu službu.'];
    $limits = bookingLimits();
    if ($persons < 1 || $persons > $limits['maxPersons']) return ['ok' => false, 'error' => 'Počet osob musí být 1–' . $limits['maxPersons'] . '.'];

    $names = []; $duration = 0; $price = 0; $from = false;
    foreach ($ids as $id) {
        if (!isset($cat[$id])) return ['ok' => false, 'error' => 'Neznámá služba: ' . $id];
        $s = $cat[$id];
        if (isset($s['maxPersons']) && $persons > $s['maxPersons']) {
            return ['ok' => false, 'error' => $s['name'] . ($s['maxPersons'] === 1 ? ' lze objednat jen pro jednu osobu.' : ' lze objednat nejvýše pro ' . $s['maxPersons'] . ' osoby.')];
        }
        $names[]   = $s['name'];
        $duration += $s['duration'];
        // cena se násobí počtem osob, pokud služba nemá pevnou cenu pro daný počet (kurz pro 2)
        $price    += $s['priceByPersons'][$persons] ?? $s['price'] * $persons;
        if (!empty($s['from'])) $from = true;
    }
    return [
        'ok' => true, 'ids' => $ids, 'label' => implode(' + ', $names),
        'duration' => $duration * $persons, 'price' => $price, 'priceFrom' => $from,
    ];
}
