<?php
/** Informasi paket Pet Hotel yang ditampilkan pada halaman staf dan pelanggan. */
function getHotelPackageDetails($size)
{
    $packages = [
        'Small' => [
            'name' => 'Cozy Stay',
            'description' => 'Kamar nyaman untuk anabul berukuran kecil.',
            'facilities' => ['Ruang istirahat pribadi', 'Tempat makan dan minum', 'Pembersihan area kamar']
        ],
        'Medium' => [
            'name' => 'Comfort Stay',
            'description' => 'Ruang lebih lega untuk anabul ukuran sedang.',
            'facilities' => ['Kamar lebih luas', 'Tempat makan dan minum', 'Pembersihan area kamar']
        ],
        'Large' => [
            'name' => 'Spacious Stay',
            'description' => 'Kamar ekstra lega untuk anabul berukuran besar.',
            'facilities' => ['Ruang gerak lebih luas', 'Tempat makan dan minum', 'Pembersihan area kamar']
        ],
        'VIP' => [
            'name' => 'VIP Stay',
            'description' => 'Penginapan premium dengan kamar ber-AC.',
            'facilities' => ['Kamar ber-AC', 'Tempat makan dan minum', 'Pembersihan area kamar']
        ]
    ];

    return $packages[$size] ?? [
        'name' => 'Pet Hotel',
        'description' => 'Kamar inap untuk anabul.',
        'facilities' => ['Ruang istirahat pribadi', 'Tempat makan dan minum', 'Pembersihan area kamar']
    ];
}
