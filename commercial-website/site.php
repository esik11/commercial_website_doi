<?php
// Public business info. Items marked TODO or SAMPLE must be confirmed before the site goes live.
$site = [
  'name'      => 'DOi PC',
  'full_name' => 'DOi PC Computer Parts & Accessories Trading',
  'tagline'   => 'Complete PC sets, computer parts and accessories in General Santos City. Built and stress-tested in-store.',
  'phone'     => '0963 542 5526',
  'whatsapp'  => '+639635425526',
  'messenger' => 'https://m.me/doipc.ph',
  'facebook'  => 'https://www.facebook.com/doipc.ph',
  'address'   => 'Magsaysay Ave., Brgy. South, General Santos, Philippines, 9500',
  'hours'     => 'Mon–Sat 8:30 AM – 5:30 PM',
  'open' => 8.5, 'close' => 17.5, 'days' => '1,2,3,4,5,6', // "Open now" badge (Mon=1 ... Sun=0)
  'map_embed' => 'https://www.google.com/maps?q=6.1093064841244,125.17592537181&z=17&output=embed', // pin from the official Facebook page location
  // SAMPLE claims: replace with real figures, or set to null to hide them
  'trust_badge' => null,
  'rating_text' => null,
  // Your live web address, e.g. 'https://doipc.com' (no trailing slash). Used for the canonical link and the social-share image.
  // Leave blank to detect it automatically.
  'base_url' => '',
];

// SAMPLE figures: replace with real numbers from the owner
$stats = [['Custom builds delivered', 500, '+'], ['Years serving the community', 5, '+'], ['Brands in stock', 10, '+'], ['Warranty on builds', 1, ' yr']];

// Complete PC set packages (prices from the shop\'s package poster; confirm before changing)
$packages = [
  ['cpu' => 'Athlon 3000G',   'price' => 18900, 'tag' => 'Office & school'],
  ['cpu' => 'Ryzen 3 3200G',  'price' => 20500, 'tag' => 'Office & school'],
  ['cpu' => 'Ryzen 5 3400G',  'price' => 21600, 'tag' => 'Everyday + light gaming'],
  ['cpu' => 'Ryzen 5 5600GT', 'price' => 27000, 'tag' => 'Light gaming'],
  ['cpu' => 'Ryzen 7 5700G',  'price' => 29000, 'tag' => '8 cores, top of the range'],
];
$setIncludes = ['AMD AM4 processor', 'A520M motherboard', '8GB RAM 3200MHz', '256GB SSD', '24" 144Hz IPS monitor', 'M-ATX case with LED fan', '800W rated power supply', 'STX360 keyboard and mouse', 'Inplay H20 headset'];
$installments = ['Home Credit', 'Skyro', 'Salmo', 'BPI Credit Card'];

$brands = ['Ramsta', 'Intel', 'Gigabyte', 'ASUS', 'AMD Radeon', 'PisoFi', 'Orange Pi', 'N-Vision', 'UB', 'MSI'];

// Fallback "starting budget" per build type for the planner widget. When bundles are in stock,
// the real lowest bundle price is used instead (see index.php).
$minimums = ['Office' => 15000, 'Gaming' => 30000, 'Business' => 18000, 'Workstation' => 60000];

$services = [
  ['Custom PC builds', 'Parts picked for your budget and workload, assembled and tested in-store.'],
  ['Pre-built systems', 'Ready-to-go desktops for the office, the classroom and the counter.'],
  ['Deep cleaning', 'Overall cleaning of your system unit, inside and out: dust removal, fans, heatsinks and a temperature check.'],
  ['Upgrades', 'More RAM, a faster SSD or a new GPU, fitted while you wait.'],
  ['Repairs', 'Diagnosis and repair for desktops and laptops, with a written estimate first.'],
  ['Parts and accessories', 'CPUs, boards, graphics cards, memory, storage, monitors and peripherals in stock.'],
  ['Supply for shops and offices', 'Bulk pricing for computer shops, resellers and office setups.'],
];

// Text shown on the category cards. Prices and availability come from the database.
$categoryInfo = [
  'Office'      => ['Fast SSD and 16 GB RAM', 'Quiet, low-power parts', 'Bulk pricing for 5+ units'],
  'Gaming'      => ['Dedicated graphics card', 'Cooling tuned for long sessions', 'Upgrade path built in'],
  'Business'    => ['Complete setup solutions', 'Pisonet packages available', 'Internet café ready'],
  'Workstation' => ['High core count CPU', '32 GB+ RAM', 'Built for editing and rendering'],
];

$steps = [
  ['Tell us what you need', 'Share your budget and what you will use the PC for.'],
  ['Choose parts from stock', 'We match your build to parts on the shelf now.'],
  ['We build and test', 'Assembly, cable work and a stress test before handover.'],
  ['Pick up or delivery', 'Collect it in-store or have it delivered, with warranty papers.'],
];

$faqs = [
  ['How long does a custom build take?', 'Most builds are ready within 1–3 days when all parts are in stock.'],
  ['What does the warranty cover?', 'Parts and workmanship. Ask us for the exact terms for each part.'],
  ['Can I bring my own parts?', 'Yes. We can assemble and test parts you already own.'],
  ['What does a deep cleaning include?', 'We clean the dust out of the case, fans and heatsinks, check the inside of the unit and test temperatures afterwards.'],
  ['Do you supply computer shops and offices?', 'Yes. We offer bulk builds and parts supply for resellers and offices.'],
];
