<?php

/*
 * Geometri peta isometrik sekolah ("maket"). PRESENTASI SAJA:
 * hanya posisi, bentuk, dan urutan gambar. Tidak ada status, ketersediaan, atau aturan peminjaman.
 *
 * Dipakai oleh components/map/school-map.blade.php:
 *     $geo = (require resource_path('views/components/map/_geometry.php'))(['A' => 3, 'B' => 2, ...]);
 *
 * Satuan "petak". Sumbu x menurun ke kanan, sumbu y menurun ke kiri, z = tinggi (px).
 * Untuk menambah gedung: tambahkan entri di $layout dengan kode yang sama seperti data server.
 */

return function (array $floors = []): array {
    $S = 26;            // lebar 1 petak (px)
    $FH = 20;           // tinggi 1 lantai (px)
    $C = 0.8660254;     // cos 30°
    $OX = 370;          // titik asal
    $OY = 70;           // ruang di atas untuk label
    $W = 775;
    $H = 522;

    $P = fn ($x, $y, $z = 0) => [round(($x - $y) * $S * $C + $OX, 1), round(($x + $y) * $S * 0.5 - $z + $OY, 1)];
    $pts = fn (array $list) => implode(' ', array_map(fn ($p) => implode(',', $P(...$p)), $list));
    $path = fn (array $list) => 'M' . implode('L', array_map(fn ($p) => implode(',', $P(...$p)), $list)) . 'Z';
    $line = fn ($a, $b) => 'M' . implode(',', $P(...$a)) . 'L' . implode(',', $P(...$b));

    $box = fn ($x, $y, $w, $d, $h, $z0 = 0) => [
        'top' => $pts([[$x, $y, $z0 + $h], [$x + $w, $y, $z0 + $h], [$x + $w, $y + $d, $z0 + $h], [$x, $y + $d, $z0 + $h]]),
        'left' => $pts([[$x, $y + $d, $z0], [$x + $w, $y + $d, $z0], [$x + $w, $y + $d, $z0 + $h], [$x, $y + $d, $z0 + $h]]),
        'right' => $pts([[$x + $w, $y, $z0], [$x + $w, $y + $d, $z0], [$x + $w, $y + $d, $z0 + $h], [$x + $w, $y, $z0 + $h]]),
    ];

    // Jendela per lantai di dua sisi yang terlihat
    $windows = function ($x, $y, $w, $d, $n) use ($FH, $path) {
        $out = '';
        for ($f = 0; $f < $n; $f++) {
            $z0 = $f * $FH + 6;
            $z1 = $z0 + 8;
            $cols = max(1, (int) floor($w / 1.05));
            $step = $w / $cols;
            for ($i = 0; $i < $cols; $i++) {
                $a = $x + $i * $step + $step * 0.28;
                $b = $a + $step * 0.44;
                $out .= $path([[$a, $y + $d, $z0], [$b, $y + $d, $z0], [$b, $y + $d, $z1], [$a, $y + $d, $z1]]);
            }
            $cols = max(1, (int) floor($d / 1.05));
            $step = $d / $cols;
            for ($i = 0; $i < $cols; $i++) {
                $a = $y + $i * $step + $step * 0.28;
                $b = $a + $step * 0.44;
                $out .= $path([[$x + $w, $a, $z0], [$x + $w, $b, $z0], [$x + $w, $b, $z1], [$x + $w, $a, $z1]]);
            }
        }

        return $out;
    };

    // ---------- Tata letak ----------
    // bookable = bisa dipilih (punya ruangan). Selain itu = area pendukung (penanda saja).
    $layout = [
        ['code' => 'A',      'kind' => 'gedung',   'bookable' => true,  'x' => 2,    'y' => 0.9,  'w' => 9,   'd' => 2.5],
        ['code' => 'B',      'kind' => 'gedung',   'bookable' => true,  'x' => 0.9,  'y' => 4.6,  'w' => 2.5, 'd' => 7,   'ax' => 2.15, 'ay' => 9.8],
        ['code' => 'C',      'kind' => 'gedung',   'bookable' => true,  'x' => 12.5, 'y' => 0.9,  'w' => 3.4, 'd' => 4.6],
        ['code' => 'LAP',    'kind' => 'lapangan', 'bookable' => true,  'x' => 5,    'y' => 5,    'w' => 6.6, 'd' => 5],
        ['code' => 'KANTIN', 'kind' => 'kantin',   'bookable' => false, 'x' => 12.5, 'y' => 7,    'w' => 3.4, 'd' => 2.6, 'name' => 'Kantin'],
        ['code' => 'MASJID', 'kind' => 'masjid',   'bookable' => false, 'x' => 5.4,  'y' => 12,   'w' => 3,   'd' => 3,   'name' => 'Masjid'],
        ['code' => 'PARKIR', 'kind' => 'parkir',   'bookable' => false, 'x' => 10.4, 'y' => 11,   'w' => 5.2, 'd' => 3.8, 'name' => 'Parkir'],
    ];
    $boardW = 17;
    $boardD = 15.6;

    $items = [];
    foreach ($layout as $L) {
        ['x' => $x, 'y' => $y, 'w' => $w, 'd' => $d] = $L;
        $item = $L + ['name' => null, 'extra' => []];

        switch ($L['kind']) {
            case 'gedung':
                $n = max(1, (int) ($floors[$L['code']] ?? 2));
                $h = $n * $FH + 4;
                $item['faces'] = $box($x, $y, $w, $d, $h);
                $item['roof'] = $pts([[$x + .22, $y + .22, $h], [$x + $w - .22, $y + .22, $h], [$x + $w - .22, $y + $d - .22, $h], [$x + .22, $y + $d - .22, $h]]);
                $item['windows'] = $windows($x, $y, $w, $d, $n);
                break;

            case 'lapangan':
                $h = 4;
                $item['faces'] = $box($x, $y, $w, $d, $h);
                $cx = $x + $w / 2;
                $cy = $y + $d / 2;
                [$ex, $ey] = $P($cx, $cy, $h);
                $item['extra']['court'] = $path([[$x + .45, $y + .45, $h], [$x + $w - .45, $y + .45, $h], [$x + $w - .45, $y + $d - .45, $h], [$x + .45, $y + $d - .45, $h]])
                    . $line([$cx, $y + .45, $h], [$cx, $y + $d - .45, $h]);
                $r = 0.95;
                $item['extra']['circle'] = ['cx' => $ex, 'cy' => $ey, 'rx' => round(M_SQRT2 * $r * $S * $C, 1), 'ry' => round(M_SQRT2 * $r * $S * 0.5, 1)];
                break;

            case 'kantin':
                $h = $FH + 2;
                $item['faces'] = $box($x, $y, $w, $d, $h);
                $item['roof'] = $pts([[$x + .22, $y + .22, $h], [$x + $w - .22, $y + .22, $h], [$x + $w - .22, $y + $d - .22, $h], [$x + .22, $y + $d - .22, $h]]);
                $item['windows'] = $windows($x, $y, $w, $d, 1);
                // kanopi di sisi depan
                $item['extra']['canopy'] = $box($x + .3, $y + $d, $w - .6, .55, 3, $FH - 6);
                break;

            case 'masjid':
                $h = $FH + 4;
                // menara di sudut belakang → digambar sebelum badan utama
                $item['extra']['minaret'] = $box($x - .1, $y - .1, .62, .62, $FH * 2.7);
                [$mx, $my] = $P($x + .21, $y + .21, $FH * 2.7);
                $item['extra']['minaretCap'] = sprintf('M%s,%sL%s,%sL%s,%sZ', $mx - 7, $my + 1, $mx, $my - 12, $mx + 7, $my + 1);
                $item['faces'] = $box($x, $y, $w, $d, $h);
                $item['roof'] = $pts([[$x + .22, $y + .22, $h], [$x + $w - .22, $y + .22, $h], [$x + $w - .22, $y + $d - .22, $h], [$x + .22, $y + $d - .22, $h]]);
                $item['windows'] = $windows($x, $y, $w, $d, 1);
                [$dx, $dy] = $P($x + $w / 2, $y + $d / 2, $h);
                $R = 22;
                $item['extra']['dome'] = sprintf('M%s,%sA%s,%s 0 0 1 %s,%sZ', $dx - $R, $dy, $R, $R * 1.05, $dx + $R, $dy);
                $item['extra']['domeBase'] = ['cx' => $dx, 'cy' => $dy, 'rx' => $R, 'ry' => round($R * .45, 1)];
                $h = $h + $R;
                break;

            case 'parkir':
                $h = 2;
                $item['faces'] = $box($x, $y, $w, $d, $h);
                $stripes = '';
                for ($i = 1; $i < (int) floor($w / .95); $i++) {
                    $sx = $x + $i * .95;
                    $stripes .= $line([$sx, $y + .2, $h], [$sx, $y + 1.35, $h]) . $line([$sx, $y + $d - 1.35, $h], [$sx, $y + $d - .2, $h]);
                }
                $item['extra']['stripes'] = $stripes;
                $item['extra']['cars'] = [
                    $box($x + 1.2, $y + .3, .55, .95, 7, $h),
                    $box($x + 3.1, $y + .3, .55, .95, 7, $h),
                    $box($x + 2.15, $y + $d - 1.25, .55, .95, 7, $h),
                ];
                break;
        }

        // Cincin sorotan di tanah (terlihat di sekitar alas gedung terpilih)
        $m = .35;
        $item['footprint'] = $pts([[$x - $m, $y - $m, 0], [$x + $w + $m, $y - $m, 0], [$x + $w + $m, $y + $d + $m, 0], [$x - $m, $y + $d + $m, 0]]);

        // Jangkar label (pusat atap) dalam persen terhadap kanvas
        [$lx, $ly] = $P($L['ax'] ?? $x + $w / 2, $L['ay'] ?? $y + $d / 2, $h);
        $item['label'] = ['left' => round($lx / $W * 100, 2), 'top' => round($ly / $H * 100, 2)];
        $item['depth'] = $x + $w / 2 + $y + $d / 2;
        $items[] = $item;
    }

    // Pepohonan maket (dekoratif)
    foreach ([[.55, .55], [11.8, .45], [16.4, .7], [16.4, 6.1], [.5, 13.6], [3.4, 14], [9.5, 14.7], [4.2, 4], [12, 10.3], [16.4, 10.1], [.45, 2.6]] as [$tx, $ty]) {
        [$gx, $gy] = $P($tx, $ty, 0);
        $items[] = ['kind' => 'tree', 'code' => null, 'bookable' => false, 'cx' => $gx, 'cy' => $gy, 'depth' => $tx + $ty];
    }

    usort($items, fn ($a, $b) => $a['depth'] <=> $b['depth']);

    // Papan dasar (slab) + garis petak
    $T = 16;
    $grid = '';
    for ($i = 1; $i < $boardW; $i++) {
        $grid .= $line([$i, 0, 0], [$i, $boardD, 0]);
    }
    for ($j = 1; $j < $boardD; $j++) {
        $grid .= $line([0, $j, 0], [$boardW, $j, 0]);
    }

    return [
        'width' => $W,
        'height' => $H,
        'board' => [
            'top' => $pts([[0, 0, 0], [$boardW, 0, 0], [$boardW, $boardD, 0], [0, $boardD, 0]]),
            'left' => $pts([[0, $boardD, 0], [$boardW, $boardD, 0], [$boardW, $boardD, -$T], [0, $boardD, -$T]]),
            'right' => $pts([[$boardW, 0, 0], [$boardW, $boardD, 0], [$boardW, $boardD, -$T], [$boardW, 0, -$T]]),
            'grid' => $grid,
            // pelataran di sekitar lapangan + jalur ke gerbang
            'plaza' => $path([[4.2, 4.2, 0], [12.2, 4.2, 0], [12.2, 10.6, 0], [4.2, 10.6, 0]])
                . $path([[12.2, 6.1, 0], [$boardW, 6.1, 0], [$boardW, 6.7, 0], [12.2, 6.7, 0]])
                . $path([[7.6, 10.6, 0], [8.2, 10.6, 0], [8.2, 12, 0], [7.6, 12, 0]]),
        ],
        'items' => $items,
    ];
};
