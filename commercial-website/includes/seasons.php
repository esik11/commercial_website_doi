<?php
/**
 * Seasonal themes for DOi PC.
 *
 * The theme is picked on the server from today's date (Philippine time), so it switches by itself
 * with no JavaScript, no flash of the wrong theme, and nothing to remember to change.
 *
 * TO CHANGE WHEN A SEASON RUNS: edit the 'from' / 'to' dates below (month-day, "MM-DD").
 * A range may cross the new year (Christmas does).
 * TO ADD A NEW SEASON: add a row here, add its art in season_art() / season_fx(),
 * and add a [data-season="yourkey"] block to assets/css/seasons.css.
 */

const SEASON_TZ = 'Asia/Manila';

function season_defs(): array {
  return [
    // key        => label, active from, active until (both inclusive), greeting chip text
    'halloween' => ['label' => 'Halloween',       'from' => '10-01', 'to' => '11-02', 'greet' => '🎃 Happy Halloween from DOi PC'],
    'christmas' => ['label' => 'Christmas',       'from' => '11-15', 'to' => '01-06', 'greet' => '🎄 Merry Christmas from DOi PC'],
    'school'    => ['label' => 'Back to School',  'from' => '06-01', 'to' => '07-15', 'greet' => '🎒 Back-to-school season'],
  ];
}

/** Is $md ("MM-DD") inside the from..to range? Handles ranges that wrap past 12-31. */
function season_in_range(string $md, string $from, string $to): bool {
  return $from <= $to ? ($md >= $from && $md <= $to) : ($md >= $from || $md <= $to);
}

/**
 * Which season is active? Returns a key from season_defs() or '' for none.
 * $mode comes from Admin > Settings: '' / 'auto' = follow the calendar, 'off' = never, or a season key = force it.
 * A visitor can preview with ?season=halloween (or ?season=off). It only changes looks and is whitelisted.
 */
function current_season(string $mode = ''): string {
  $defs = season_defs();
  $preview = isset($_GET['season']) ? strtolower(trim((string)$_GET['season'])) : '';
  if ($preview === 'off') { return ''; }
  if ($preview !== '' && isset($defs[$preview])) { return $preview; }
  $mode = strtolower(trim($mode));
  if ($mode === 'off') { return ''; }
  if ($mode !== '' && isset($defs[$mode])) { return $mode; }
  $md = (new DateTime('now', new DateTimeZone(SEASON_TZ)))->format('m-d');
  foreach ($defs as $key => $d) {
    if (season_in_range($md, $d['from'], $d['to'])) { return $key; }
  }
  return '';
}

/** The greeting chip text, already HTML-safe. */
function season_greeting(string $season): string {
  $d = season_defs()[$season] ?? null;
  return $d ? htmlspecialchars($d['greet'], ENT_QUOTES, 'UTF-8') : '';
}

/**
 * Inline SVG props. $where: 'case' = big prop that sits on the PC case, 'logo' = tiny prop for the wordmark.
 * They have no fixed size: CSS sizes them, so they scale with the case on every screen.
 */
function season_art(string $season, string $where): string {
  $svg = [
    'christmas' => [
      'case' => '<svg viewBox="0 0 240 190" xmlns="http://www.w3.org/2000/svg" focusable="false">
        <defs>
          <linearGradient id="shRed" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#F0343B"/><stop offset=".55" stop-color="#D8232A"/><stop offset="1" stop-color="#A81219"/></linearGradient>
          <radialGradient id="shFur" cx=".5" cy=".4" r=".7"><stop offset="0" stop-color="#FFFFFF"/><stop offset="1" stop-color="#DCE6F2"/></radialGradient>
        </defs>
        <path d="M32 140 C36 80 70 30 124 26 C172 22 204 56 216 104 C200 98 188 108 180 140 Z" fill="url(#shRed)"/>
        <path d="M60 130 C64 86 86 50 118 40 C96 62 86 96 90 134 Z" fill="#fff" opacity=".13"/>
        <path d="M180 140 C188 108 200 98 216 104 C210 90 204 78 196 66 C192 98 188 120 180 140 Z" fill="#7C0D13" opacity=".35"/>
        <circle cx="220" cy="108" r="19" fill="url(#shFur)"/>
        <rect x="12" y="130" width="184" height="42" rx="21" fill="url(#shFur)"/>
        <circle cx="34" cy="150" r="9" fill="#fff"/><circle cx="82" cy="160" r="10" fill="#fff"/><circle cx="132" cy="160" r="10" fill="#fff"/><circle cx="176" cy="151" r="9" fill="#fff"/>
        <rect x="12" y="156" width="184" height="16" rx="8" fill="#B9C7D8" opacity=".35"/>
      </svg>',
      'logo' => '<svg viewBox="0 0 240 190" xmlns="http://www.w3.org/2000/svg" focusable="false">
        <path d="M32 140 C36 80 70 30 124 26 C172 22 204 56 216 104 C200 98 188 108 180 140 Z" fill="#E5222B"/>
        <circle cx="220" cy="108" r="21" fill="#fff"/>
        <rect x="12" y="130" width="184" height="44" rx="22" fill="#fff"/>
      </svg>',
    ],
    'halloween' => [
      'case' => '<svg viewBox="0 0 240 210" xmlns="http://www.w3.org/2000/svg" focusable="false">
        <defs>
          <linearGradient id="shWitch" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#3B2A63"/><stop offset="1" stop-color="#150E2A"/></linearGradient>
        </defs>
        <path d="M70 150 C80 100 96 56 126 24 C140 8 168 2 190 12 C170 12 160 22 156 40 C150 70 160 110 176 150 Z" fill="url(#shWitch)"/>
        <path d="M82 134 C90 98 104 62 126 34 C116 70 112 104 116 140 Z" fill="#fff" opacity=".08"/>
        <path d="M71 140 L176 140 L179 156 L68 156 Z" fill="#FF8A1F"/>
        <rect x="108" y="137" width="30" height="22" rx="3" fill="none" stroke="#FFD24A" stroke-width="5"/>
        <ellipse cx="124" cy="160" rx="112" ry="20" fill="url(#shWitch)"/>
        <ellipse cx="124" cy="154" rx="104" ry="12" fill="#fff" opacity=".07"/>
      </svg>',
      'logo' => '<svg viewBox="0 0 240 210" xmlns="http://www.w3.org/2000/svg" focusable="false">
        <path d="M70 150 C80 100 96 56 126 24 C140 8 168 2 190 12 C170 12 160 22 156 40 C150 70 160 110 176 150 Z" fill="#2A1D4E"/>
        <path d="M71 140 L176 140 L179 156 L68 156 Z" fill="#FF8A1F"/>
        <ellipse cx="124" cy="162" rx="112" ry="22" fill="#2A1D4E"/>
      </svg>',
    ],
    'school' => [
      'case' => '<svg viewBox="0 0 240 190" xmlns="http://www.w3.org/2000/svg" focusable="false">
        <rect x="14" y="132" width="196" height="38" rx="5" fill="#2A52E8"/>
        <rect x="14" y="132" width="196" height="9" rx="4" fill="#fff" opacity=".18"/>
        <rect x="30" y="170" width="170" height="8" rx="2" fill="#F2F5FA"/>
        <rect x="34" y="96" width="172" height="36" rx="5" fill="#E5222B"/>
        <rect x="34" y="96" width="172" height="9" rx="4" fill="#fff" opacity=".18"/>
        <rect x="50" y="132" width="150" height="6" rx="2" fill="#F2F5FA"/>
        <rect x="22" y="62" width="160" height="34" rx="5" fill="#FFE31A"/>
        <rect x="22" y="62" width="160" height="8" rx="4" fill="#fff" opacity=".35"/>
        <rect x="40" y="96" width="136" height="5" rx="2" fill="#F2F5FA"/>
        <g transform="rotate(-14 150 40)"><rect x="96" y="30" width="112" height="14" rx="2" fill="#F7B500"/><path d="M96 30 L74 37 L96 44 Z" fill="#F4D9B0"/><path d="M80 35 L74 37 L80 39 Z" fill="#2B2B2B"/><rect x="198" y="30" width="14" height="14" rx="3" fill="#FF7A90"/></g>
      </svg>',
      'logo' => '<svg viewBox="0 0 240 190" xmlns="http://www.w3.org/2000/svg" focusable="false">
        <g transform="rotate(-24 120 95)"><rect x="30" y="80" width="170" height="26" rx="3" fill="#FFE31A"/><path d="M30 80 L2 93 L30 106 Z" fill="#F4D9B0"/><path d="M10 89 L2 93 L10 97 Z" fill="#2B2B2B"/><rect x="190" y="80" width="26" height="26" rx="5" fill="#FF7A90"/></g>
      </svg>',
    ],
  ];
  return $svg[$season][$where] ?? '';
}

/** Where the logo prop sits depends on the season (CSS reads this class). Returns '' when no season. */
function season_logo_prop(string $season): string {
  $art = season_art($season, 'logo');
  return $art === '' ? '' : '<span class="wm-prop" aria-hidden="true">' . $art . '</span>';
}

/**
 * Ambient decoration for the hero: snow + string lights, bats, or floating school bits.
 * Pure HTML/CSS (no JS). Positions are fixed numbers, so the page output is stable and cacheable.
 */
function season_fx(string $season): string {
  $out = '';
  if ($season === 'christmas') {
    $out .= '<ul class="fx-lights">';
    $cols = ['#FF4D4D', '#FFD84A', '#5BE37D', '#5AB8FF'];
    for ($i = 0; $i < 22; $i++) {
      $out .= '<li style="--c:' . $cols[$i % 4] . ';--t:' . (1.4 + ($i * 37 % 13) / 10) . 's;--dl:-' . (($i * 53 % 17) / 10) . 's"></li>';
    }
    $out .= '</ul>';
    for ($i = 0; $i < 28; $i++) {
      $x = ($i * 37 + 11) % 100;               // spread across the width
      $size = 3 + ($i * 7) % 5;                // 3-7px
      $dur = 9 + ($i * 5) % 9;                 // 9-17s
      $delay = -(($i * 11) % 17);              // negative = already mid-fall on load
      $sway = (($i * 13) % 5) - 2;             // -2..2 vw
      $out .= '<i class="fx-flake" style="--x:' . $x . '%;--s:' . $size . 'px;--d:' . $dur . 's;--dl:' . $delay . 's;--sw:' . $sway . 'vw"></i>';
    }
  } elseif ($season === 'halloween') {
    $bat = '<svg viewBox="0 0 64 28" xmlns="http://www.w3.org/2000/svg" focusable="false"><path d="M32 6 C28 6 27 10 25 10 C21 5 12 2 2 4 C7 8 7 14 12 17 C15 14 18 14 21 17 C24 15 27 19 32 26 C37 19 40 15 43 17 C46 14 49 14 52 17 C57 14 57 8 62 4 C52 2 43 5 39 10 C37 10 36 6 32 6 Z" fill="currentColor"/></svg>';
    for ($i = 0; $i < 6; $i++) {
      $y = 8 + ($i * 14) % 46;                 // % from the top
      $dur = 14 + ($i * 3) % 9;
      $delay = -(($i * 5) % 14);
      $scale = 0.7 + (($i * 3) % 6) / 10;
      $out .= '<i class="fx-bat" style="--y:' . $y . '%;--d:' . $dur . 's;--dl:' . $delay . 's;--k:' . $scale . '">' . $bat . '</i>';
    }
    $out .= '<span class="fx-web" aria-hidden="true"><svg viewBox="0 0 120 120" xmlns="http://www.w3.org/2000/svg" focusable="false"><g fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round"><path d="M0 0 L120 0 M0 0 L0 120 M0 0 L96 96 M0 0 L118 52 M0 0 L52 118"/><path d="M26 0 Q22 22 0 26 M52 0 Q46 46 0 52 M80 0 Q70 70 0 80 M108 0 Q92 92 0 108"/></g></svg></span>';
  } elseif ($season === 'school') {
    $bits = ['A+', '✎', '1 + 1', '✓', 'abc', '2B'];
    foreach ($bits as $i => $t) {
      $x = 6 + ($i * 17) % 88;
      $dur = 16 + ($i * 4) % 9;
      $delay = -(($i * 7) % 16);
      $out .= '<i class="fx-doodle" style="--x:' . $x . '%;--d:' . $dur . 's;--dl:' . $delay . 's">' . htmlspecialchars($t, ENT_QUOTES, 'UTF-8') . '</i>';
    }
  }
  return $out;
}
