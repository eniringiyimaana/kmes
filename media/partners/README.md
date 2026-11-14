# Partner logos

Drop the approved partner logo files in this folder and `partners.php` will pick
them up automatically. Until a file exists, the card falls back to the letter
tile built from the partner's `monogram`.

Expected file names and the folder are set in the `$partners` array at the top of
`public/partners.php` (`'logo' => 'media/partners/<file>.png'`). Change the array
entry if a file is named differently, or set `'logo' => ''` to keep the letter
tile.

| Partner | Expected file |
| --- | --- |
| TDK Cleaning | `tdk-cleaning.png` |
| UGF | `ugf.png` |
| Kisenyi Potatoes Society | `kisenyi-potatoes-society.png` |
| YCBN | `ycbn.png` |
| BeliJim Auto Parts | `belijim-auto-parts.png` |

## Image guidance

- Transparent PNG or SVG, supplied by the organisation itself.
- Landscape or square artwork works best: the tile is 96 px tall and the image is
  constrained to `max-height: 96px` and the card width, so it is never stretched.
- Aim for roughly 2x the displayed size (about 600 px wide) so it stays sharp on
  high-density screens, and keep files small.
- Logos are labelled with the partner's name in the `alt` text and load lazily.

## Approval

A logo is published only after the organisation has agreed to appear on the site
and the Executive Committee has approved the wording, as on every other page. The
parent `media/.htaccess` blocks executable file types in this folder.
